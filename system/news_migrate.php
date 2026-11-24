<?php
/**
 * Halchal news export/import for safe live → staging/production deploys.
 * Images are not included — copy uploads/news/images/ separately.
 */

if (!defined('NEWS')) {
    require_once __DIR__ . '/config.php';
}

define('NEWS_MIGRATE_FORMAT', 'halchal_news_export');
define('NEWS_MIGRATE_VERSION', 1);
define('NEWS_MIGRATE_EXPORT_TAG', 'halchal_export_uin:');

if (!function_exists('newsMigrateExportTag')) {
    function newsMigrateExportTag($sourceUin) {
        return NEWS_MIGRATE_EXPORT_TAG . (int) $sourceUin;
    }
}

if (!function_exists('newsMigrateCategoryKey')) {
    function newsMigrateCategoryKey(array $cat) {
        $eng = isset($cat['eng_title']) ? strtolower(trim((string) $cat['eng_title'])) : '';
        if ($eng !== '') {
            return 'eng:' . $eng;
        }
        $name = isset($cat['cat01category']) ? trim((string) $cat['cat01category']) : '';
        return 'name:' . (function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name));
    }
}

if (!function_exists('newsMigrateSubCategoryKey')) {
    function newsMigrateSubCategoryKey($parentSourceId, array $sub) {
        $name = isset($sub['cat01category']) ? trim((string) $sub['cat01category']) : '';
        $key = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        return (int) $parentSourceId . ':' . $key;
    }
}

if (!function_exists('newsMigrateNormalizeLabel')) {
    function newsMigrateNormalizeLabel($label) {
        $label = trim((string) $label);
        return function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
    }
}

if (!function_exists('newsMigrateEnsureExportTagInMeta')) {
    function newsMigrateEnsureExportTagInMeta($metaKeywords, $sourceUin) {
        $tag = newsMigrateExportTag($sourceUin);
        $metaKeywords = trim((string) $metaKeywords);
        if ($metaKeywords !== '' && strpos($metaKeywords, $tag) !== false) {
            return $metaKeywords;
        }
        return trim($metaKeywords . ($metaKeywords !== '' ? ' ' : '') . $tag);
    }
}

if (!function_exists('newsMigrateFindByExportUin')) {
    function newsMigrateFindByExportUin(Functions $obj, $sourceUin) {
        $sourceUin = (int) $sourceUin;
        if ($sourceUin < 1) {
            return null;
        }
        try {
            $needle = '%' . newsMigrateExportTag($sourceUin) . '%';
            $stmt = $obj->db->prepare('SELECT uin FROM ' . NEWS . ' WHERE meta_keywords LIKE ? LIMIT 1');
            $stmt->execute(array($needle));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return ($row && !empty($row['uin'])) ? (int) $row['uin'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('newsMigrateResolveAuthorRef')) {
    function newsMigrateResolveAuthorRef(Functions $obj, $authorId) {
        $authorId = (int) $authorId;
        if ($authorId < 1) {
            return null;
        }
        $team = $obj->getDataByField('u01user', 'uin', $authorId);
        if (is_array($team) && (!empty($team['our_team']) || (string) $team['our_team'] === '1')) {
            $label = isset($team['u01fullname']) && trim($team['u01fullname']) !== ''
                ? trim($team['u01fullname'])
                : (isset($team['u01username']) ? trim($team['u01username']) : '');
            return array('type' => 'team', 'source_id' => $authorId, 'label' => $label);
        }
        $legacy = $obj->getDataByField('tbl_author', 'cat01id', $authorId);
        if (is_array($legacy)) {
            return array(
                'type' => 'legacy',
                'source_id' => $authorId,
                'label' => isset($legacy['cat01category']) ? trim($legacy['cat01category']) : '',
            );
        }
        return array('type' => 'unknown', 'source_id' => $authorId, 'label' => '');
    }
}

if (!function_exists('newsMigrateBuildAuthorMaps')) {
    function newsMigrateBuildAuthorMaps(Functions $obj) {
        $teamByLabel = array();
        $legacyByLabel = array();
        try {
            $stmt = $obj->db->query("SELECT uin, u01fullname, u01username FROM u01user WHERE our_team = 1 OR our_team = '1'");
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    foreach (array('u01fullname', 'u01username') as $col) {
                        if (!empty($row[$col])) {
                            $teamByLabel[newsMigrateNormalizeLabel($row[$col])] = (int) $row['uin'];
                        }
                    }
                }
            }
            $stmt = $obj->db->query('SELECT cat01id, cat01category FROM tbl_author');
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($row['cat01category'])) {
                        $legacyByLabel[newsMigrateNormalizeLabel($row['cat01category'])] = (int) $row['cat01id'];
                    }
                }
            }
        } catch (Exception $e) {
            // optional tables
        }
        return array($teamByLabel, $legacyByLabel);
    }
}

if (!function_exists('newsMigrateMapAuthorId')) {
    function newsMigrateMapAuthorId(array $authorRef, array $teamByLabel, array $legacyByLabel) {
        if (empty($authorRef) || !is_array($authorRef)) {
            return 0;
        }
        $type = isset($authorRef['type']) ? $authorRef['type'] : '';
        $label = newsMigrateNormalizeLabel(isset($authorRef['label']) ? $authorRef['label'] : '');
        if ($label === '') {
            return 0;
        }
        if ($type === 'legacy' && isset($legacyByLabel[$label])) {
            return (int) $legacyByLabel[$label];
        }
        if ($type === 'team' && isset($teamByLabel[$label])) {
            return (int) $teamByLabel[$label];
        }
        if (isset($teamByLabel[$label])) {
            return (int) $teamByLabel[$label];
        }
        if (isset($legacyByLabel[$label])) {
            return (int) $legacyByLabel[$label];
        }
        return 0;
    }
}

if (!function_exists('newsMigrateAuthorIdExists')) {
    function newsMigrateAuthorIdExists(Functions $obj, $authorId, $type) {
        $authorId = (int) $authorId;
        if ($authorId < 1) {
            return false;
        }
        try {
            if ($type === 'legacy') {
                $stmt = $obj->db->prepare('SELECT cat01id FROM tbl_author WHERE cat01id = ? LIMIT 1');
            } else {
                $stmt = $obj->db->prepare('SELECT uin FROM u01user WHERE uin = ? LIMIT 1');
            }
            $stmt->execute(array($authorId));
            return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('newsMigrateResolveAuthorTargetId')) {
    function newsMigrateResolveAuthorTargetId(Functions $obj, array $authorRef, array $teamByLabel, array $legacyByLabel, $preserveAuthorIds) {
        if (empty($authorRef)) {
            return 0;
        }
        $type = isset($authorRef['type']) ? $authorRef['type'] : 'unknown';
        $sourceId = (int) (isset($authorRef['source_id']) ? $authorRef['source_id'] : 0);
        if ($preserveAuthorIds && $sourceId > 0 && newsMigrateAuthorIdExists($obj, $sourceId, $type === 'legacy' ? 'legacy' : 'team')) {
            return $sourceId;
        }
        return newsMigrateMapAuthorId($authorRef, $teamByLabel, $legacyByLabel);
    }
}

if (!function_exists('newsMigrateExport')) {
    /**
     * @param Functions $obj
     * @param array $options date_from, date_to, include_drafts (default true), include_live (default true), category_id (0 = all)
     * @return array
     */
    function newsMigrateExport(Functions $obj, array $options = array()) {
        $obj->ensureNewsUpdatedAtColumn();
        $obj->ensureNewsSeoColumns();
        $obj->ensureNewsKeywordColumn();
        $obj->ensureGeminiSummaryColumn();
        $obj->ensureLiveNewsTables();
        $obj->ensureNewsTagsTable();
        $obj->ensureCategoryParentColumn();
        $obj->ensureCategorySeoColumns();

        $includeDrafts = !isset($options['include_drafts']) || !empty($options['include_drafts']);
        $includeLive = !isset($options['include_live']) || !empty($options['include_live']);
        $dateFrom = isset($options['date_from']) ? trim((string) $options['date_from']) : '';
        $dateTo = isset($options['date_to']) ? trim((string) $options['date_to']) : '';
        $categoryId = (int) (isset($options['category_id']) ? $options['category_id'] : 0);

        $where = array('1=1');
        $params = array();
        if (!$includeDrafts) {
            $where[] = 'n01draft = 0';
        }
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'mytime >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'mytime <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }
        if ($categoryId > 0) {
            $where[] = 'n01type = ?';
            $params[] = $categoryId;
        }

        $sql = 'SELECT * FROM ' . NEWS . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY uin ASC';
        $stmt = $obj->db->prepare($sql);
        $stmt->execute($params);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $categoryIds = array();
        $subCategoryIds = array();
        $exportArticles = array();

        foreach ($articles as $row) {
            $sourceUin = (int) $row['uin'];
            unset($row['uin']);
            $catId = (int) (isset($row['n01type']) ? $row['n01type'] : 0);
            $subId = (int) (isset($row['sub_cat']) ? $row['sub_cat'] : 0);
            if ($catId > 0) {
                $categoryIds[$catId] = true;
            }
            if ($subId > 0) {
                $subCategoryIds[$subId] = true;
            }

            $authorRef = newsMigrateResolveAuthorRef($obj, isset($row['author']) ? $row['author'] : 0);
            $live = null;
            if ($includeLive) {
                $live = newsMigrateExportLiveBlock($obj, $sourceUin, !empty($row['live_status']));
            }

            $exportArticles[] = array(
                'export_key' => newsMigrateExportTag($sourceUin),
                'source_uin' => $sourceUin,
                'category_source_id' => $catId,
                'subcategory_source_id' => $subId,
                'author_ref' => $authorRef,
                'row' => $row,
                'live' => $live,
            );
        }

        $categories = newsMigrateExportCategories($obj, array_keys($categoryIds));
        foreach ($categories as $cat) {
            $parentId = (int) (isset($cat['parent_id']) ? $cat['parent_id'] : 0);
            if ($parentId > 0) {
                $categoryIds[$parentId] = true;
            }
        }
        $categories = newsMigrateExportCategories($obj, array_keys($categoryIds));
        $subcategories = newsMigrateExportSubcategories($obj, array_keys($subCategoryIds), array_keys($categoryIds));
        $tags = newsMigrateExportTags($obj);

        return array(
            'format' => NEWS_MIGRATE_FORMAT,
            'version' => NEWS_MIGRATE_VERSION,
            'exported_at' => gmdate('c'),
            'site_url' => defined('SITE_URL') ? SITE_URL : '',
            'options' => array(
                'include_drafts' => $includeDrafts,
                'include_live' => $includeLive,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'category_id' => $categoryId,
            ),
            'counts' => array(
                'articles' => count($exportArticles),
                'categories' => count($categories),
                'subcategories' => count($subcategories),
                'tags' => count($tags),
            ),
            'categories' => $categories,
            'subcategories' => $subcategories,
            'tags' => $tags,
            'articles' => $exportArticles,
        );
    }
}

if (!function_exists('newsMigrateExportCategories')) {
    function newsMigrateExportCategories(Functions $obj, array $ids) {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $obj->db->prepare('SELECT * FROM ' . NEWS_CAT . ' WHERE cat01id IN (' . $placeholders . ') ORDER BY cat01id ASC');
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = array();
        foreach ($rows as $row) {
            $sourceId = (int) $row['cat01id'];
            unset($row['cat01id']);
            $row['source_cat_id'] = $sourceId;
            $out[] = $row;
        }
        return $out;
    }
}

if (!function_exists('newsMigrateExportSubcategories')) {
    function newsMigrateExportSubcategories(Functions $obj, array $subIds, array $parentCatIds) {
        $subIds = array_values(array_filter(array_map('intval', $subIds)));
        $parentCatIds = array_values(array_filter(array_map('intval', $parentCatIds)));
        if (empty($subIds) && empty($parentCatIds)) {
            return array();
        }
        $rows = array();
        try {
            if (!empty($subIds)) {
                $ph = implode(',', array_fill(0, count($subIds), '?'));
                $stmt = $obj->db->prepare('SELECT * FROM tbl_sub_cat_news WHERE cat01id IN (' . $ph . ')');
                $stmt->execute($subIds);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            return array();
        }
        $seen = array();
        $out = array();
        foreach ($rows as $row) {
            $sourceId = (int) $row['cat01id'];
            $seen[$sourceId] = true;
            unset($row['cat01id']);
            $row['source_sub_id'] = $sourceId;
            $row['parent_category_source_id'] = (int) (isset($row['type']) ? $row['type'] : 0);
            $out[] = $row;
        }
        return $out;
    }
}

if (!function_exists('newsMigrateExportTags')) {
    function newsMigrateExportTags(Functions $obj) {
        try {
            $stmt = $obj->db->query('SELECT id, name, slug FROM news_tags ORDER BY id ASC');
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }
}

if (!function_exists('newsMigrateExportLiveBlock')) {
    function newsMigrateExportLiveBlock(Functions $obj, $newsId, $isLiveFlag) {
        $newsId = (int) $newsId;
        $block = null;
        try {
            $obj->ensureLiveNewsTables();
            $stmt = $obj->db->prepare('SELECT live_video_url FROM live_news WHERE news_id = ? LIMIT 1');
            $stmt->execute(array($newsId));
            $liveRow = $stmt->fetch(PDO::FETCH_ASSOC);
            $updates = array();
            $stmt2 = $obj->db->prepare('SELECT update_text, created_at FROM live_news_updates WHERE news_id = ? ORDER BY id ASC');
            $stmt2->execute(array($newsId));
            while ($u = $stmt2->fetch(PDO::FETCH_ASSOC)) {
                $updates[] = $u;
            }
            if ($liveRow || !empty($updates) || $isLiveFlag) {
                $block = array(
                    'live_video_url' => $liveRow ? (string) $liveRow['live_video_url'] : '',
                    'updates' => $updates,
                );
            }
        } catch (Exception $e) {
            return null;
        }
        return $block;
    }
}

if (!function_exists('newsMigrateImport')) {
    /**
     * @param Functions $obj
     * @param array $payload decoded JSON export
     * @param array $options duplicate_mode (skip|update), preserve_uin (bool), create_missing_categories (bool), default_category_id (int), merge_tags (bool), import_live (bool)
     * @return array stats
     */
    function newsMigrateImport(Functions $obj, array $payload, array $options = array()) {
        $stats = array(
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'categories_created' => 0,
            'categories_mapped' => 0,
            'subcategories_created' => 0,
            'tags_merged' => 0,
            'errors' => array(),
        );

        $validateErr = newsMigrateValidatePayload($payload);
        if ($validateErr !== '') {
            $stats['errors'][] = $validateErr;
            return $stats;
        }

        $duplicateMode = isset($options['duplicate_mode']) ? $options['duplicate_mode'] : 'update';
        if (!in_array($duplicateMode, array('skip', 'update'), true)) {
            $duplicateMode = 'update';
        }
        $preserveUin = !isset($options['preserve_uin']) || !empty($options['preserve_uin']);
        $createCategories = !isset($options['create_missing_categories']) || !empty($options['create_missing_categories']);
        $defaultCategoryId = (int) (isset($options['default_category_id']) ? $options['default_category_id'] : 0);
        if ($defaultCategoryId < 1) {
            try {
                $stmt = $obj->db->query('SELECT cat01id FROM ' . NEWS_CAT . ' ORDER BY menu_order ASC, cat01id ASC LIMIT 1');
                $defaultCategoryId = (int) ($stmt ? $stmt->fetchColumn() : 0);
            } catch (Exception $e) {
                $defaultCategoryId = 0;
            }
        }
        $mergeTags = !isset($options['merge_tags']) || !empty($options['merge_tags']);
        $importLive = !isset($options['import_live']) || !empty($options['import_live']);
        $preserveAuthorIds = !isset($options['preserve_author_ids']) || !empty($options['preserve_author_ids']);

        $obj->ensureNewsUpdatedAtColumn();
        $obj->ensureNewsSeoColumns();
        $obj->ensureNewsKeywordColumn();
        $obj->ensureGeminiSummaryColumn();
        $obj->ensureLiveNewsTables();
        $obj->ensureNewsTagsTable();
        $obj->ensureCategoryParentColumn();
        $obj->ensureCategorySeoColumns();

        if ($mergeTags && !empty($payload['tags']) && is_array($payload['tags'])) {
            $stats['tags_merged'] = newsMigrateMergeTags($obj, $payload['tags']);
        }

        $categoryMap = newsMigrateImportCategories(
            $obj,
            isset($payload['categories']) ? $payload['categories'] : array(),
            $createCategories,
            $defaultCategoryId,
            $stats
        );
        $subCategoryMap = newsMigrateImportSubcategories(
            $obj,
            isset($payload['subcategories']) ? $payload['subcategories'] : array(),
            $categoryMap,
            $stats
        );
        list($teamByLabel, $legacyByLabel) = newsMigrateBuildAuthorMaps($obj);

        $articles = isset($payload['articles']) && is_array($payload['articles']) ? $payload['articles'] : array();
        foreach ($articles as $article) {
            if (empty($article['row']) || !is_array($article['row'])) {
                $stats['skipped']++;
                continue;
            }
            $sourceUin = (int) (isset($article['source_uin']) ? $article['source_uin'] : 0);
            if ($sourceUin < 1) {
                $stats['skipped']++;
                continue;
            }

            $existingId = newsMigrateFindByExportUin($obj, $sourceUin);
            if ($existingId === null && $preserveUin) {
                $check = $obj->getDataByField(NEWS, 'uin', $sourceUin);
                if (is_array($check) && !empty($check['uin'])) {
                    $existingMeta = isset($check['meta_keywords']) ? (string) $check['meta_keywords'] : '';
                    if (strpos($existingMeta, newsMigrateExportTag($sourceUin)) !== false) {
                        $existingId = $sourceUin;
                    } elseif ($duplicateMode === 'update') {
                        $existingId = $sourceUin;
                    } else {
                        $stats['skipped']++;
                        $stats['errors'][] = 'UIN ' . $sourceUin . ' already exists with different export key.';
                        continue;
                    }
                }
            }

            if ($existingId !== null && $duplicateMode === 'skip') {
                $stats['skipped']++;
                continue;
            }

            $row = $article['row'];
            $srcCat = (int) (isset($article['category_source_id']) ? $article['category_source_id'] : (isset($row['n01type']) ? $row['n01type'] : 0));
            $targetCat = isset($categoryMap[$srcCat]) ? (int) $categoryMap[$srcCat] : $defaultCategoryId;
            if ($targetCat < 1) {
                $stats['skipped']++;
                $stats['errors'][] = 'Article ' . $sourceUin . ': no category mapping.';
                continue;
            }
            $row['n01type'] = $targetCat;

            $srcSub = (int) (isset($article['subcategory_source_id']) ? $article['subcategory_source_id'] : (isset($row['sub_cat']) ? $row['sub_cat'] : 0));
            $row['sub_cat'] = ($srcSub > 0 && isset($subCategoryMap[$srcSub])) ? (int) $subCategoryMap[$srcSub] : 0;

            $authorRef = isset($article['author_ref']) ? $article['author_ref'] : null;
            $row['author'] = newsMigrateResolveAuthorTargetId($obj, is_array($authorRef) ? $authorRef : array(), $teamByLabel, $legacyByLabel, $preserveAuthorIds);

            $row['meta_keywords'] = newsMigrateEnsureExportTagInMeta(
                isset($row['meta_keywords']) ? $row['meta_keywords'] : '',
                $sourceUin
            );

            $targetUin = $existingId;
            $isUpdate = ($existingId !== null);

            try {
                if ($isUpdate) {
                    unset($row['uin']);
                    $obj->tbl = NEWS;
                    $obj->val = $row;
                    $obj->cond = array('uin' => (int) $existingId);
                    $obj->update();
                    $targetUin = (int) $existingId;
                    $stats['updated']++;
                } else {
                    if ($preserveUin) {
                        $row['uin'] = $sourceUin;
                    }
                    $obj->tbl = NEWS;
                    $obj->val = $row;
                    $newId = (int) $obj->insert();
                    if ($preserveUin && $sourceUin > 0) {
                        $targetUin = $sourceUin;
                    } else {
                        $targetUin = $newId;
                    }
                    if ($targetUin < 1) {
                        throw new Exception('Insert failed');
                    }
                    $stats['imported']++;
                }

                if ($importLive && $targetUin > 0 && !empty($article['live']) && is_array($article['live'])) {
                    newsMigrateImportLiveBlock($obj, $targetUin, $article['live'], $isUpdate);
                }
            } catch (Exception $e) {
                $stats['skipped']++;
                $stats['errors'][] = 'Article ' . $sourceUin . ': ' . $e->getMessage();
            }
        }

        return $stats;
    }
}

if (!function_exists('newsMigrateImportCategories')) {
    function newsMigrateImportCategories(Functions $obj, array $categories, $createMissing, $defaultCategoryId, array &$stats) {
        $map = array();
        $targetByKey = array();
        try {
            $stmt = $obj->db->query('SELECT * FROM ' . NEWS_CAT);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $targetByKey[newsMigrateCategoryKey($row)] = (int) $row['cat01id'];
                }
            }
        } catch (Exception $e) {
        }

        usort($categories, function ($a, $b) {
            $pa = (int) (isset($a['parent_id']) ? $a['parent_id'] : 0);
            $pb = (int) (isset($b['parent_id']) ? $b['parent_id'] : 0);
            return $pa - $pb;
        });

        foreach ($categories as $cat) {
            $sourceId = (int) (isset($cat['source_cat_id']) ? $cat['source_cat_id'] : 0);
            if ($sourceId < 1) {
                continue;
            }
            $lookup = $cat;
            if (isset($cat['source_cat_id'])) {
                $lookup['cat01id'] = $sourceId;
            }
            $key = newsMigrateCategoryKey($lookup);
            if (isset($targetByKey[$key])) {
                $map[$sourceId] = $targetByKey[$key];
                $stats['categories_mapped']++;
                continue;
            }
            if (!$createMissing) {
                if ($defaultCategoryId > 0) {
                    $map[$sourceId] = $defaultCategoryId;
                }
                continue;
            }
            $insert = $cat;
            unset($insert['source_cat_id'], $insert['cat01id']);
            $parentSource = (int) (isset($insert['parent_id']) ? $insert['parent_id'] : 0);
            if ($parentSource > 0 && isset($map[$parentSource])) {
                $insert['parent_id'] = (int) $map[$parentSource];
            } else {
                $insert['parent_id'] = 0;
            }
            $obj->tbl = NEWS_CAT;
            $obj->val = $insert;
            $newId = (int) $obj->insert();
            if ($newId > 0) {
                $map[$sourceId] = $newId;
                $targetByKey[$key] = $newId;
                $stats['categories_created']++;
            }
        }
        return $map;
    }
}

if (!function_exists('newsMigrateImportSubcategories')) {
    function newsMigrateImportSubcategories(Functions $obj, array $subcategories, array $categoryMap, array &$stats) {
        $map = array();
        if (empty($subcategories)) {
            return $map;
        }
        $targetByKey = array();
        try {
            $stmt = $obj->db->query('SELECT * FROM tbl_sub_cat_news');
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $parent = (int) (isset($row['type']) ? $row['type'] : 0);
                    $targetByKey[newsMigrateSubCategoryKey($parent, $row)] = (int) $row['cat01id'];
                }
            }
        } catch (Exception $e) {
            return $map;
        }

        foreach ($subcategories as $sub) {
            $sourceId = (int) (isset($sub['source_sub_id']) ? $sub['source_sub_id'] : 0);
            if ($sourceId < 1) {
                continue;
            }
            $parentSource = (int) (isset($sub['parent_category_source_id']) ? $sub['parent_category_source_id'] : (isset($sub['type']) ? $sub['type'] : 0));
            $parentTarget = isset($categoryMap[$parentSource]) ? (int) $categoryMap[$parentSource] : 0;
            if ($parentTarget < 1) {
                continue;
            }
            $lookup = $sub;
            $lookup['type'] = $parentTarget;
            $key = newsMigrateSubCategoryKey($parentTarget, $lookup);
            if (isset($targetByKey[$key])) {
                $map[$sourceId] = $targetByKey[$key];
                continue;
            }
            $insert = $sub;
            unset($insert['source_sub_id'], $insert['parent_category_source_id'], $insert['cat01id']);
            $insert['type'] = $parentTarget;
            try {
                $obj->tbl = 'tbl_sub_cat_news';
                $obj->val = $insert;
                $newId = (int) $obj->insert();
                if ($newId > 0) {
                    $map[$sourceId] = $newId;
                    $targetByKey[$key] = $newId;
                    $stats['subcategories_created']++;
                }
            } catch (Exception $e) {
                // optional
            }
        }
        return $map;
    }
}

if (!function_exists('newsMigrateMergeTags')) {
    function newsMigrateMergeTags(Functions $obj, array $tags) {
        $merged = 0;
        foreach ($tags as $tag) {
            $slug = isset($tag['slug']) ? trim((string) $tag['slug']) : '';
            $name = isset($tag['name']) ? trim((string) $tag['name']) : '';
            if ($slug === '' || $name === '') {
                continue;
            }
            try {
                $stmt = $obj->db->prepare('INSERT INTO news_tags (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)');
                $stmt->execute(array($name, $slug));
                $merged++;
            } catch (Exception $e) {
            }
        }
        return $merged;
    }
}

if (!function_exists('newsMigrateImportLiveBlock')) {
    function newsMigrateImportLiveBlock(Functions $obj, $newsId, array $live, $replaceUpdates) {
        $newsId = (int) $newsId;
        if ($newsId < 1) {
            return;
        }
        $obj->ensureLiveNewsTables();
        $video = isset($live['live_video_url']) ? trim((string) $live['live_video_url']) : '';
        if ($video !== '') {
            $obj->setLiveVideoUrl($newsId, $video);
        }
        if ($replaceUpdates) {
            try {
                $stmt = $obj->db->prepare('DELETE FROM live_news_updates WHERE news_id = ?');
                $stmt->execute(array($newsId));
            } catch (Exception $e) {
            }
        }
        if (!empty($live['updates']) && is_array($live['updates'])) {
            foreach ($live['updates'] as $upd) {
                $text = isset($upd['update_text']) ? trim((string) $upd['update_text']) : '';
                if ($text === '') {
                    continue;
                }
                try {
                    $stmt = $obj->db->prepare('INSERT INTO live_news_updates (news_id, update_text, created_at) VALUES (?, ?, ?)');
                    $created = isset($upd['created_at']) && $upd['created_at'] !== '' ? $upd['created_at'] : date('Y-m-d H:i:s');
                    $stmt->execute(array($newsId, $text, $created));
                } catch (Exception $e) {
                }
            }
        }
    }
}

if (!function_exists('newsMigrateStripBom')) {
    function newsMigrateStripBom($raw) {
        $raw = (string) $raw;
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }
        if (strncmp($raw, "\xFF\xFE", 2) === 0 || strncmp($raw, "\xFE\xFF", 2) === 0) {
            return array(null, 'File appears to be UTF-16. Re-save the export as UTF-8 JSON.');
        }
        return array($raw, '');
    }
}

if (!function_exists('newsMigrateParseJsonPayload')) {
  /**
   * @return array{ok:bool,payload:?array,error:string}
   */
    function newsMigrateParseJsonPayload($raw) {
        list($raw, $bomErr) = newsMigrateStripBom($raw);
        if ($bomErr !== '') {
            return array('ok' => false, 'payload' => null, 'error' => $bomErr);
        }
        $raw = trim((string) $raw);
        if ($raw === '') {
            return array('ok' => false, 'payload' => null, 'error' => 'Empty file.');
        }
        $head = strtolower(substr($raw, 0, 200));
        if (strpos($head, '<!doctype') !== false || strpos($head, '<html') !== false) {
            return array('ok' => false, 'payload' => null, 'error' => 'Uploaded file looks like HTML (login/error page), not JSON. Re-download the export or use CLI import.');
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $jsonErr = function_exists('json_last_error_msg') ? json_last_error_msg() : 'syntax error';
            $hint = '';
            if (function_exists('json_last_error') && json_last_error() === JSON_ERROR_SYNTAX) {
                $hint = ' File may be truncated — for large sites use: php system/news_migrate_cli.php import your-file.json';
            }
            return array('ok' => false, 'payload' => null, 'error' => 'Invalid JSON (' . $jsonErr . ').' . $hint);
        }
        $payload = newsMigrateNormalizePayload($payload);
        return array('ok' => true, 'payload' => $payload, 'error' => '');
    }
}

if (!function_exists('newsMigrateIsSequentialList')) {
    function newsMigrateIsSequentialList(array $arr) {
        if ($arr === array()) {
            return false;
        }
        return array_keys($arr) === range(0, count($arr) - 1);
    }
}

if (!function_exists('newsMigrateRowLooksLikeNews')) {
    function newsMigrateRowLooksLikeNews(array $row) {
        return isset($row['n01title']) || isset($row['n01desc']) || isset($row['shortdesc']);
    }
}

if (!function_exists('newsMigrateRowLooksLikeCategory')) {
    function newsMigrateRowLooksLikeCategory(array $row) {
        return isset($row['cat01category']) || isset($row['source_cat_id']) || isset($row['cat01id'])
            || (isset($row['eng_title']) && !isset($row['n01title']));
    }
}

if (!function_exists('newsMigrateDescribeInvalidList')) {
    function newsMigrateDescribeInvalidList(array $payload) {
        if (!newsMigrateIsSequentialList($payload) || empty($payload)) {
            return '';
        }
        $n = count($payload);
        $first = $payload[0];
        if (!is_array($first)) {
            return ' File is a JSON array of ' . $n . ' plain values (not news objects). Click **Save export on server** below, then import that path.';
        }
        $sampleKeys = implode(', ', array_slice(array_keys($first), 0, 8));
        if (newsMigrateRowLooksLikeCategory($first)) {
            return ' File has ' . $n . ' categories only (keys: ' . $sampleKeys . '). Import the **full** export with articles — use **Save export on server**.';
        }
        if (!newsMigrateRowLooksLikeNews($first)) {
            return ' File has ' . $n . ' items but they are not news rows (keys: ' . $sampleKeys . '). Use **Save export on server** or CLI export.';
        }
        return '';
    }
}

if (!function_exists('newsMigrateArticleFromRawRow')) {
    function newsMigrateArticleFromRawRow(array $item) {
        if (isset($item['row']) && is_array($item['row'])) {
            $row = $item['row'];
            $sourceUin = (int) (isset($item['source_uin']) ? $item['source_uin'] : (isset($row['uin']) ? $row['uin'] : 0));
        } else {
            $row = $item;
            $sourceUin = (int) (isset($item['source_uin']) ? $item['source_uin'] : (isset($item['uin']) ? $item['uin'] : 0));
        }
        if (isset($row['uin'])) {
            if ($sourceUin < 1) {
                $sourceUin = (int) $row['uin'];
            }
            unset($row['uin']);
        }
        if ($sourceUin < 1 || !newsMigrateRowLooksLikeNews($row)) {
            return null;
        }
        $authorRef = isset($item['author_ref']) ? $item['author_ref'] : null;
        return array(
            'export_key' => newsMigrateExportTag($sourceUin),
            'source_uin' => $sourceUin,
            'category_source_id' => (int) (isset($item['category_source_id']) ? $item['category_source_id'] : (isset($row['n01type']) ? $row['n01type'] : 0)),
            'subcategory_source_id' => (int) (isset($item['subcategory_source_id']) ? $item['subcategory_source_id'] : (isset($row['sub_cat']) ? $row['sub_cat'] : 0)),
            'author_ref' => $authorRef,
            'row' => $row,
            'live' => isset($item['live']) ? $item['live'] : null,
        );
    }
}

if (!function_exists('newsMigrateArticlesFromList')) {
    function newsMigrateArticlesFromList(array $list) {
        $articles = array();
        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }
            $article = newsMigrateArticleFromRawRow($item);
            if ($article !== null) {
                $articles[] = $article;
            }
        }
        return $articles;
    }
}

if (!function_exists('newsMigrateWrapExportPackage')) {
    function newsMigrateWrapExportPackage(array $articles, array $extra = array()) {
        $package = array(
            'format' => NEWS_MIGRATE_FORMAT,
            'version' => 1,
            'categories' => array(),
            'subcategories' => array(),
            'tags' => array(),
            'articles' => $articles,
        );
        foreach (array('categories', 'subcategories', 'tags') as $key) {
            if (!empty($extra[$key]) && is_array($extra[$key])) {
                $package[$key] = $extra[$key];
            }
        }
        return $package;
    }
}

if (!function_exists('newsMigrateNormalizePayload')) {
    function newsMigrateNormalizePayload(array $payload) {
        if (isset($payload['format']) && $payload['format'] === NEWS_MIGRATE_FORMAT) {
            if (!empty($payload['articles']) && is_array($payload['articles'])) {
                $first = $payload['articles'][0];
                if (is_array($first) && !isset($first['export_key'])
                    && (isset($first['n01title']) || isset($first['uin']) || (isset($first['row']) && is_array($first['row'])))) {
                    $payload['articles'] = newsMigrateArticlesFromList($payload['articles']);
                }
            }
            return $payload;
        }

        // Full package missing format key only.
        if (!empty($payload['articles']) && is_array($payload['articles'])) {
            $articles = newsMigrateArticlesFromList($payload['articles']);
            if (!empty($articles)) {
                return newsMigrateWrapExportPackage($articles, $payload);
            }
            $first = $payload['articles'][0];
            if (is_array($first) && (isset($first['source_uin']) || isset($first['row']) || isset($first['export_key']))) {
                $payload['format'] = NEWS_MIGRATE_FORMAT;
                if (!isset($payload['version'])) {
                    $payload['version'] = 1;
                }
                return $payload;
            }
        }

        // Root-level JSON array: articles only, raw DB rows, or categories copied from export.
        if (newsMigrateIsSequentialList($payload) && !empty($payload)) {
            $first = $payload[0];
            if (!is_array($first)) {
                return $payload;
            }
            if (isset($first['source_uin']) || isset($first['row']) || isset($first['export_key'])) {
                return newsMigrateWrapExportPackage($payload);
            }
            $articles = newsMigrateArticlesFromList($payload);
            if (!empty($articles)) {
                return newsMigrateWrapExportPackage($articles);
            }
            if (newsMigrateRowLooksLikeCategory($first)) {
                return array(
                    'format' => NEWS_MIGRATE_FORMAT,
                    'version' => 1,
                    'categories' => $payload,
                    'subcategories' => array(),
                    'tags' => array(),
                    'articles' => array(),
                    '_detected' => 'categories_only',
                );
            }
        }

        return $payload;
    }
}

if (!function_exists('newsMigrateValidatePayload')) {
    function newsMigrateValidatePayload(array $payload) {
        if (!empty($payload['_detected']) && $payload['_detected'] === 'categories_only') {
            $n = !empty($payload['categories']) ? count($payload['categories']) : 0;
            return 'This file contains only categories (' . $n . ' items), not news articles. Export/import the full halchal-news-export.json file (must include "format" and "articles").';
        }
        if (empty($payload['format']) || $payload['format'] !== NEWS_MIGRATE_FORMAT) {
            $keys = implode(', ', array_slice(array_keys($payload), 0, 8));
            $hint = newsMigrateDescribeInvalidList($payload);
            if ($hint === '' && newsMigrateIsSequentialList($payload)) {
                $hint = ' File is a plain JSON array — use the complete export from Admin or CLI, not just a fragment.';
            }
            return 'Invalid export format. Expected "' . NEWS_MIGRATE_FORMAT . '". Found keys: ' . ($keys !== '' ? $keys : '(none)') . '.' . $hint;
        }
        if ((int) (isset($payload['version']) ? $payload['version'] : 0) > NEWS_MIGRATE_VERSION) {
            return 'Export version is newer than this importer supports.';
        }
        if (empty($payload['articles']) || !is_array($payload['articles'])) {
            return 'Export has no articles array.';
        }
        return '';
    }
}

if (!function_exists('newsMigrateResolveImportPath')) {
    /** Server-side path relative to site root (APP_ROOT), for large files uploaded via FTP. */
    function newsMigrateResolveImportPath($relativePath) {
        $relativePath = trim(str_replace('\\', '/', (string) $relativePath));
        $relativePath = ltrim($relativePath, '/');
        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            return '';
        }
        if (!preg_match('/\.json$/i', $relativePath)) {
            return '';
        }
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__);
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $real = realpath($full);
        $rootReal = realpath($root);
        if ($real === false || $rootReal === false || strpos($real, $rootReal) !== 0) {
            return '';
        }
        return is_readable($real) ? $real : '';
    }
}

if (!function_exists('newsMigrateUploadErrorMessage')) {
    function newsMigrateUploadErrorMessage($code) {
        $max = function_exists('ini_get') ? ini_get('upload_max_filesize') : '';
        switch ((int) $code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'Upload too large (PHP limit ' . $max . '). Copy the file into the site folder and use "Server file path", or run CLI import.';
            case UPLOAD_ERR_PARTIAL:
                return 'Upload was incomplete (file truncated). Try again or use server path / CLI import.';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded.';
            default:
                return 'Upload failed (error code ' . (int) $code . ').';
        }
    }
}

if (!function_exists('newsMigrateImportFromFile')) {
    function newsMigrateImportFromFile(Functions $obj, $filePath, array $options = array()) {
        if (!is_readable($filePath)) {
            return array('imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array('Cannot read file.'));
        }
        $raw = @file_get_contents($filePath);
        if ($raw === false || trim($raw) === '') {
            return array('imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array('Empty or unreadable file.'));
        }
        $parsed = newsMigrateParseJsonPayload($raw);
        if (!$parsed['ok'] || !is_array($parsed['payload'])) {
            return array('imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array($parsed['error'] !== '' ? $parsed['error'] : 'Could not parse JSON.'));
        }
        return newsMigrateImport($obj, $parsed['payload'], $options);
    }
}

if (!function_exists('newsMigrateEnsureExportsDir')) {
    function newsMigrateEnsureExportsDir() {
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__);
        $dir = $root . DIRECTORY_SEPARATOR . 'exports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return is_dir($dir) ? $dir : '';
    }
}

if (!function_exists('newsMigrateBuildExportOptionsFromPost')) {
    function newsMigrateBuildExportOptionsFromPost(array $post) {
        return array(
            'include_drafts' => isset($post['export_include_drafts']) && $post['export_include_drafts'] === '1',
            'include_live' => isset($post['export_include_live']) && $post['export_include_live'] === '1',
            'date_from' => isset($post['export_date_from']) ? trim((string) $post['export_date_from']) : '',
            'date_to' => isset($post['export_date_to']) ? trim((string) $post['export_date_to']) : '',
            'category_id' => (int) (isset($post['export_category']) ? $post['export_category'] : 0),
        );
    }
}

if (!function_exists('newsMigrateSaveExportToServer')) {
    /**
     * @return array{ok:bool,path:string,articles:int,bytes:int,error:string}
     */
    function newsMigrateSaveExportToServer(Functions $obj, array $options = array()) {
        $dir = newsMigrateEnsureExportsDir();
        if ($dir === '') {
            return array('ok' => false, 'path' => '', 'articles' => 0, 'bytes' => 0, 'error' => 'Could not create exports folder.');
        }
        $payload = newsMigrateExport($obj, $options);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) {
            return array('ok' => false, 'path' => '', 'articles' => 0, 'bytes' => 0, 'error' => 'JSON encode failed.');
        }
        $filename = 'halchal-news-export-' . date('Y-m-d-His') . '.json';
        $full = $dir . DIRECTORY_SEPARATOR . $filename;
        if (@file_put_contents($full, $json) === false) {
            return array('ok' => false, 'path' => '', 'articles' => 0, 'bytes' => 0, 'error' => 'Could not write export file.');
        }
        $articles = isset($payload['counts']['articles']) ? (int) $payload['counts']['articles'] : count(isset($payload['articles']) ? $payload['articles'] : array());
        return array(
            'ok' => true,
            'path' => 'exports/' . $filename,
            'articles' => $articles,
            'bytes' => (int) @filesize($full),
            'error' => '',
        );
    }
}

if (!function_exists('newsMigrateListServerExports')) {
    /** @return array<int,array{path:string,bytes:int,mtime:int}> */
    function newsMigrateListServerExports($limit = 5) {
        $dir = newsMigrateEnsureExportsDir();
        if ($dir === '') {
            return array();
        }
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json');
        if (!is_array($files)) {
            return array();
        }
        usort($files, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        $out = array();
        foreach (array_slice($files, 0, max(1, (int) $limit)) as $full) {
            $out[] = array(
                'path' => 'exports/' . basename($full),
                'bytes' => (int) @filesize($full),
                'mtime' => (int) @filemtime($full),
            );
        }
        return $out;
    }
}

if (!function_exists('newsMigrateFormatBytes')) {
    function newsMigrateFormatBytes($bytes) {
        $bytes = (int) $bytes;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
