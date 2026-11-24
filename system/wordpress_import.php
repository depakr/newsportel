<?php
/**
 * WordPress WXR import helpers (shared by admin upload and CLI).
 */

if (!defined('NEWS')) {
    require_once __DIR__ . '/config.php';
}

/**
 * WP category nicename (or Nepali label) → halchal n02news_cat.cat01id.
 * Layout-only WP tags are omitted; use resolveHalchalCategoryId() priority instead.
 */
function wpImportCategoryMap() {
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = array(
        'main-news' => 11,
        'politics-news' => 4,
        'news' => 1,
        'society' => 37,
        'crime' => 36,
        'safety' => 38,
        'security' => 38,
        'sports' => 28,
        'education' => 32,
        'health' => 31,
        'weather' => 30,
        'economics' => 9,
        'economy' => 9,
        'banking' => 19,
        'agriculture' => 20,
        'agri' => 20,
        'कृषि' => 20,
        'energy' => 21,
        'construction' => 22,
        'gold-silver' => 23,
        'auto' => 24,
        'tourism' => 25,
        'insurance' => 26,
        'literature' => 27,
        'cinema' => 29,
        'horoscope' => 33,
        'interesting' => 34,
        'religion-culture' => 35,
        'motivation' => 34,
        'province' => 3,
        'bagmati-province' => 14,
        'madhesh-province' => 13,
        'koshi-province' => 12,
        'gandaki-province' => 15,
        'lumbini-province' => 16,
        'karnali-province' => 17,
        'sudur-paschim-province' => 18,
        'maithili' => 2,
        'science' => 6,
        'sciencetech' => 6,
        'opinion' => 7,
        'thoughts' => 7,
        'interview' => 8,
        'employment' => 5,
        'recent-updates' => 11,
        'समाचार' => 1,
        'मुख्य समाचार' => 11,
        'राजनीति' => 4,
        'प्रदेश' => 3,
        'बागमती' => 14,
        'मधेश' => 13,
        'कोशी' => 12,
        'गण्डकी' => 15,
        'लुम्बिनी' => 16,
        'कर्णाली' => 17,
        'सुदूर पश्चिम' => 18,
        'खेलकुद' => 28,
        'समाज' => 37,
        'अपराध' => 36,
        'सुरक्षा' => 38,
        'शिक्षा' => 32,
        'स्वास्थ्य' => 31,
        'मौसम' => 30,
        'अर्थ' => 9,
        'अर्थ-व्यापार' => 9,
        'बैंकिंग' => 19,
        'रोजगार' => 5,
        'विज्ञान' => 6,
        'विज्ञान-प्रविधि' => 6,
        'बिज्ञान/प्रविधी' => 6,
        'विचार' => 7,
    );
    return $map;
}

/** Nicenames that are WP theme/layout tags — never used as halchal category. */
function wpImportIgnoredNicenames() {
    return array('main-heading-one', 'main-heading-two', 'trending');
}

/** Labels/nicenames that must not appear in keywords or trending tags. */
function wpImportExcludedTrendingLabels() {
    return array(
        'main heading one', 'main heading two', 'main heading three',
        'main heading', 'heading one', 'heading two', 'heading three',
        'trending', 'recent-updates', 'featured', 'slider', 'uncategorized',
        'main-heading-one', 'main-heading-two', 'main-heading-three',
        'ताजा अपडेट', 'समाचार', 'news', 'update',
    );
}

/**
 * Strip WordPress layout tags from comma-separated keyword string.
 */
function wpSanitizeImportedKeyword($keyword) {
    $keyword = trim((string) $keyword);
    if ($keyword === '') {
        return '';
    }
    $exclude = array_flip(wpImportExcludedTrendingLabels());
    $parts = preg_split('/[\s,;|]+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY);
    $keep = array();
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '' || mb_strlen($p) < 2) {
            continue;
        }
        $key = function_exists('mb_strtolower') ? mb_strtolower($p, 'UTF-8') : strtolower($p);
        if (isset($exclude[$key])) {
            continue;
        }
        if (!in_array($p, $keep, true)) {
            $keep[] = $p;
        }
    }
    return implode(', ', $keep);
}

/** True if a tag should not show in "आजको चर्चामा". */
function wpImportIsExcludedTrendingTag($tag) {
    $tag = trim((string) $tag);
    if ($tag === '' || mb_strlen($tag) < 2) {
        return true;
    }
    $key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
    if (isset(array_flip(wpImportExcludedTrendingLabels())[$key])) {
        return true;
    }
    if (preg_match('/^main[\s\-_]*heading(\s*(one|two|three|\d+))?$/iu', $key)) {
        return true;
    }
    if (preg_match('/^heading\s*(one|two|three|\d+)$/iu', $key)) {
        return true;
    }
    if (preg_match('/^(lorem|sample|test|placeholder|dummy)\b/iu', $key)) {
        return true;
    }
    return false;
}

/**
 * Pick best halchal category from WP item categories.
 *
 * @param array $wpCategories list of array('nicename' => ..., 'label' => ...)
 * @param int   $defaultId    fallback cat01id
 * @return int
 */
function resolveHalchalCategoryId(array $wpCategories, $defaultId) {
    $map = wpImportCategoryMap();
    $ignore = wpImportIgnoredNicenames();
    $priority = array(
        'bagmati-province', 'madhesh-province', 'koshi-province', 'gandaki-province',
        'lumbini-province', 'karnali-province', 'sudur-paschim-province',
        'banking', 'agriculture', 'energy', 'construction', 'gold-silver', 'auto', 'tourism', 'insurance',
        'politics-news', 'main-news', 'sports', 'society', 'crime', 'safety', 'education', 'health', 'weather',
        'economics', 'literature', 'cinema', 'horoscope', 'interesting', 'religion-culture', 'motivation',
        'maithili', 'sciencetech', 'science', 'thoughts', 'opinion', 'interview', 'employment', 'recent-updates', 'news', 'province',
    );

    $present = array();
    foreach ($wpCategories as $c) {
        $nicename = isset($c['nicename']) ? strtolower(trim(rawurldecode($c['nicename']))) : '';
        $label = isset($c['label']) ? trim($c['label']) : '';
        if ($nicename !== '' && !in_array($nicename, $ignore, true)) {
            $present[$nicename] = true;
        }
        if ($label !== '' && !in_array($label, $ignore, true)) {
            $present[$label] = true;
        }
    }

    foreach ($priority as $key) {
        if (!empty($present[$key]) && isset($map[$key])) {
            return (int) $map[$key];
        }
    }

    foreach (array_keys($present) as $key) {
        if (isset($map[$key])) {
            return (int) $map[$key];
        }
    }

    return (int) $defaultId;
}

/** Extract YouTube video ID from URL or embed HTML. */
function wpImportExtractYoutubeId($source) {
    $source = trim(html_entity_decode((string) $source, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($source === '') {
        return '';
    }
    if (preg_match('#(?:youtube\.com/embed/|youtube\.com/watch\?v=|youtu\.be/|youtube-nocookie\.com/embed/)([a-zA-Z0-9_-]{11})#', $source, $m)) {
        return $m[1];
    }
    return '';
}

/** Read wp:postmeta value by key. */
function wpImportGetPostMeta($wp, $ns, $metaKey) {
    if (!$wp || !isset($wp->postmeta)) {
        return '';
    }
    foreach ($wp->postmeta as $meta) {
        $mk = $meta->children($ns['wp']);
        $key = ($mk && isset($mk->meta_key)) ? (string) $mk->meta_key : '';
        if ($key === $metaKey && $mk && isset($mk->meta_value)) {
            return (string) $mk->meta_value;
        }
    }
    return '';
}

/** Collect useful postmeta (og image, view count, video URLs). */
function wpImportCollectPostMeta($wp, $ns) {
    $out = array('view' => 0, 'image_urls' => array(), 'youtube_sources' => array());
    if (!$wp || !isset($wp->postmeta)) {
        return $out;
    }
    foreach ($wp->postmeta as $meta) {
        $mk = $meta->children($ns['wp']);
        $key = ($mk && isset($mk->meta_key)) ? (string) $mk->meta_key : '';
        $val = ($mk && isset($mk->meta_value)) ? trim((string) $mk->meta_value) : '';
        if ($val === '') {
            continue;
        }
        if ($key === 'tpg-post-view-count') {
            $out['view'] = max($out['view'], (int) $val);
        }
        if ($key === '_thumbnail_id') {
            continue;
        }
        if (in_array($key, array('_njv_live_video_url', '_bunyad_video_url', '_video_url'), true)
            || stripos($key, 'video') !== false) {
            $out['youtube_sources'][] = $val;
        }
        if ($key === '_b2s_post_meta') {
            $data = @unserialize($val, array('allowed_classes' => false));
            if (is_array($data)) {
                foreach (array('og_image', 'card_image') as $imgKey) {
                    if (!empty($data[$imgKey]) && preg_match('#^https?://#i', $data[$imgKey])) {
                        $out['image_urls'][] = $data[$imgKey];
                    }
                }
            }
        }
        if (preg_match('#^https?://#i', $val) && preg_match('#\.(jpe?g|png|gif|webp)(\?|$)#i', $val)) {
            $out['image_urls'][] = $val;
        }
        if (stripos($val, 'youtube.com') !== false || stripos($val, 'youtu.be') !== false) {
            $out['youtube_sources'][] = $val;
        }
    }
    return $out;
}

/** Best featured image URL for a post. */
function wpImportResolveFeaturedImageUrl($thumbId, array $attachmentUrls, array $metaBundle, $content) {
    if ($thumbId !== '' && isset($attachmentUrls[$thumbId])) {
        return $attachmentUrls[$thumbId];
    }
    foreach ($metaBundle['image_urls'] as $url) {
        if ($url !== '') {
            return $url;
        }
    }
    if ($content !== '' && preg_match_all('#<img[^>]+src=(["\'])([^"\']+)\1#i', $content, $imgs)) {
        foreach ($imgs[2] as $src) {
            $src = trim($src);
            if (strpos($src, 'http') === 0 && stripos($src, 'emoji') === false) {
                return $src;
            }
        }
    }
    return '';
}

/** True when YouTube should be the listing thumbnail (video post). */
function wpImportIsVideoPost(array $wpCategories, $content, array $metaBundle) {
    foreach ($wpCategories as $c) {
        $nicename = isset($c['nicename']) ? strtolower($c['nicename']) : '';
        if (in_array($nicename, array('post-format-video', 'feature-video', 'video'), true)) {
            return true;
        }
    }
    if (!empty($metaBundle['youtube_sources'])) {
        foreach ($metaBundle['youtube_sources'] as $src) {
            if (wpImportExtractYoutubeId($src) !== '') {
                return true;
            }
        }
    }
    return (bool) preg_match('#^\s*(<p>\s*)?(<iframe[^>]+youtube|<figure[^>]*class="[^"]*wp-block-embed[^"]*youtube)#i', $content);
}

/**
 * Format imported body for readable front-end display (proper paragraphs).
 */
function wpImportFormatContent($content) {
    $content = trim(html_entity_decode((string) $content, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($content === '') {
        return '';
    }
    $content = preg_replace('/\r\n|\r/', "\n", $content);
    $content = preg_replace('/\n*---\s*$/u', '', $content);
    $content = trim($content);

    $hasBlockHtml = (bool) preg_match('#</(p|div|h[1-6]|ul|ol|li|blockquote|figure|table)>#i', $content);

    if (!$hasBlockHtml && strpos($content, '<') === false) {
        $paragraphs = preg_split('/\n\s*\n+/u', $content, -1, PREG_SPLIT_NO_EMPTY);
        $html = array();
        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '' || $para === '---') {
                continue;
            }
            $para = htmlspecialchars($para, ENT_QUOTES, 'UTF-8');
            $para = nl2br($para, false);
            $html[] = '<p>' . $para . '</p>';
        }
        $content = implode("\n", $html);
    } elseif (!$hasBlockHtml && strpos($content, '<') !== false) {
        $lines = preg_split('/\n+/u', $content);
        $buf = array();
        $html = array();
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line === '---') {
                if (!empty($buf)) {
                    $html[] = '<p>' . implode('<br>', $buf) . '</p>';
                    $buf = array();
                }
                continue;
            }
            if (preg_match('#^<(p|div|h[1-6]|ul|ol|li|blockquote|figure|iframe|img|table)#i', $line)) {
                if (!empty($buf)) {
                    $html[] = '<p>' . implode('<br>', $buf) . '</p>';
                    $buf = array();
                }
                $html[] = $line;
            } else {
                $buf[] = htmlspecialchars($line, ENT_QUOTES, 'UTF-8');
            }
        }
        if (!empty($buf)) {
            $html[] = '<p>' . implode('<br>', $buf) . '</p>';
        }
        $content = implode("\n", $html);
    } else {
        if (!preg_match('#<p[\s>]#i', $content)) {
            $parts = preg_split('/\n\s*\n+/u', strip_tags($content, '<iframe><img><a><br><strong><em><b><i><ul><ol><li><blockquote><figure>'), -1, PREG_SPLIT_NO_EMPTY);
            if (count($parts) > 1) {
                $rebuilt = array();
                foreach ($parts as $para) {
                    $para = trim($para);
                    if ($para !== '') {
                        $rebuilt[] = '<p>' . $para . '</p>';
                    }
                }
                if (!empty($rebuilt)) {
                    $content = implode("\n", $rebuilt);
                }
            }
        }
    }

    $content = preg_replace('#<p>\s*</p>#i', '', $content);
    $content = preg_replace('#<iframe([^>]+)src=(["\'])([^"\']+)\2([^>]*)>#i', '<div class="embed-responsive embed-responsive-16by9 wp-import-video"><iframe$1src=$2$3$2$4></iframe></div>', $content);
    $content = preg_replace('#<img([^>]*)\s*/?>#i', '<img$1 class="img-responsive wp-import-img">', $content);
    $content = preg_replace('/\n{3,}/', "\n\n", $content);

    return trim($content);
}

/** Build short description from HTML body. */
function wpImportBuildShortdesc($excerpt, $formattedHtml, $maxLen = 320) {
    $excerpt = trim(strip_tags($excerpt));
    if ($excerpt !== '') {
        return mb_strlen($excerpt, 'UTF-8') > $maxLen
            ? mb_substr($excerpt, 0, $maxLen - 1, 'UTF-8') . '…'
            : $excerpt;
    }
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($formattedHtml)));
    if ($text === '') {
        return '';
    }
    return mb_strlen($text, 'UTF-8') > $maxLen
        ? mb_substr($text, 0, $maxLen - 1, 'UTF-8') . '…'
        : $text;
}

/**
 * Parse WXR XML string; returns SimpleXMLElement or null.
 */
function wpImportLoadXml($raw) {
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
        $raw = substr($raw, 3);
    }
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    libxml_use_internal_errors(true);
    return @simplexml_load_string($raw);
}

/**
 * Import posts from WXR into n01news.
 *
 * @param Functions $obj
 * @param string    $xmlPath absolute path to .xml file
 * @param array     $options default_category (int), user_id (int), publish (bool), skip_images (bool), skip_drafts (bool), dry_run (bool), limit (int)
 * @return array imported, skipped, failed, errors (string[])
 */
function wpImportFromFile(Functions $obj, $xmlPath, array $options = array()) {
    $defaultCategory = (int) (isset($options['default_category']) ? $options['default_category'] : 1);
    if ($defaultCategory < 1) {
        $defaultCategory = 1;
    }
    $userId = (int) (isset($options['user_id']) ? $options['user_id'] : 0);
    $publish = !empty($options['publish']);
    $skipImages = !empty($options['skip_images']);
    $skipWpDrafts = !isset($options['skip_drafts']) || $options['skip_drafts'];
    $dryRun = !empty($options['dry_run']);
    $limit = (int) (isset($options['limit']) ? $options['limit'] : 0);

    $result = array('imported' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => array());

    if (!is_readable($xmlPath)) {
        $result['errors'][] = 'File not readable: ' . $xmlPath;
        return $result;
    }

    $raw = @file_get_contents($xmlPath);
    if ($raw === false || $raw === '') {
        $result['errors'][] = 'Could not read file.';
        return $result;
    }

    $xml = wpImportLoadXml($raw);
    if ($xml === false || $xml === null) {
        $result['errors'][] = 'Invalid XML.';
        return $result;
    }

    $ns = array(
        'wp' => 'http://wordpress.org/export/1.2/',
        'content' => 'http://purl.org/rss/1.0/modules/content/',
        'excerpt' => 'http://wordpress.org/export/1.2/excerpt/',
    );

    $channel = isset($xml->channel) ? $xml->channel : null;
    if (!$channel || !isset($channel->item)) {
        $result['errors'][] = 'No items in export.';
        return $result;
    }

    $attachmentUrls = array();
    foreach ($channel->item as $item) {
        $wp = $item->children($ns['wp']);
        if (!$wp) {
            continue;
        }
        $pt = isset($wp->post_type) ? (string) $wp->post_type : '';
        if ($pt !== 'attachment') {
            continue;
        }
        $postId = isset($wp->post_id) ? (string) $wp->post_id : '';
        if ($postId === '') {
            continue;
        }
        $url = '';
        if (isset($wp->attachment_url)) {
            $url = trim((string) $wp->attachment_url);
        }
        if ($url === '' && isset($item->enclosure['url'])) {
            $url = trim((string) $item->enclosure['url']);
        }
        if ($url !== '') {
            $attachmentUrls[$postId] = $url;
        }
    }

    $processed = 0;
    foreach ($channel->item as $item) {
        if ($limit > 0 && $processed >= $limit) {
            break;
        }

        $wp = $item->children($ns['wp']);
        $postType = ($wp && isset($wp->post_type)) ? (string) $wp->post_type : '';
        if ($postType !== 'post') {
            continue;
        }

        $wpStatus = ($wp && isset($wp->status)) ? (string) $wp->status : '';
        if ($skipWpDrafts && $wpStatus !== 'publish') {
            $result['skipped']++;
            continue;
        }

        $wpPostId = ($wp && isset($wp->post_id)) ? (int) $wp->post_id : 0;
        if ($wpPostId > 0 && $obj->newsExistsByWpPostId($wpPostId)) {
            $result['skipped']++;
            continue;
        }

        $title = trim((string) $item->title);
        if ($title === '') {
            $result['skipped']++;
            continue;
        }

        $content = '';
        $contentEnc = $item->children($ns['content']);
        if ($contentEnc && isset($contentEnc->encoded)) {
            $content = (string) $contentEnc->encoded;
        }
        $excerpt = '';
        $excerptEnc = $item->children($ns['excerpt']);
        if ($excerptEnc && isset($excerptEnc->encoded)) {
            $excerpt = (string) $excerptEnc->encoded;
        }

        $postDate = ($wp && isset($wp->post_date)) ? (string) $wp->post_date : '';
        if ($postDate === '') {
            $postDate = date('Y-m-d H:i:s');
        }
        $mytime = date('Y-m-d H:i:s', strtotime($postDate));

        $wpCategories = array();
        $keywordLabels = array();
        if (isset($item->category)) {
            foreach ($item->category as $cat) {
                $domain = isset($cat['domain']) ? (string) $cat['domain'] : '';
                if ($domain !== 'category') {
                    continue;
                }
                $nicename = isset($cat['nicename']) ? (string) $cat['nicename'] : '';
                $label = trim((string) $cat);
                $wpCategories[] = array('nicename' => $nicename, 'label' => $label);
                if ($label !== '') {
                    $keywordLabels[] = $label;
                }
            }
        }
        $keyword = wpSanitizeImportedKeyword(implode(', ', array_unique(array_filter($keywordLabels))));
        $catId = resolveHalchalCategoryId($wpCategories, $defaultCategory);

        $metaBundle = wpImportCollectPostMeta($wp, $ns);
        $viewCount = (int) $metaBundle['view'];

        $thumbId = wpImportGetPostMeta($wp, $ns, '_thumbnail_id');
        $thumbUrl = wpImportResolveFeaturedImageUrl($thumbId, $attachmentUrls, $metaBundle, $content);

        $formattedContent = wpImportFormatContent($content);
        $shortdesc = wpImportBuildShortdesc($excerpt, $formattedContent);

        $ytCode = '';
        $youtubeSources = array_merge($metaBundle['youtube_sources'], array($formattedContent));
        foreach ($youtubeSources as $src) {
            $ytCode = wpImportExtractYoutubeId($src);
            if ($ytCode !== '') {
                break;
            }
        }
        if ($ytCode !== '' && !wpImportIsVideoPost($wpCategories, $formattedContent, $metaBundle)) {
            $ytCode = '';
        }

        $n01image = '';
        if (!$skipImages && $thumbUrl !== '' && !$dryRun) {
            $n01image = $obj->downloadImageFromUrlToNewsThumb($thumbUrl);
        }

        $data = array(
            'title' => $title,
            'desc' => $formattedContent,
            'shortdesc' => $shortdesc,
            'mytime' => $mytime,
            'keyword' => $keyword,
            'n01type' => $catId,
            'user_id' => $userId,
            'publish' => $publish ? 1 : 0,
            'view' => $viewCount,
            'wp_post_id' => $wpPostId,
            'yt_code' => $ytCode,
        );
        if ($n01image !== '') {
            $data['n01image'] = $n01image;
        }

        if ($dryRun) {
            $result['imported']++;
            $processed++;
            continue;
        }

        $id = $obj->insertNewsFromWordPress($data);
        if ($id > 0) {
            $result['imported']++;
        } else {
            $result['failed']++;
            $result['errors'][] = 'Insert failed: ' . mb_substr($title, 0, 60, 'UTF-8');
        }
        $processed++;
        if (php_sapi_name() === 'cli' && $result['imported'] > 0 && $result['imported'] % 25 === 0) {
            echo '  … imported ' . $result['imported'] . " posts\n";
            @flush();
        }
    }

    return $result;
}
