<?php
/**
 * Keep only Siraha Times categories in menu; disable extras.
 * CLI: php system/align_categories_to_siraha.php
 */
require_once dirname(__DIR__) . '/system/config.php';
require_once dirname(__DIR__) . '/system/database.php';
require_once dirname(__DIR__) . '/system/function.php';

$obj = new Functions();
$pdo = $obj->db;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Exact nav order from https://www.sirahatimes.com/
$siraha = array(
    array('name' => 'विशेष', 'eng' => 'bishesh', 'order' => 1),
    array('name' => 'राष्ट्रिय', 'eng' => 'rastriya', 'order' => 2),
    array('name' => 'राजनीति', 'eng' => 'politics', 'order' => 3),
    array('name' => 'अन्तर्राष्ट्रिय', 'eng' => 'antarastriya', 'order' => 4),
    array('name' => 'मनोरञ्जन', 'eng' => 'manoranjan', 'order' => 5),
    array('name' => 'खेल', 'eng' => 'khel', 'order' => 6),
    array('name' => 'स्वास्थ्य', 'eng' => 'health', 'order' => 7),
    array('name' => 'समाज', 'eng' => 'society', 'order' => 8),
    array('name' => 'अपराध/बिचित्र', 'eng' => 'aparadh', 'order' => 9),
    array('name' => 'आर्थिक', 'eng' => 'arthik', 'order' => 10),
    array('name' => 'दुर्घटना', 'eng' => 'durghatana', 'order' => 11),
    // "थप" dropdown
    array('name' => 'अन्तर्वार्ता', 'eng' => 'interview', 'order' => 12),
    array('name' => 'विचार', 'eng' => 'opinion', 'order' => 13),
    array('name' => 'ताजा अपडेट', 'eng' => 'taja-update', 'order' => 14),
    array('name' => 'मैथिलि सनेस/स्थानीय', 'eng' => 'maithili', 'order' => 15),
    array('name' => 'मुख्य समाचार', 'eng' => 'main-news', 'order' => 16),
    array('name' => 'शिक्षा', 'eng' => 'education', 'order' => 17),
    array('name' => 'प्रबिर्ती', 'eng' => 'pravritti', 'order' => 18),
);

$keepIds = array();
$sel = $pdo->prepare('SELECT cat01id FROM n02news_cat WHERE cat01category = ? LIMIT 1');
$ins = $pdo->prepare("INSERT INTO n02news_cat (parent_id, cat01category, eng_title, menu, news_order, menu_order, img_width, img_height, status, meta_description, meta_keywords) VALUES (0, ?, ?, 1, 0, ?, '', '', 1, '', '')");
$upd = $pdo->prepare('UPDATE n02news_cat SET parent_id = 0, eng_title = ?, menu = 1, menu_order = ?, status = 1 WHERE cat01id = ?');

echo "Siraha categories (keep/add):\n";
foreach ($siraha as $c) {
    $sel->execute(array($c['name']));
    $id = $sel->fetchColumn();
    if ($id) {
        $upd->execute(array($c['eng'], $c['order'], (int) $id));
        echo "  KEEP #{$id} {$c['name']} (menu_order={$c['order']})\n";
    } else {
        $ins->execute(array($c['name'], $c['eng'], $c['order']));
        $id = (int) $pdo->lastInsertId();
        echo "  ADD  #{$id} {$c['name']} (menu_order={$c['order']})\n";
    }
    $keepIds[] = (int) $id;
}

$in = implode(',', $keepIds);
$disabled = $pdo->exec("UPDATE n02news_cat SET menu = 0, status = 0 WHERE cat01id NOT IN ($in)");
echo "\nDisabled non-Siraha categories: $disabled\n";

echo "\nActive menu now:\n";
$rows = $pdo->query('SELECT cat01id, cat01category, menu_order, menu, status FROM n02news_cat WHERE menu = 1 AND status = 1 ORDER BY menu_order, cat01id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "  {$r['menu_order']}. #{$r['cat01id']} {$r['cat01category']}\n";
}

echo "\nHidden (not on sirahatimes.com):\n";
$rows = $pdo->query('SELECT cat01id, cat01category FROM n02news_cat WHERE menu = 0 OR status = 0 ORDER BY cat01id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "  #{$r['cat01id']} {$r['cat01category']}\n";
}
