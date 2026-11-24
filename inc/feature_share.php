<?php
/**
 * Shared social share helpers for Halchal feature pages.
 */

if (!function_exists('feature_share_site_label')) {
    function feature_share_site_label(array $settings = array()) {
        if (!empty($settings['site_title'])) {
            return trim((string) $settings['site_title']);
        }
        return defined('SITE_NAME') ? SITE_NAME : 'Halchal';
    }
}

if (!function_exists('feature_get_social_share_data')) {
    function feature_get_social_share_data($url, $title, $message, $tweet = '') {
        if ($tweet === '') {
            $tweet = $title;
        }
        $urlEnc = rawurlencode($url);
        $tweetEnc = rawurlencode($tweet);
        $msgEnc = rawurlencode($message);
        return array(
            'url' => $url,
            'title' => $title,
            'message' => $message,
            'tweet' => $tweet,
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $urlEnc . '&quote=' . rawurlencode(mb_substr($message, 0, 500)),
            'twitter' => 'https://twitter.com/intent/tweet?url=' . $urlEnc . '&text=' . $tweetEnc,
            'whatsapp' => 'https://wa.me/?text=' . $msgEnc,
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $urlEnc,
        );
    }
}

if (!function_exists('feature_build_og_meta')) {
    function feature_build_og_meta($title, $description, $url) {
        return array(
            'title' => $title,
            'description' => $description,
            'url' => $url,
        );
    }
}

if (!function_exists('feature_render_share_bar')) {
    function feature_render_share_bar(array $share, array $options = array()) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        $id = isset($options['id']) ? $options['id'] : 'halchal-feature-share';
        $aria = isset($options['aria_label']) ? $options['aria_label'] : 'शेयर गर्नुहोस्';
        $subtitle = isset($options['subtitle']) ? $options['subtitle'] : 'यो जानकारी अरूसँग पठाउनुहोस्';
        $dataAttr = isset($options['data_attr']) ? preg_replace('/[^a-z0-9_-]/i', '', $options['data_attr']) : 'feature-share';
        if ($dataAttr === '') {
            $dataAttr = 'feature-share';
        }
        ?>
    <section class="halchal-feature-share" id="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($aria, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="halchal-feature-share__top">
            <div class="halchal-feature-share__head">
                <span class="halchal-feature-share__label">शेयर गर्नुहोस्</span>
                <span class="halchal-feature-share__sub"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="halchal-feature-share__btns">
                <a class="halchal-feature-share__btn halchal-feature-share__btn--fb" data-<?php echo $dataAttr; ?>="facebook" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="फेसबुकमा शेयर">
                    <i class="fa fa-facebook" aria-hidden="true"></i><span>फेसबुक</span>
                </a>
                <a class="halchal-feature-share__btn halchal-feature-share__btn--x" data-<?php echo $dataAttr; ?>="twitter" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X मा शेयर">
                    <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
                </a>
                <a class="halchal-feature-share__btn halchal-feature-share__btn--wa" data-<?php echo $dataAttr; ?>="whatsapp" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="वाट्सएपमा शेयर">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i><span>वाट्सएप</span>
                </a>
                <button type="button" class="halchal-feature-share__btn halchal-feature-share__btn--copy" data-<?php echo $dataAttr; ?>="copy" data-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="विवरण कपि">
                    <i class="fa fa-copy" aria-hidden="true"></i><span class="halchal-feature-share__copy-text">विवरण कपि</span>
                </button>
            </div>
        </div>
    </section>
    <script>
    (function () {
        var root = document.getElementById(<?php echo json_encode($id); ?>);
        if (!root) return;
        var copyBtn = root.querySelector('[data-<?php echo $dataAttr; ?>="copy"]');
        if (!copyBtn) return;
        var label = copyBtn.querySelector('.halchal-feature-share__copy-text');
        copyBtn.addEventListener('click', function () {
            var text = copyBtn.getAttribute('data-copy-message') || copyBtn.getAttribute('data-copy-url') || '';
            if (!text) return;
            var done = function () {
                if (label) {
                    label.textContent = 'कपि भयो!';
                    copyBtn.classList.add('is-copied');
                    setTimeout(function () {
                        label.textContent = 'विवरण कपि';
                        copyBtn.classList.remove('is-copied');
                    }, 2000);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    window.prompt('कपि गर्नुहोस्:', text);
                });
            } else {
                window.prompt('कपि गर्नुहोस्:', text);
            }
        });
    })();
    </script>
        <?php
    }
}
