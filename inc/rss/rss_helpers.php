<?php
/**
 * RSS hub helpers — aggregated external feeds + site feed subscribe.
 */

if (!function_exists('rss_page_url')) {
    function rss_page_url($feedId = 0) {
        $base = rtrim(SITE_URL, '/') . '/rss.php';
        if ($feedId > 0) {
            return $base . '?source=' . (int) $feedId;
        }
        return $base;
    }
}

if (!function_exists('rss_site_feed_url')) {
    function rss_site_feed_url() {
        return rtrim(SITE_URL, '/') . '/rss.xml';
    }
}

if (!function_exists('rss_normalize_item')) {
    function rss_normalize_item(array $row) {
        $title = Functions::fixNepaliMojibake(stripslashes(isset($row['title']) ? $row['title'] : ''));
        $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $desc = isset($row['description']) ? (string) $row['description'] : '';
        $desc = Functions::fixNepaliMojibake(stripslashes($desc));
        return array(
            'id' => isset($row['id']) ? (int) $row['id'] : 0,
            'feed_id' => isset($row['feed_id']) ? (int) $row['feed_id'] : 0,
            'title' => trim($title),
            'link' => !empty($row['link']) ? trim($row['link']) : '#',
            'description' => $desc,
            'excerpt' => rss_excerpt($desc, 180),
            'image' => rss_extract_image($desc),
            'pub_date' => !empty($row['pub_date']) ? $row['pub_date'] : '',
            'date_label' => rss_format_date(isset($row['pub_date']) ? $row['pub_date'] : ''),
            'feed_title' => isset($row['feed_title']) ? trim($row['feed_title']) : '',
        );
    }
}

if (!function_exists('rss_excerpt')) {
    function rss_excerpt($html, $max = 180) {
        $text = strip_tags((string) $html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', trim($text));
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) > $max) {
            return mb_substr($text, 0, max(20, $max - 1)) . '…';
        }
        return $text;
    }
}

if (!function_exists('rss_extract_image')) {
    function rss_extract_image($html) {
        if (!is_string($html) || $html === '') {
            return '';
        }
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/iu', $html, $m)) {
            return trim($m[1]);
        }
        return '';
    }
}

if (!function_exists('rss_format_date')) {
    function rss_format_date($date) {
        $date = trim((string) $date);
        if ($date === '') {
            return '';
        }
        try {
            $dt = new DateTime($date, new DateTimeZone('Asia/Kathmandu'));
            return $dt->format('j M Y, g:i A');
        } catch (Exception $e) {
            return $date;
        }
    }
}

if (!function_exists('rss_render_items')) {
    function rss_render_items(array $items) {
        foreach ($items as $row) {
            $item = rss_normalize_item($row);
            rss_render_item_card($item);
        }
    }
}

if (!function_exists('rss_render_item_card')) {
    function rss_render_item_card(array $item) {
        $searchHay = mb_strtolower($item['title'] . ' ' . $item['excerpt'] . ' ' . $item['feed_title']);
        ?>
        <li class="halchal-rss-card<?php echo $item['image'] === '' ? ' halchal-rss-card--no-thumb' : ''; ?>" data-rss-search="<?php echo htmlspecialchars($searchHay, ENT_QUOTES, 'UTF-8'); ?>">
            <article class="halchal-rss-card__inner">
                <?php if ($item['image'] !== ''): ?>
                <a class="halchal-rss-card__thumb" href="<?php echo htmlspecialchars($item['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                    <img src="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" decoding="async">
                </a>
                <?php endif; ?>
                <div class="halchal-rss-card__body">
                    <?php if ($item['feed_title'] !== ''): ?>
                    <span class="halchal-rss-card__source"><?php echo htmlspecialchars($item['feed_title'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <h3 class="halchal-rss-card__title">
                        <a href="<?php echo htmlspecialchars($item['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></a>
                    </h3>
                    <?php if ($item['date_label'] !== ''): ?>
                    <p class="halchal-rss-card__date"><i class="fa fa-clock-o" aria-hidden="true"></i> <?php echo htmlspecialchars($item['date_label'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <?php if ($item['excerpt'] !== ''): ?>
                    <p class="halchal-rss-card__excerpt"><?php echo htmlspecialchars($item['excerpt'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <a class="halchal-rss-card__link" href="<?php echo htmlspecialchars($item['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">पूरा पढ्नुहोस् →</a>
                </div>
            </article>
        </li>
        <?php
    }
}

if (!function_exists('rss_build_share_title')) {
    function rss_build_share_title(array $stats, $siteTitle) {
        return 'RSS समाचार फिड — ' . $siteTitle;
    }
}

if (!function_exists('rss_build_share_message')) {
    function rss_build_share_message(array $stats, $pageUrl, $siteTitle, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $lines = array();
        $lines[] = '📰 ' . $siteTitle . ' — RSS समाचार';
        $lines[] = '';
        $lines[] = 'कुल ' . (int) $stats['total_items'] . ' लेख · ' . (int) $stats['feed_count'] . ' स्रोत';
        $lines[] = '';
        $lines[] = 'हेर्नुहोस्: ' . rss_page_url();
        $lines[] = 'साइट RSS: ' . rss_site_feed_url();
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('rss_get_social_share_data')) {
    function rss_get_social_share_data(array $stats, $pageUrl, $siteTitle, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $title = rss_build_share_title($stats, $siteTitle);
        $message = rss_build_share_message($stats, $pageUrl, $siteTitle, $settings);
        return feature_get_social_share_data(rss_page_url(), $title, $message, $title);
    }
}

if (!function_exists('rss_build_og_meta')) {
    function rss_build_og_meta(array $stats, $pageUrl, $siteTitle) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $title = rss_build_share_title($stats, $siteTitle);
        $desc = (int) $stats['total_items'] . ' समाचार लेख · ' . (int) $stats['feed_count'] . ' स्रोतबाट — RSS reader मा सदस्यता लिनुहोस् वा यहाँ पढ्नुहोस्।';
        return feature_build_og_meta($title, $desc, rss_page_url());
    }
}

if (!function_exists('rss_render_share_bar')) {
    function rss_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-rss-share',
            'aria_label' => 'RSS शेयर गर्नुहोस्',
            'subtitle' => 'यो RSS पृष्ठ अरूसँग पठाउनुहोस्',
            'data_attr' => 'rss-share',
        ));
    }
}
