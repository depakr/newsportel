<?php
if (!isset($obj)) {
    include dirname(__DIR__) . '/system/application_top.php';
}
$obj->ensureContactPageColumns();
$getPage = $obj->getPage(2);
if (!isset($thePage)) {
    $thePage = 'home';
}
?>
<!DOCTYPE html>
<html lang="ne">
	<head>
	    
	    <meta charset="utf-8">
	    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
	     <meta property="fb:pages" content="1260658317294491" />
	    
        <meta name="viewport" content="width=device-width, initial-scale=1">
		  <?php
        switch ($thePage) {
            case 'newsDetails':
                if (!isset($news) || !is_array($news)) {
                    $_news_id = $obj->resolveNewsArticleIdFromRequest();
                    if ($_news_id <= 0) {
                        require dirname(__DIR__) . '/error-404.php';
                        exit;
                    }
                    $news = $obj->loadNewsForOgScrape($_news_id);
                    if (!$news || !is_array($news)) {
                        require dirname(__DIR__) . '/error-404.php';
                        exit;
                    }
                }
                $og_img = $obj->getNewsOgImageMetaForArticle($news);
                $fbimage = $og_img['url'];
                $page_title = Functions::fixNepaliMojibake(stripslashes($news['n01title']));
                $desc = $obj->getNewsShareDescription($news, 200);
                if (trim($desc) === '') {
                    $desc = $page_title;
                }
                $news_og_url = $obj->buildNewsPublicUrl($news);
                $news_human_url = $news_og_url;
                $news_pretty_url = $obj->buildNewsPrettyUrl($news);
                $og_title_out = $obj->safeOgMetaText($page_title);
                if ($og_title_out === '') {
                    $og_title_out = $obj->safeOgMetaText($obj->getSiteSetting('site_title', 'udaypost'));
                }
                $og_desc_out = $obj->safeOgMetaText($desc);
                if ($og_desc_out === '') {
                    $og_desc_out = $og_title_out;
                }
                $fb_app_id = isset($obj) ? trim($obj->getSiteSetting('facebook_app_id', '')) : '';
                ?>

                <meta property="og:type" content="article">
                <meta property="og:description" content="<?php echo $og_desc_out; ?>">
                <meta property="og:title" content="<?php echo $og_title_out; ?>" />
                <meta property="og:url" content="<?php echo htmlspecialchars($news_og_url, ENT_QUOTES, 'UTF-8'); ?>" />
                <meta property="og:image" content="<?php echo htmlspecialchars($fbimage, ENT_QUOTES, 'UTF-8'); ?>" />
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($fbimage, ENT_QUOTES, 'UTF-8'); ?>" />
                <?php if (!empty($og_img['width']) && !empty($og_img['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img['height']; ?>">
                <?php endif; ?>
                <?php if (!empty($og_img['type'])): ?>
                <meta property="og:image:type" content="<?php echo htmlspecialchars($og_img['type'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <meta property="og:image:alt" content="<?php echo $og_title_out; ?>" />
                <meta property="og:site_name" content="<?php echo htmlspecialchars(isset($obj) ? $obj->getSiteSetting('site_title', '') : '', ENT_QUOTES, 'UTF-8'); ?>" />
                <?php if ($fb_app_id !== ''): ?>
                <meta property="fb:app_id" content="<?php echo htmlspecialchars($fb_app_id, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo $og_title_out; ?>">
                <meta name="twitter:description" content="<?php echo $og_desc_out; ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($fbimage, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($news['posted_on'])): ?>
                <meta property="article:published_time" content="<?php echo htmlspecialchars(date('c', strtotime($news['posted_on'])), ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <link rel="canonical" href="<?php echo htmlspecialchars($news_human_url, ENT_QUOTES, 'UTF-8'); ?>">

                <?php
                break;

            case 'about-us':
            case 'team':
            case 'news':
            case 'contact-us':
            case 'video':
            case 'e-paper':
            case 'home':
            case 'shorts':
                $page_key = 'page_title_' . str_replace('-', '_', $thePage);
                if ($thePage === 'shorts') {
                    $page_title = 'शर्टस्';
                    if (isset($obj) && $obj->getSiteSetting('site_title', '') !== '') {
                        $page_title .= ' — ' . $obj->getSiteSetting('site_title', '');
                    }
                } else {
                    $page_title = (isset($obj) && $obj->getSiteSetting($page_key) !== '') ? $obj->getSiteSetting($page_key) : (isset($obj) ? $obj->getSiteSetting('site_title', '') : '');
                }
                break;
            case 'mausam':
                $page_title = (isset($wxOgMeta['title']) && $wxOgMeta['title'] !== '')
                    ? $wxOgMeta['title']
                    : 'मौसम पूर्वानुमान';
                break;
            case 'forex':
                $page_title = (isset($fxOgMeta['title']) && $fxOgMeta['title'] !== '')
                    ? $fxOgMeta['title']
                    : 'विदेशी मुद्रा विनिमय दर FOREX';
                break;
            case 'rashifal':
                $page_title = (isset($rfOgMeta['title']) && $rfOgMeta['title'] !== '')
                    ? $rfOgMeta['title']
                    : 'राशिफल';
                break;
            case 'gold-silver':
                $page_title = (isset($metalOgMeta['title']) && $metalOgMeta['title'] !== '')
                    ? $metalOgMeta['title']
                    : 'सुनचाँदी दर GOLD / SILVER PRICE';
                break;
            case 'ipo':
                $page_title = (isset($ipoOgMeta['title']) && $ipoOgMeta['title'] !== '')
                    ? $ipoOgMeta['title']
                    : 'आईपीओ सूची';
                break;
            case 'fuel-prices':
                $page_title = (isset($fuelOgMeta['title']) && $fuelOgMeta['title'] !== '')
                    ? $fuelOgMeta['title']
                    : 'इन्धन मूल्य — Petrol / Diesel / LPG';
                break;
            case 'nepse':
                $page_title = (isset($nepseOgMeta['title']) && $nepseOgMeta['title'] !== '')
                    ? $nepseOgMeta['title']
                    : 'NEPSE — शेयर बजार';
                break;
            case 'patro':
                $page_title = (isset($patroOgMeta['title']) && $patroOgMeta['title'] !== '')
                    ? $patroOgMeta['title']
                    : 'नेपाली पात्रो — बिदा र पर्व';
                break;
            case 'exam-results':
                $page_title = (isset($examOgMeta['title']) && $examOgMeta['title'] !== '')
                    ? $examOgMeta['title']
                    : 'परीक्षा नतिजा — SEE / NEB';
                break;
            case 'helpline':
                $page_title = (isset($hlOgMeta['title']) && $hlOgMeta['title'] !== '')
                    ? $hlOgMeta['title']
                    : 'आपतकालीन हेल्पलाइन — नेपाल';
                break;
            case 'survey':
                $page_title = (isset($surveyOgMeta['title']) && $surveyOgMeta['title'] !== '')
                    ? $surveyOgMeta['title']
                    : 'ताली र गाली — दैनिक सर्वेक्षण';
                break;
            case 'rss':
                $page_title = (isset($rssOgMeta['title']) && $rssOgMeta['title'] !== '')
                    ? $rssOgMeta['title']
                    : 'RSS Feed — समाचार फिड';
                break;
            case 'category':
                if (isset($categoryRow) && !empty($categoryRow['cat01category'])) {
                    $page_title = stripslashes($categoryRow['cat01category']);
                    $cat_slug = isset($categoryRow['eng_title']) && $categoryRow['eng_title'] !== '' ? str_replace(' ', '-', $categoryRow['eng_title']) : str_replace(' ', '-', $categoryRow['cat01category']);
                    $category_og_url = isset($obj)
                        ? $obj->getAbsolutePublicUrl('news-article/' . (int) $categoryRow['cat01id'] . '/' . rawurlencode($cat_slug))
                        : SITE_URL . 'news-article/' . (int) $categoryRow['cat01id'] . '/' . rawurlencode($cat_slug);
                    $site_meta = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
                    $category_meta_desc = !empty(trim($categoryRow['meta_description'] ?? '')) ? trim($categoryRow['meta_description']) : $page_title . ' — ' . (mb_strlen($site_meta) > 0 ? mb_substr($site_meta, 0, 100) : 'news, Nepal');
                } else {
                    $page_title = isset($obj) ? $obj->getSiteSetting('site_title', '') : '';
                }
                break;
            default : $page_title = isset($obj) ? $obj->getSiteSetting('site_title', '') : '';
                break;
        }
        $og_site_name = isset($obj) ? $obj->getSiteSetting('site_title', '') : '';
        if ($og_site_name === '') $og_site_name = isset($obj) ? $obj->getSiteSetting('site_title', '') : '';
        $og_image_default = isset($obj) ? $obj->getShareFallbackImageUrl() : (defined('IMAGE_URL') ? IMAGE_URL . 'logo.png' : rtrim(SITE_URL, '/') . '/assets/images/logo.png');
        $og_img_default = isset($obj) ? $obj->getOgImageMeta($og_image_default) : array('url' => $og_image_default, 'width' => 0, 'height' => 0);
        $og_image_default = $og_img_default['url'];
        $og_desc_default = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
        $og_url_default = isset($obj) ? $obj->getAbsolutePublicUrl('/') : rtrim(SITE_URL, '/') . '/';
        if ($thePage === 'category' && isset($category_og_url)):
        ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars(isset($category_meta_desc) ? $category_meta_desc : $og_desc_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($category_og_url, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
        <?php elseif ($thePage === 'mausam' && isset($wxOgMeta) && is_array($wxOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($wxOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($wxOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($wxOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($wxOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($wxOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($wxOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'forex' && isset($fxOgMeta) && is_array($fxOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($fxOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($fxOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($fxOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($fxOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($fxOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($fxOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'rashifal' && isset($rfOgMeta) && is_array($rfOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($rfOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($rfOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($rfOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($rfOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($rfOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($rfOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'gold-silver' && isset($metalOgMeta) && is_array($metalOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($metalOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($metalOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($metalOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($metalOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($metalOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($metalOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'ipo' && isset($ipoOgMeta) && is_array($ipoOgMeta)): ?>
                <?php
                $ipo_og_image = !empty($ipoOgMeta['image']) ? $ipoOgMeta['image'] : $og_image_default;
                ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($ipoOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($ipoOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($ipoOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($ipo_og_image, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($ipo_og_image, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($ipoOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($ipoOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($ipo_og_image, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($ipoOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'fuel-prices' && isset($fuelOgMeta) && is_array($fuelOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($fuelOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($fuelOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($fuelOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($fuelOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($fuelOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($fuelOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'nepse' && isset($nepseOgMeta) && is_array($nepseOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($nepseOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($nepseOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($nepseOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($nepseOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($nepseOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($nepseOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'patro' && isset($patroOgMeta) && is_array($patroOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($patroOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($patroOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($patroOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($patroOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($patroOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($patroOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'exam-results' && isset($examOgMeta) && is_array($examOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($examOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($examOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($examOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($examOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($examOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($examOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'helpline' && isset($hlOgMeta) && is_array($hlOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($hlOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($hlOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($hlOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($hlOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($hlOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($hlOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'survey' && isset($surveyOgMeta) && is_array($surveyOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($surveyOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($surveyOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($surveyOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($surveyOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($surveyOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($surveyOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage === 'rss' && isset($rssOgMeta) && is_array($rssOgMeta)): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($rssOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($rssOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($rssOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:title" content="<?php echo htmlspecialchars($rssOgMeta['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <meta name="twitter:description" content="<?php echo htmlspecialchars($rssOgMeta['description'], ENT_QUOTES, 'UTF-8'); ?>">
                <link rel="canonical" href="<?php echo htmlspecialchars($rssOgMeta['url'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($thePage !== 'newsDetails'): ?>
                <meta property="og:type" content="website">
                <meta property="og:title" content="<?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:description" content="<?php echo htmlspecialchars($og_desc_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:url" content="<?php echo htmlspecialchars($og_url_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($og_img_default['width']) && !empty($og_img_default['height'])): ?>
                <meta property="og:image:width" content="<?php echo (int) $og_img_default['width']; ?>">
                <meta property="og:image:height" content="<?php echo (int) $og_img_default['height']; ?>">
                <?php endif; ?>
                <meta name="twitter:card" content="summary_large_image">
                <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image_default, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
        <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>  
		<?php
		if ($thePage === 'newsDetails' && isset($news)) {
		    $meta_desc = !empty(trim($news['meta_description'] ?? '')) ? trim($news['meta_description']) : (isset($desc) ? $desc . '...' : (isset($obj) ? $obj->getSiteSetting('meta_description', '') : ''));
		    if ($meta_desc === '') $meta_desc = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
		    $meta_kw = !empty(trim($news['meta_keywords'] ?? '')) ? trim($news['meta_keywords']) : (isset($obj) ? $obj->getSiteSetting('meta_keywords', '') : '');
		    if ($meta_kw === '') $meta_kw = isset($obj) ? $obj->getSiteSetting('meta_keywords', '') : '';
		} elseif ($thePage === 'category' && isset($categoryRow)) {
		    $meta_desc = !empty(trim($categoryRow['meta_description'] ?? '')) ? trim($categoryRow['meta_description']) : (isset($category_meta_desc) ? $category_meta_desc : (isset($obj) ? $obj->getSiteSetting('meta_description', '') : ''));
		    if ($meta_desc === '') $meta_desc = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
		    if ($meta_desc === '') {
		    $site_meta = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
		    $meta_desc = stripslashes($categoryRow['cat01category']) . ($site_meta !== '' ? ' — ' . $site_meta : '');
		    }
		    $meta_kw = !empty(trim($categoryRow['meta_keywords'] ?? '')) ? trim($categoryRow['meta_keywords']) : (isset($obj) ? $obj->getSiteSetting('meta_keywords', '') : '');
		    if ($meta_kw === '') $meta_kw = isset($obj) ? $obj->getSiteSetting('meta_keywords', '') : '';
		} elseif ($thePage === 'mausam' && isset($wxOgMeta) && is_array($wxOgMeta)) {
		    $meta_desc = $wxOgMeta['description'];
		    $meta_kw = 'मौसम, पूर्वानुमान, नेपाल, weather, forecast';
		} elseif ($thePage === 'forex' && isset($fxOgMeta) && is_array($fxOgMeta)) {
		    $meta_desc = $fxOgMeta['description'];
		    $meta_kw = 'forex, विनिमय दर, NRB, मुद्रा, नेपाल';
		} elseif ($thePage === 'rashifal' && isset($rfOgMeta) && is_array($rfOgMeta)) {
		    $meta_desc = $rfOgMeta['description'];
		    $meta_kw = 'राशिफल, नेपाली राशिफल, दैनिक राशिफल, ज्योतिष';
		} elseif ($thePage === 'gold-silver' && isset($metalOgMeta) && is_array($metalOgMeta)) {
		    $meta_desc = $metalOgMeta['description'];
		    $meta_kw = 'सुनचाँदी दर, सुनको दर, चाँदीको दर, FENEGOSIDA, नेपाल';
		} elseif ($thePage === 'ipo' && isset($ipoOgMeta) && is_array($ipoOgMeta)) {
		    $meta_desc = $ipoOgMeta['description'];
		    $meta_kw = 'आईपीओ, IPO, नेपाल, शेयर, सार्वजनिक निष्कासन';
		} elseif ($thePage === 'fuel-prices' && isset($fuelOgMeta) && is_array($fuelOgMeta)) {
		    $meta_desc = $fuelOgMeta['description'];
		    $meta_kw = 'इन्धन, पेट्रोल, डिजेल, एलपीजी, NOC, नेपाल';
		} elseif ($thePage === 'nepse' && isset($nepseOgMeta) && is_array($nepseOgMeta)) {
		    $meta_desc = $nepseOgMeta['description'];
		    $meta_kw = 'NEPSE, शेयर बजार, नेपाल, सूचकांक, लगानी';
		} elseif ($thePage === 'patro' && isset($patroOgMeta) && is_array($patroOgMeta)) {
		    $meta_desc = $patroOgMeta['description'];
		    $meta_kw = 'नेपाली पात्रो, बिदा, पर्व, क्यालेन्डर, वि.सं.';
		} elseif ($thePage === 'exam-results' && isset($examOgMeta) && is_array($examOgMeta)) {
		    $meta_desc = $examOgMeta['description'];
		    $meta_kw = 'परीक्षा नतिजा, SEE, NEB, कक्षा १०, कक्षा १२, नेपाल';
		} elseif ($thePage === 'helpline' && isset($hlOgMeta) && is_array($hlOgMeta)) {
		    $meta_desc = $hlOgMeta['description'];
		    $meta_kw = 'हेल्पलाइन, आपतकालीन, प्रहरी १००, एम्बुलेन्स १०२, नेपाल';
		} elseif ($thePage === 'survey' && isset($surveyOgMeta) && is_array($surveyOgMeta)) {
		    $meta_desc = $surveyOgMeta['description'];
		    $meta_kw = 'ताली, गाली, सर्वेक्षण, मत, दैनिक नतिजा, नेपाल';
		} elseif ($thePage === 'rss' && isset($rssOgMeta) && is_array($rssOgMeta)) {
		    $meta_desc = $rssOgMeta['description'];
		    $meta_kw = 'RSS, समाचार फिड, नेपाल, subscribe, feed';
		} else {
		    $meta_desc = isset($obj) ? $obj->getSiteSetting('meta_description', '') : '';
		    $meta_kw = isset($obj) ? $obj->getSiteSetting('meta_keywords', '') : '';
		}
		$ga_id = isset($obj) ? trim($obj->getSiteSetting('ga_tracking_id', '')) : '';
		?>
		<meta name="description" content="<?php echo htmlspecialchars($meta_desc, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="keywords" content="<?php echo htmlspecialchars($meta_kw, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="author" content="<?php echo htmlspecialchars(isset($obj) ? $obj->getSiteSetting('site_title', '') : '', ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="robots" content="index, follow">
		<!--Favicon-->
		<?php
		$site_favicon = isset($obj) ? $obj->getSiteSetting('site_favicon', 'fav.png') : 'fav.png';
		$fav_path = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $site_favicon : '';
		$fav_v = ($fav_path && file_exists($fav_path)) ? filemtime($fav_path) : time();
		?>
		<link href="<?php echo IMAGE_URL . $site_favicon; ?>?v=<?php echo $fav_v; ?>" rel="icon" type="image/x-icon">
		<!--[if lt IE 9]>
		<script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
		<script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
		<![endif]-->
		<link href="<?php echo CSS_URL; ?>style3.css?v=<?php echo CSS_VER; ?>" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>bootstrap.min.css?v=5.3.3" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-bs5.css?v=16" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-news-thumbs.css?v=3" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-slider.css?v=3" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-sidebar-tabs.css?v=2" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-homepage.css?v=25" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-homepage-ux.css?v=10" rel="stylesheet">
		<style id="halchal-update-banner-critical">
		/* Critical: prevent FOUC on अपडेट bar (full CSS also in footer) */
		.update-banner{display:flex;flex-wrap:nowrap;align-items:center;gap:.5rem .75rem;padding:.65rem 1.25rem;border-radius:999px;min-height:48px;background:var(--color-primary,#2c7ab9);color:#fff}
		.update-banner-label{font-weight:700;flex-shrink:0;color:#fff}
		.update-banner-dot{width:8px;height:8px;border-radius:50%;background:#fff;flex-shrink:0}
		.update-banner-slider{flex:1;min-width:0;overflow:hidden}
		.update-banner-slide{display:none!important}
		.update-banner-slide.active{display:block!important}
		.update-banner-slide a{color:#fff!important;text-decoration:none;font-weight:500}
		.update-banner-controls{display:flex;align-items:center;gap:.35rem;margin-left:auto}
		.update-banner-prev,.update-banner-close{width:32px;height:32px;border:0;border-radius:50%;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.28)}
		.update-banner-dots{display:none!important}
		.update-banner.update-banner-has-bg,.update-banner.update-banner-has-bg .update-banner-label,.update-banner.update-banner-has-bg .update-banner-slide a{color:#fff!important}
		@media (max-width:767px){.update-banner{border-radius:12px;flex-wrap:wrap}.update-banner-slider{width:100%;order:3;margin-top:.35rem}.update-banner-controls{order:2;margin-left:auto}}
		</style>
		<link href="<?php echo CSS_URL; ?>halchal-shorts.css?v=6" rel="stylesheet">
		<?php if (isset($obj) && ($obj->getSiteSetting('live_score_show', '0') === '1' || $obj->isWorldCupFrontendEnabled())): ?>
		<link href="<?php echo CSS_URL; ?>halchal-live-score.css?v=4" rel="stylesheet">
		<?php endif; ?>
		<?php if (isset($obj) && $obj->isWorldCupFrontendEnabled()): ?>
		<link href="<?php echo CSS_URL; ?>halchal-world-cup.css?v=11" rel="stylesheet">
		<?php endif; ?>
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
		<?php
		$theme = isset($obj) ? $obj->getSiteSettings() : array();
		$font_url = isset($theme['font_url']) ? trim($theme['font_url']) : '';
		if ($font_url !== '') {
			echo '<link href="' . htmlspecialchars($font_url, ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">' . "\n\t\t";
		} else {
			echo '<link href="https://fonts.googleapis.com/css?family=Ek+Mukta:200,300,400,500,600,700,800" rel="stylesheet">' . "\n\t\t";
		}
		$palette = isset($obj) ? $obj->resolveThemePalette($theme) : array(
			'primary' => '#0d6efd', 'primary_hover' => '#0b5ed7', 'primary_dark' => '#0a58ca',
			'primary_soft' => 'rgba(13,110,253,0.12)', 'secondary' => '#6c757d',
			'header_bg' => '#3d4c54', 'header_top_bg' => '#ebebeb', 'footer_bg' => '#192836',
			'footer_top_bg' => '#ffffff', 'link' => '#337ab7', 'link_hover' => '#23527c',
			'body' => '#333333', 'body_bg' => '#ffffff', 'on_primary' => '#ffffff', 'on_header' => '#ffffff',
		);
		$primary_color = $palette['primary'];
		$secondary_color = $palette['secondary'];
		$header_bg = $palette['header_bg'];
		$header_top_bg = $palette['header_top_bg'];
		$footer_bg = $palette['footer_bg'];
		$footer_top_bg = $palette['footer_top_bg'];
		$link_color = $palette['link'];
		$link_hover = $palette['link_hover'];
		$body_color = $palette['body'];
		$body_bg = $palette['body_bg'];
		$on_primary = $palette['on_primary'];
		$primary_hover = $palette['primary_hover'];
		$primary_dark = $palette['primary_dark'];
		$primary_soft = $palette['primary_soft'];
		$font_heading = isset($theme['font_heading']) ? $theme['font_heading'] : '"Ek Mukta", "Noto Sans Devanagari", sans-serif';
		$font_body = isset($theme['font_body']) ? $theme['font_body'] : '"Ek Mukta", "Noto Sans Devanagari", sans-serif';
		$font_size_base = isset($theme['font_size_base']) ? $theme['font_size_base'] : '15';
		$custom_css = isset($theme['custom_css']) ? $theme['custom_css'] : '';
		$font_size_base = preg_match('/^\d+$/', $font_size_base) ? $font_size_base . 'px' : $font_size_base;
		?>
		<style id="site-theme-vars">:root {
			--color-primary: <?php echo htmlspecialchars($primary_color, ENT_QUOTES, 'UTF-8'); ?>;
			--color-primary-hover: <?php echo htmlspecialchars($primary_hover, ENT_QUOTES, 'UTF-8'); ?>;
			--color-primary-dark: <?php echo htmlspecialchars($primary_dark, ENT_QUOTES, 'UTF-8'); ?>;
			--color-primary-soft: <?php echo htmlspecialchars($primary_soft, ENT_QUOTES, 'UTF-8'); ?>;
			--color-secondary: <?php echo htmlspecialchars($secondary_color, ENT_QUOTES, 'UTF-8'); ?>;
			--color-header-bg: <?php echo htmlspecialchars($header_bg, ENT_QUOTES, 'UTF-8'); ?>;
			--color-header-top-bg: <?php echo htmlspecialchars($header_top_bg, ENT_QUOTES, 'UTF-8'); ?>;
			--color-footer-bg: <?php echo htmlspecialchars($footer_bg, ENT_QUOTES, 'UTF-8'); ?>;
			--color-footer-top-bg: <?php echo htmlspecialchars($footer_top_bg, ENT_QUOTES, 'UTF-8'); ?>;
			--color-link: <?php echo htmlspecialchars($link_color, ENT_QUOTES, 'UTF-8'); ?>;
			--color-link-hover: <?php echo htmlspecialchars($link_hover, ENT_QUOTES, 'UTF-8'); ?>;
			--color-body: <?php echo htmlspecialchars($body_color, ENT_QUOTES, 'UTF-8'); ?>;
			--color-body-bg: <?php echo htmlspecialchars($body_bg, ENT_QUOTES, 'UTF-8'); ?>;
			--color-on-primary: <?php echo htmlspecialchars($on_primary, ENT_QUOTES, 'UTF-8'); ?>;
			--color-on-header: <?php echo htmlspecialchars($palette['on_header'], ENT_QUOTES, 'UTF-8'); ?>;
			--font-body: <?php echo str_replace(array('</style>', '<', '>'), array('', '', ''), $font_body); ?>;
			--font-heading: <?php echo str_replace(array('</style>', '<', '>'), array('', '', ''), $font_heading); ?>;
			--font-size-base: <?php echo htmlspecialchars($font_size_base, ENT_QUOTES, 'UTF-8'); ?>;
			--font-size-h1: calc(var(--font-size-base) * 2.6);
			--font-size-h2: calc(var(--font-size-base) * 2.133);
			--font-size-h3: calc(var(--font-size-base) * 1.733);
			--font-size-h4: calc(var(--font-size-base) * 1.267);
			--font-size-h5: var(--font-size-base);
			--font-size-h6: calc(var(--font-size-base) * 0.867);
			--font-size-nav: calc(var(--font-size-base) * 1.067);
			--line-height-base: 1.45;
			/* Typography scale (px from base — do not use rem; html is 10px) */
			--hp-text-xs: calc(var(--font-size-base) * 0.867);
			--hp-text-sm: calc(var(--font-size-base) * 0.933);
			--hp-text-md: calc(var(--font-size-base) * 1.067);
			--hp-text-lg: calc(var(--font-size-base) * 1.133);
			--hp-text-xl: calc(var(--font-size-base) * 1.333);
			--hp-text-section: var(--hp-text-xl);
			--hp-text-card: var(--hp-text-md);
			--hp-text-meta: var(--hp-text-xs);
			--hp-text-header-strip: var(--hp-text-md);
			--hp-text-flash-hero: 50px;
			--hp-heading-color: var(--color-primary);
			--hp-heading-bar-width: 4px;
			--hp-header-strip-min-h: 46px;
			--hp-header-strip-py: 11px;
			--hp-header-strip-gap-x: 14px;
			--halchal-ticker-duration: 24s;
			/* Feature modules: gold/silver, forex, rashifal, world cup, live score */
			--halchal-feature-accent: var(--color-primary);
			--halchal-feature-accent-hover: var(--color-link-hover);
			--halchal-feature-accent-soft: color-mix(in srgb, var(--color-primary) 10%, var(--color-body-bg) 90%);
			--halchal-feature-text: var(--color-body);
			--halchal-feature-muted: color-mix(in srgb, var(--color-body) 68%, var(--color-secondary) 32%);
			--halchal-feature-label: var(--halchal-feature-muted);
			--halchal-feature-border: color-mix(in srgb, var(--color-body) 14%, #e8e8e8 86%);
			--halchal-feature-radius: 12px;
			--halchal-feature-shadow: 0 2px 12px color-mix(in srgb, var(--color-body) 10%, transparent 90%);
			--halchal-feature-surface: var(--color-body-bg);
			--halchal-feature-surface-alt: color-mix(in srgb, var(--color-body) 4%, var(--color-body-bg) 96%);
			--halchal-feature-strip-bg: var(--color-header-bg);
			--halchal-feature-on-accent: var(--color-on-primary);
			--halchal-feature-link: var(--color-link);
			--halchal-feature-chart-primary: var(--color-link);
			--halchal-feature-chart-secondary: var(--color-primary);
			--halchal-feature-live: #dc3545;
			--halchal-feature-success: #198754;
			--halchal-feature-notice-bg: color-mix(in srgb, var(--color-primary) 8%, #fef9e7 92%);
			--halchal-feature-notice-border: color-mix(in srgb, var(--color-primary) 25%, #e8d9a0 75%);
			/* Feature typography — px/calc only (html root is 10px; avoid rem here) */
			--halchal-feature-fs-base: calc(var(--font-size-base) + 2px);
			--halchal-feature-fs-sm: var(--font-size-base);
			--halchal-feature-fs-md: calc(var(--font-size-base) + 2px);
			--halchal-feature-fs-lg: calc(var(--font-size-base) + 4px);
			--halchal-feature-fs-xl: calc(var(--font-size-base) + 9px);
			--halchal-feature-fs-2xl: calc(var(--font-size-base) + 13px);
			--halchal-feature-fs-page: clamp(calc(var(--font-size-base) + 11px), 4.5vw, calc(var(--font-size-base) + 17px));
			--halchal-feature-fs-section: clamp(calc(var(--font-size-base) + 7px), 3.6vw, calc(var(--font-size-base) + 11px));
			--halchal-feature-fs-price: clamp(calc(var(--font-size-base) + 4px), 3.8vw, calc(var(--font-size-base) + 7px));
			--halchal-feature-fs-meta: calc(var(--font-size-base) * 0.933);
			--halchal-feature-fs-chart-title: 13px;
			--halchal-feature-fs-chart-axis: 12px;
			--halchal-feature-line: 1.55;
			--halchal-feature-line-tight: 1.35;
			--halchal-feature-touch: 44px;
		}</style>
		<link href="<?php echo CSS_URL; ?>halchal-features.css?v=5" rel="stylesheet">
		<link href="<?php echo CSS_URL; ?>halchal-scrollbar.css?v=1" rel="stylesheet">
		<?php if ($custom_css !== ''): ?>
		<style id="site-custom-css"><?php echo str_replace(array('</style>', '<script'), array('', ''), $custom_css); ?></style>
		<?php endif; ?>
		<?php if (isset($obj) && $obj->getSiteSetting('preloader_enabled', '1') === '1'):
			$__pl_bg = Functions::normalizeHexColor($obj->getSiteSetting('preloader_bg', '#ffffff'), '#ffffff');
			$__pl_accent = Functions::normalizeHexColor($obj->getSiteSetting('primary_color', '#0d6efd'), '#0d6efd');
		?>
		<style id="page-preloader-css">
		#page-preloader {
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: <?php echo htmlspecialchars($__pl_bg, ENT_QUOTES, 'UTF-8'); ?>;
			z-index: 99999;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: opacity 0.4s ease, visibility 0.4s ease;
		}
		#page-preloader.preloader-done {
			opacity: 0;
			visibility: hidden;
			pointer-events: none;
			display: none !important;
		}
		.page-preloader-bars {
			display: flex;
			align-items: flex-end;
			justify-content: center;
			gap: 6px;
			height: 40px;
		}
		.page-preloader-bars span {
			display: block;
			width: 6px;
			background: <?php echo htmlspecialchars($__pl_accent, ENT_QUOTES, 'UTF-8'); ?>;
			border-radius: 2px;
			animation: page-preloader-bar 0.6s ease-in-out infinite both;
		}
		.page-preloader-bars span:nth-child(1) { height: 32px; animation-delay: 0s; }
		.page-preloader-bars span:nth-child(2) { height: 26px; animation-delay: 0.08s; }
		.page-preloader-bars span:nth-child(3) { height: 20px; animation-delay: 0.16s; }
		.page-preloader-bars span:nth-child(4) { height: 14px; animation-delay: 0.24s; }
		.page-preloader-bars span:nth-child(5) { height: 8px;  animation-delay: 0.32s; }
		@keyframes page-preloader-bar {
			0%, 100% { transform: scaleY(0.4); }
			50% { transform: scaleY(1); }
		}
		.page-preloader-media {
			display: flex;
			align-items: center;
			justify-content: center;
			max-width: min(220px, 50vw);
			max-height: min(220px, 40vh);
		}
		.page-preloader-media img {
			display: block;
			width: auto;
			height: auto;
			max-width: 100%;
			max-height: min(180px, 36vh);
			object-fit: contain;
		}
		.page-preloader--logo .page-preloader-media img {
			max-width: 200px;
			max-height: 80px;
			animation: page-preloader-pulse 1.2s ease-in-out infinite;
		}
		@keyframes page-preloader-pulse {
			0%, 100% { opacity: 1; transform: scale(1); }
			50% { opacity: 0.75; transform: scale(0.97); }
		}
		</style>
		<?php endif; ?>
		<?php if ($ga_id !== ''): ?>
		<!-- Google Analytics (gtag.js) -->
		<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga_id, ENT_QUOTES, 'UTF-8'); ?>"></script>
		<script>
		  window.dataLayer = window.dataLayer || [];
		  function gtag(){dataLayer.push(arguments);}
		  gtag('js', new Date());
		  gtag('config', '<?php echo htmlspecialchars($ga_id, ENT_QUOTES, 'UTF-8'); ?>');
		</script>
		<?php endif; ?>

	<?php if (isset($obj)) { $obj->renderAdSenseHeadScripts(); } ?>
		<?php if (isset($thePage) && $thePage === 'newsDetails'): ?>
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'reading-mode.css?v=4', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-related-news.css?v=3', ENT_QUOTES, 'UTF-8'); ?>">
		<?php endif; ?>
		<?php if (isset($thePage) && $thePage === 'contact'): ?>
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-contact.css?v=1', ENT_QUOTES, 'UTF-8'); ?>">
		<?php endif; ?>
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-engagement.css?v=2', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-feedback.css?v=1', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-news-summary.css?v=2', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-footer.css?v=21', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-error-pages.css?v=2', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-header-top.css?v=10', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-mobile-nav.css?v=9', ENT_QUOTES, 'UTF-8'); ?>">
		<link rel="stylesheet" href="<?php echo htmlspecialchars(CSS_URL . 'halchal-typography.css?v=16', ENT_QUOTES, 'UTF-8'); ?>">
		<?php
		if (isset($obj) && $obj->isPwaEnabled()):
		    $pwaHdr = $obj->getPwaSettings();
		    $pwaVer = $obj->getPwaAssetVersion();
		    $pwaTheme = isset($pwaHdr['pwa_theme_color']) ? $pwaHdr['pwa_theme_color'] : '#1e5552';
		    $pwaBase = function_exists('halchal_pwa_site_url') ? halchal_pwa_site_url() : rtrim(SITE_URL, '/');
		    $manifestHref = $pwaBase . '/manifest.json?v=' . rawurlencode($pwaVer);
		?>
		<link rel="manifest" href="<?php echo htmlspecialchars($manifestHref, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="theme-color" content="<?php echo htmlspecialchars($pwaTheme, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="mobile-web-app-capable" content="yes">
		<meta name="apple-mobile-web-app-capable" content="yes">
		<meta name="apple-mobile-web-app-status-bar-style" content="default">
		<meta name="apple-mobile-web-app-title" content="<?php echo htmlspecialchars(
		    trim($pwaHdr['pwa_short_name']) !== '' ? $pwaHdr['pwa_short_name'] : $obj->getSiteSetting('site_title', 'App'),
		    ENT_QUOTES,
		    'UTF-8'
		); ?>">
		<?php
		    if (!empty($pwaHdr['pwa_apple_touch'])) {
		        $appleIcon = IMAGE_URL . 'pwa/' . $pwaHdr['pwa_apple_touch'] . '?v=' . rawurlencode($pwaVer);
		        echo '<link rel="apple-touch-icon" href="' . htmlspecialchars($appleIcon, ENT_QUOTES, 'UTF-8') . '">' . "\n";
		    } else {
		        $siteLogo = $obj->getSiteSetting('site_logo', 'logo.png');
		        $logoPath = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $siteLogo : '';
		        if ($siteLogo !== '' && $logoPath !== '' && is_file($logoPath) && !preg_match('/\.svg$/i', $siteLogo)) {
		            echo '<link rel="apple-touch-icon" href="' . htmlspecialchars(IMAGE_URL . $siteLogo . '?v=' . rawurlencode($pwaVer), ENT_QUOTES, 'UTF-8') . '">' . "\n";
		        }
		    }
		endif;
		?>
		 
	</head>
	


	
	