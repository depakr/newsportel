<?php
/**
 * Import ~10 recent news from sirahatimes.com into local DB with images + categories.
 * CLI: php system/import_siraha_news.php
 */
require_once dirname(__DIR__) . '/system/config.php';
require_once dirname(__DIR__) . '/system/database.php';
require_once dirname(__DIR__) . '/system/function.php';

$obj = new Functions();
$limit = 10;
$base = 'https://www.sirahatimes.com';

$catNameToLocal = array(
    'विशेष' => 39,
    'राष्ट्रिय' => 40,
    'राजनीति' => 4,
    'अन्तर्राष्ट्रिय' => 41,
    'मनोरञ्जन' => 42,
    'खेल' => 28,
    'स्वास्थ्य' => 31,
    'समाज' => 37,
    'अपराध/बिचित्र' => 36,
    'अपराध' => 36,
    'आर्थिक' => 9,
    'दुर्घटना' => 43,
    'अन्तर्वार्ता' => 8,
    'विचार' => 7,
    'ताजा अपडेट' => 44,
    'मैथिलि सनेस/स्थानीय' => 2,
    'मुख्य समाचार' => 11,
    'शिक्षा' => 32,
    'प्रबिर्ती' => 45,
);

function httpGet($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; HalchalImporter/1.0)',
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
    if ($url === '' || strpos($url, 'data:') === 0) return '';
    if (preg_match('#^https?://#i', $url)) return $url;
    if (strpos($url, '//') === 0) return 'https:' . $url;
    if ($url[0] === '/') return rtrim($base, '/') . $url;
    return rtrim($base, '/') . '/' . ltrim($url, '/');
}

function mapCategoryByKeywords($title, $html, $catNameToLocal) {
    $blob = $title . ' ' . strip_tags($html);
    $rules = array(
        'दुर्घटना' => array('दुर्घटना', 'ठक्कर', 'मृत्यु', 'घाइते', 'बस', 'मोटरसाइकल'),
        'अपराध/बिचित्र' => array('गाँजा', 'लागुऔषध', 'पक्राउ', 'तस्करी', 'हत्या', 'चोरी', 'अपराध'),
        'स्वास्थ्य' => array('स्वास्थ्य', 'अस्पताल', 'सर्पदंश', 'क्षयरोग', 'बिरामी', 'उपचार', 'औषधि', 'प्रसूति'),
        'राजनीति' => array('राजनीति', 'कांग्रेस', 'जसपा', 'नेता', 'मन्त्री', 'पार्टी', 'निर्वाचन', 'सिंहदरबार'),
        'खेल' => array('खेल', 'फुटबल', 'भलिबल', 'क्रिकेट', 'गोल्डकप', 'प्रतियोगिता'),
        'आर्थिक' => array('आर्थिक', 'बैंक', 'बजेट', 'रुपैयाँ', 'व्यापार', 'बजार'),
        'शिक्षा' => array('शिक्षा', 'विद्यालय', 'विद्यालय', 'कलेज', 'विद्यार्थी'),
        'समाज' => array('समाज', 'स्वच्छता', 'अभियान', 'समुदाय', 'गाउँपालिका', 'नगरपालिका'),
        'अन्तर्राष्ट्रिय' => array('कतार', 'विदेश', 'अन्तर्राष्ट्रिय', 'एनआरएनए'),
        'मनोरञ्जन' => array('मनोरञ्जन', 'फिल्म', 'सांस्कृतिक', 'मेला', 'पूजा'),
        'राष्ट्रिय' => array('राष्ट्रिय', 'संविधान', 'प्रधानमन्त्री', 'नेपाल'),
        'विशेष' => array('विशेष', 'सुशासन', 'विश्लेषण'),
    );
    foreach ($rules as $cat => $words) {
        foreach ($words as $w) {
            if (mb_stripos($blob, $w) !== false && isset($catNameToLocal[$cat])) {
                return array($catNameToLocal[$cat], $cat);
            }
        }
    }
    return array(44, 'ताजा अपडेट'); // default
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
            foreach ($lm[1] as $li) $lis[] = trim(strip_tags($li));
        }
        if (!empty($lis[0])) $out['date_np'] = $lis[0];
        if (!empty($lis[2])) $out['author'] = $lis[2];
    }
    // Body: from after newsShare until relatedNews / newsCatSec
    if (preg_match('/class="newsShare"[\s\S]*?<\/div>\s*([\s\S]*?)(?:class="relatedNews|class="newsCatSec"|<\/div>\s*<\/div>\s*<\/div>\s*<div class="col-md-4")/iu', $html, $m)) {
        $body = $m[1];
    } elseif (preg_match('/class="singleNewsContainer"([\s\S]*?)(?:class="relatedNews|class="newsCatSec")/iu', $html, $m)) {
        $body = $m[1];
    } else {
        $body = '';
    }
    // Remove ads and scripts
    $body = preg_replace('/<script[\s\S]*?<\/script>/iu', '', $body);
    $body = preg_replace('/<div class="adRtSection"[\s\S]*?<\/div>/iu', '', $body);
    $body = preg_replace('/<a[^>]*>\s*<img[^>]*uploads\/ad\/[^>]*>\s*<\/a>/iu', '', $body);
    // Keep paragraphs / images
    $body = preg_replace('/<(?!\/?(p|br|img|strong|b|em|i|ul|ol|li|h[2-4]|blockquote|figure|figcaption)\b)[^>]+>/iu', '', $body);
    $body = trim($body);
    // Prefer og image if body has no good image
    if ($out['image'] === '' && preg_match('/<img[^>]+src="([^"]+)"/iu', $body, $im)) {
        $cand = absolutize($im[1], $base);
        if (stripos($cand, '/uploads/ad/') === false) $out['image'] = $cand;
    }
    // Build clean HTML content from text if needed
    if ($body === '' || mb_strlen(strip_tags($body)) < 80) {
        $text = $out['shortdesc'];
        $body = $text !== '' ? '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>' : '';
    } else {
        // Normalize img src to absolute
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
    if ($url === '' || !is_dir($destDir)) return '';
    $bin = httpGet($url);
    if ($bin === null || strlen($bin) < 500) return '';
    $ext = 'jpg';
    $path = parse_url($url, PHP_URL_PATH);
    if ($path && preg_match('/\.(jpe?g|png|webp|gif)$/i', $path, $m)) {
        $ext = strtolower($m[1]);
        if ($ext === 'jpeg') $ext = 'jpg';
    }
    $name = 'siraha_' . date('Ymd_His') . '_' . substr(md5($url . microtime(true)), 0, 8) . '.' . $ext;
    $full = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (@file_put_contents($full, $bin) === false) return '';
    return $name;
}

echo "Fetching homepage...\n";
$home = httpGet($base . '/');
if (!$home) {
    fwrite(STDERR, "Failed to fetch homepage\n");
    exit(1);
}

// Collect news IDs from ticker / home (prefer higher IDs = newer)
preg_match_all('/href="\/news\/(\d+)"/u', $home, $hm);
$ids = array();
foreach ($hm[1] as $id) {
    $id = (int) $id;
    if ($id >= 8000) $ids[$id] = true;
}
krsort($ids, SORT_NUMERIC);
$ids = array_slice(array_keys($ids), 0, $limit + 5);
echo "Candidate IDs: " . implode(', ', array_slice($ids, 0, $limit)) . "\n";

// Also map from category pages for better category accuracy (first few)
$sirahaCatPages = array(
    'pp-id-001' => 'विशेष',
    'pp-id-002' => 'राष्ट्रिय',
    'pp-id-003' => 'राजनीति',
    'pp-id-007' => 'स्वास्थ्य',
    'pp-id-008' => 'समाज',
    'pp-id-009' => 'अपराध/बिचित्र',
    'pp-id-010' => 'आर्थिक',
    'pp-id-011' => 'दुर्घटना',
    'pp-id-006' => 'खेल',
);
$idToCat = array();
foreach ($sirahaCatPages as $slug => $catName) {
    $page = httpGet($base . '/category/' . $slug);
    if (!$page) continue;
    if (preg_match_all('/href="\/news\/(\d+)"/u', $page, $cm)) {
        foreach ($cm[1] as $nid) {
            $nid = (int) $nid;
            if (!isset($idToCat[$nid])) $idToCat[$nid] = $catName;
        }
    }
    echo "Mapped category page $catName\n";
    usleep(200000);
}

$imgDir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images';
if (!is_dir($imgDir)) {
    @mkdir($imgDir, 0755, true);
}

$imported = 0;
$skip = 0;
$n = 0;
foreach ($ids as $sid) {
    if ($imported >= $limit) break;
    $url = $base . '/news/' . $sid;
    echo "\n[$sid] Fetching $url ...\n";
    $html = httpGet($url);
    if (!$html) {
        echo "  fail fetch\n";
        continue;
    }
    $art = extractArticle($html, $base);
    if ($art['title'] === '') {
        echo "  no title\n";
        continue;
    }
    // Dedupe by title
    $chk = $obj->db->prepare('SELECT uin FROM ' . NEWS . ' WHERE n01title = ? LIMIT 1');
    $chk->execute(array($art['title']));
    if ($chk->fetch()) {
        echo "  skip duplicate: " . mb_substr($art['title'], 0, 50) . "\n";
        $skip++;
        continue;
    }

    // Prefer title/content keywords; Siraha category pages often list mixed recent items.
    list($catId, $catLabel) = mapCategoryByKeywords($art['title'], $art['html'], $catNameToLocal);
    if (isset($idToCat[$sid]) && isset($catNameToLocal[$idToCat[$sid]]) && $catLabel === 'ताजा अपडेट') {
        $catLabel = $idToCat[$sid];
        $catId = $catNameToLocal[$catLabel];
    }

    $fname = '';
    if ($art['image'] !== '') {
        echo "  image: {$art['image']}\n";
        $fname = downloadImage($art['image'], $imgDir);
        echo $fname !== '' ? "  saved: $fname\n" : "  image download failed\n";
    }

    // Stagger times so they appear as newest
    $mytime = date('Y-m-d H:i:s', time() - ($imported * 120));
    $keyword = 'siraha_id:' . $sid . ($art['author'] !== '' ? ', ' . $art['author'] : '');
    $sub = $art['date_np'] !== '' ? $art['date_np'] . ($art['author'] !== '' ? ' · ' . $art['author'] : '') : $art['author'];

    $newId = $obj->insertNewsFromWordPress(array(
        'title' => $art['title'],
        'desc' => $art['html'],
        'shortdesc' => $art['shortdesc'],
        'mytime' => $mytime,
        'keyword' => $keyword,
        'n01type' => $catId,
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
        echo "  OK -> local #$newId | cat=$catLabel ($catId) | " . mb_substr($art['title'], 0, 60) . "\n";
    } else {
        echo "  INSERT FAILED\n";
    }
    usleep(350000);
}

echo "\nDone. Imported: $imported, skipped duplicates: $skip\n";
