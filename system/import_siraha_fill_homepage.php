<?php
/**
 * Fill empty homepage category slots only (not full site scrape).
 * Homepage needs: समाचार(1), प्रदेश(3), रोजगार(5), विज्ञान(6), खेल(28)
 * Also tops up राजनीति(4) if under 4.
 *
 * CLI: php system/import_siraha_fill_homepage.php
 */
require_once dirname(__DIR__) . '/system/config.php';
require_once dirname(__DIR__) . '/system/database.php';
require_once dirname(__DIR__) . '/system/function.php';

$obj = new Functions();
$base = 'https://www.sirahatimes.com';
$perCat = 4;

// Homepage empty / thin slots from homepage_layout
$targets = array(
    1 => array('label' => 'समाचार', 'need' => $perCat),
    3 => array('label' => 'प्रदेश', 'need' => $perCat),
    5 => array('label' => 'रोजगार', 'need' => $perCat),
    6 => array('label' => 'विज्ञान', 'need' => $perCat),
    28 => array('label' => 'खेल', 'need' => $perCat),
    4 => array('label' => 'राजनीति', 'need' => $perCat),
);

// Siraha category pages (slug => preferred local cat when assigning pool)
$sirahaCatPages = array(
    'pp-id-001' => 39, // विशेष → also usable as समाचार filler
    'pp-id-002' => 40,
    'pp-id-003' => 4,  // राजनीति
    'pp-id-004' => 41,
    'pp-id-005' => 42,
    'pp-id-006' => 28, // खेल (verify; may overlap)
    'pp-id-007' => 31,
    'pp-id-008' => 37,
    'pp-id-009' => 36,
    'pp-id-010' => 9,
    'pp-id-011' => 43,
);

function httpGet($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; HalchalImporter/1.1)',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_ENCODING => '',
    ));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 400 || $body === false) {
        return null;
    }
    return $body;
}

function absolutize($url, $base) {
    $url = html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8');
    if ($url === '' || strpos($url, 'data:') === 0) {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    if (strpos($url, '//') === 0) {
        return 'https:' . $url;
    }
    if ($url[0] === '/') {
        return rtrim($base, '/') . $url;
    }
    return rtrim($base, '/') . '/' . ltrim($url, '/');
}

function extractArticle($html, $base) {
    $out = array('title' => '', 'image' => '', 'html' => '', 'shortdesc' => '', 'author' => '', 'date_np' => '');
    if (preg_match('/property="og:title" content="([^"]*)"/u', $html, $m)) {
        $out['title'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    } elseif (preg_match('/<h1[^>]*>([\s\S]*?)<\/h1>/u', $html, $m)) {
        $out['title'] = trim(preg_replace('/\s+/u', ' ', strip_tags($m[1])));
    }
    if (preg_match('/property="og:image" content="([^"]*)"/u', $html, $m)) {
        $out['image'] = absolutize($m[1], $base);
    }
    if (preg_match('/property="og:description" content="([^"]*)"/u', $html, $m)) {
        $out['shortdesc'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    if (preg_match('/class="newsPublished"[\s\S]*?<ul>([\s\S]*?)<\/ul>/iu', $html, $m)) {
        $lis = array();
        if (preg_match_all('/<li>([\s\S]*?)<\/li>/u', $m[1], $lm)) {
            foreach ($lm[1] as $li) {
                $lis[] = trim(strip_tags($li));
            }
        }
        if (!empty($lis[0])) {
            $out['date_np'] = $lis[0];
        }
        if (!empty($lis[2])) {
            $out['author'] = $lis[2];
        }
    }
    if (preg_match('/class="newsShare"[\s\S]*?<\/div>\s*([\s\S]*?)(?:class="relatedNews|class="newsCatSec"|<\/div>\s*<\/div>\s*<\/div>\s*<div class="col-md-4")/iu', $html, $m)) {
        $body = $m[1];
    } elseif (preg_match('/class="singleNewsContainer"([\s\S]*?)(?:class="relatedNews|class="newsCatSec")/iu', $html, $m)) {
        $body = $m[1];
    } else {
        $body = '';
    }
    $body = preg_replace('/<script[\s\S]*?<\/script>/iu', '', $body);
    $body = preg_replace('/<div class="adRtSection"[\s\S]*?<\/div>/iu', '', $body);
    $body = preg_replace('/<a[^>]*>\s*<img[^>]*uploads\/ad\/[^>]*>\s*<\/a>/iu', '', $body);
    $body = preg_replace('/<(?!\/?(p|br|img|strong|b|em|i|ul|ol|li|h[2-4]|blockquote|figure|figcaption)\b)[^>]+>/iu', '', $body);
    $body = trim($body);
    if ($out['image'] === '' && preg_match('/<img[^>]+src="([^"]+)"/iu', $body, $im)) {
        $cand = absolutize($im[1], $base);
        if (stripos($cand, '/uploads/ad/') === false) {
            $out['image'] = $cand;
        }
    }
    if ($body === '' || mb_strlen(strip_tags($body)) < 80) {
        $text = $out['shortdesc'];
        $body = $text !== '' ? '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>' : '';
    } else {
        $body = preg_replace_callback('/(<img[^>]+src=")([^"]+)(")/iu', function ($mm) use ($base) {
            return $mm[1] . absolutize($mm[2], $base) . $mm[3];
        }, $body);
    }
    $out['html'] = $body;
    if ($out['shortdesc'] === '') {
        $out['shortdesc'] = mb_substr(preg_replace('/\s+/u', ' ', strip_tags($body)), 0, 280);
    }
    return $out;
}

function downloadImage($url, $destDir) {
    if ($url === '' || !is_dir($destDir)) {
        return '';
    }
    $bin = httpGet($url);
    if ($bin === null || strlen($bin) < 500) {
        return '';
    }
    $ext = 'jpg';
    $path = parse_url($url, PHP_URL_PATH);
    if ($path && preg_match('/\.(jpe?g|png|webp|gif)$/i', $path, $m)) {
        $ext = strtolower($m[1]);
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
    }
    $name = 'siraha_' . date('Ymd_His') . '_' . substr(md5($url . microtime(true)), 0, 8) . '.' . $ext;
    $full = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (@file_put_contents($full, $bin) === false) {
        return '';
    }
    return $name;
}

/** Score how well an article fits a local homepage category. */
function scoreForTarget($catId, $title, $html) {
    $blob = mb_strtolower($title . ' ' . strip_tags($html), 'UTF-8');
    $sets = array(
        28 => array('खेल', 'फुटबल', 'भलिबल', 'क्रिकेट', 'गोल्डकप', 'प्रतियोगिता', 'ब्ल्याक बेल्ट', 'विश्वकप', 'मार्शल'),
        5 => array('रोजगार', 'वैदेशिक', 'प्रवासी', 'कतार', 'रोजगारी', 'श्रम', 'विदेश', 'एनआरएनए', 'दोहा'),
        6 => array('विज्ञान', 'प्रविधि', 'टेक', 'डिजिटल', 'अनुसन्धान', 'अन्तरिक्ष', 'कम्प्युटर', 'एआई', 'इन्टरनेट', 'स्वास्थ्य सुशासन', 'क्षयरोग', 'एन्टिबायोटिक'),
        3 => array('प्रदेश', 'मधेश', 'मधेस', 'सिरहा', 'लहान', 'सप्तरी', 'गाउँपालिका', 'नगरपालिका', 'प्रदेशस्तरीय', 'स्थानीय'),
        4 => array('राजनीति', 'कांग्रेस', 'जसपा', 'नेता', 'मन्त्री', 'पार्टी', 'निर्वाचन', 'सिंहदरबार', 'नेतृत्व', 'अध्यक्ष'),
        1 => array('समाचार', 'अभियान', 'समाचार', 'राहत', 'समिति', 'कार्यक्रम'),
    );
    $words = isset($sets[$catId]) ? $sets[$catId] : array();
    $score = 0;
    foreach ($words as $w) {
        if (mb_stripos($blob, mb_strtolower($w, 'UTF-8')) !== false) {
            $score += 2;
        }
    }
    return $score;
}

function countPublishedInCat(Functions $obj, $catId) {
    $st = $obj->db->prepare('SELECT COUNT(*) FROM ' . NEWS . ' WHERE n01type = ? AND scheduled = 0 AND n01draft = 0');
    $st->execute(array((int) $catId));
    return (int) $st->fetchColumn();
}

// How many still needed?
$needed = array();
foreach ($targets as $cid => $meta) {
    $have = countPublishedInCat($obj, $cid);
    $want = max(0, (int) $meta['need'] - $have);
    if ($want > 0) {
        $needed[$cid] = $want;
        echo "Need {$want} more for #{$cid} {$meta['label']} (have {$have})\n";
    } else {
        echo "OK #{$cid} {$meta['label']} already has {$have}\n";
    }
}
if (empty($needed)) {
    echo "All homepage slots already filled. Nothing to import.\n";
    exit(0);
}

echo "\nCollecting article IDs from Siraha Times...\n";
$idHints = array(); // sid => preferred local cat from category page

$home = httpGet($base . '/');
if ($home && preg_match_all('/href="\/news\/(\d+)"/u', $home, $hm)) {
    foreach ($hm[1] as $id) {
        $id = (int) $id;
        if ($id > 0 && !isset($idHints[$id])) {
            $idHints[$id] = 0;
        }
    }
}

foreach ($sirahaCatPages as $slug => $preferCat) {
    $page = httpGet($base . '/category/' . $slug);
    if (!$page) {
        echo "  skip category page $slug\n";
        continue;
    }
    $n = 0;
    if (preg_match_all('/href="\/news\/(\d+)"/u', $page, $cm)) {
        foreach ($cm[1] as $nid) {
            $nid = (int) $nid;
            if ($nid <= 0) {
                continue;
            }
            if (!isset($idHints[$nid]) || $idHints[$nid] === 0) {
                $idHints[$nid] = (int) $preferCat;
            }
            $n++;
        }
    }
    echo "  $slug -> prefer local #$preferCat ($n links)\n";
    usleep(180000);
}

krsort($idHints, SORT_NUMERIC);
echo 'Candidates: ' . count($idHints) . "\n";

$imgDir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images';
if (!is_dir($imgDir)) {
    @mkdir($imgDir, 0755, true);
}

$imported = 0;
$skipped = 0;
$failed = 0;
$usedTitles = array();

foreach ($idHints as $sid => $hintCat) {
    $stillNeed = 0;
    foreach ($needed as $n) {
        $stillNeed += $n;
    }
    if ($stillNeed <= 0) {
        break;
    }

    $url = $base . '/news/' . $sid;
    echo "\n[$sid] $url\n";
    $html = httpGet($url);
    if (!$html) {
        echo "  fetch fail\n";
        $failed++;
        continue;
    }
    $art = extractArticle($html, $base);
    if ($art['title'] === '') {
        echo "  no title\n";
        $failed++;
        continue;
    }
    if (isset($usedTitles[$art['title']])) {
        echo "  skip same-batch duplicate\n";
        $skipped++;
        continue;
    }
    $chk = $obj->db->prepare('SELECT uin FROM ' . NEWS . ' WHERE n01title = ? LIMIT 1');
    $chk->execute(array($art['title']));
    if ($chk->fetch()) {
        echo '  skip existing: ' . mb_substr($art['title'], 0, 50) . "\n";
        $skipped++;
        continue;
    }

    // Pick best empty homepage target
    $bestCat = 0;
    $bestScore = -1;
    foreach ($needed as $cid => $left) {
        if ($left <= 0) {
            continue;
        }
        $score = scoreForTarget($cid, $art['title'], $art['html']);
        // Boost if Siraha category page matches this target
        if ($hintCat === (int) $cid) {
            $score += 5;
        }
        // Soft boost: map some hints to homepage empties
        if ($cid === 1 && in_array($hintCat, array(39, 40, 37, 31), true)) {
            $score += 2; // समाचार can take general
        }
        if ($cid === 3 && in_array($hintCat, array(37, 40, 31), true)) {
            $score += 1;
        }
        if ($cid === 5 && in_array($hintCat, array(9, 41), true)) {
            $score += 3;
        }
        if ($cid === 6 && in_array($hintCat, array(31, 45, 32), true)) {
            $score += 2;
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestCat = (int) $cid;
        }
    }
    if ($bestCat <= 0 || $bestScore < 1) {
        // Force into first still-needed slot so homepage fills even without strong keywords
        foreach ($needed as $cid => $left) {
            if ($left > 0) {
                $bestCat = (int) $cid;
                $bestScore = 0;
                break;
            }
        }
    }
    if ($bestCat <= 0) {
        break;
    }

    $fname = '';
    if ($art['image'] !== '') {
        $fname = downloadImage($art['image'], $imgDir);
        echo $fname !== '' ? "  image ok\n" : "  image fail\n";
    }

    $mytime = date('Y-m-d H:i:s', time() - ($imported * 90));
    $keyword = 'siraha_id:' . $sid . ($art['author'] !== '' ? ', ' . $art['author'] : '');
    $sub = $art['date_np'] !== '' ? $art['date_np'] . ($art['author'] !== '' ? ' · ' . $art['author'] : '') : $art['author'];
    $catLabel = isset($targets[$bestCat]) ? $targets[$bestCat]['label'] : ('cat' . $bestCat);

    $newId = $obj->insertNewsFromWordPress(array(
        'title' => $art['title'],
        'desc' => $art['html'],
        'shortdesc' => $art['shortdesc'],
        'mytime' => $mytime,
        'keyword' => $keyword,
        'n01type' => $bestCat,
        'user_id' => 1,
        'sub_title' => $sub,
        'n01image' => $fname,
        'publish' => true,
        'meta_description' => mb_substr($art['shortdesc'], 0, 160),
        'meta_keywords' => $catLabel . ', Siraha Times, सिरहा',
        'wp_post_id' => $sid,
    ));

    if ($newId > 0) {
        $imported++;
        $usedTitles[$art['title']] = true;
        $needed[$bestCat]--;
        if ($needed[$bestCat] <= 0) {
            unset($needed[$bestCat]);
        }
        echo "  OK -> #$newId | $catLabel ($bestCat) score=$bestScore | " . mb_substr($art['title'], 0, 55) . "\n";
    } else {
        echo "  INSERT FAILED\n";
        $failed++;
    }
    usleep(280000);
}

echo "\n======= Done =======\n";
echo "Imported: $imported | skipped: $skipped | failed: $failed\n";
echo "Remaining needs:\n";
foreach ($targets as $cid => $meta) {
    $have = countPublishedInCat($obj, $cid);
    echo "  #{$cid} {$meta['label']}: $have / {$meta['need']}\n";
}
