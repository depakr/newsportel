<?php
/**
 * PWA manifest and service worker helpers (admin settings → JSON / JS).
 */

function halchal_pwa_defaults() {
    return array(
        'pwa_enabled' => '1',
        'pwa_name' => '',
        'pwa_short_name' => '',
        'pwa_description' => '',
        'pwa_start_url' => './',
        'pwa_scope' => './',
        'pwa_display' => 'standalone',
        'pwa_orientation' => 'portrait-primary',
        'pwa_theme_color' => '#1e5552',
        'pwa_background_color' => '#1a3030',
        'pwa_lang' => 'ne',
        'pwa_dir' => 'ltr',
        'pwa_categories' => 'news',
        'pwa_manifest_id' => '',
        'pwa_icon_mode' => 'logo',
        'pwa_icon_192' => '',
        'pwa_icon_512' => '',
        'pwa_apple_touch' => '',
        'pwa_offline_enabled' => '1',
        'pwa_cache_version' => '1',
        'pwa_cache_extra' => '',
        'pwa_install_prompt' => '1',
        'pwa_install_title' => 'Install app',
        'pwa_install_message' => 'Add to your home screen for quick access.',
        'pwa_install_delay' => '8',
        'pwa_install_repeat_delay' => '90',
        'pwa_install_repeat_max' => '0',
        'pwa_id' => '',
    );
}

function halchal_pwa_merge_settings($stored) {
    $out = halchal_pwa_defaults();
    if (is_array($stored)) {
        foreach ($out as $k => $v) {
            if (isset($stored[$k]) && $stored[$k] !== '') {
                $out[$k] = $stored[$k];
            }
        }
        foreach ($stored as $k => $v) {
            if (strpos($k, 'pwa_') === 0 && !isset($out[$k])) {
                $out[$k] = $v;
            }
        }
    }
    return $out;
}

function halchal_pwa_site_url() {
    return rtrim((string) (defined('SITE_URL') ? SITE_URL : ''), '/');
}

function halchal_pwa_manifest_url($path) {
    $rel = ltrim((string) $path, '/');
    return halchal_pwa_site_url() . '/' . $rel;
}

function halchal_pwa_abs_url($path) {
    $base = halchal_pwa_site_url();
    if ($path === '' || $path === null || $path === './' || $path === '.') {
        return $base . '/';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return $base . '/' . ltrim($path, './');
}

/** Cache-bust token when logo / PWA icons / settings change (forces new install icon). */
function halchal_pwa_asset_version($pwa, $site = array()) {
    $parts = array();
    if (!empty($pwa['pwa_cache_version'])) {
        $parts[] = preg_replace('/[^a-zA-Z0-9._-]/', '', $pwa['pwa_cache_version']);
    }
    $imgDir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR : '';
    $pwaDir = $imgDir . 'pwa' . DIRECTORY_SEPARATOR;
    if ($imgDir !== '') {
        $logo = isset($site['site_logo']) ? $site['site_logo'] : 'logo.png';
        $logoPath = $imgDir . $logo;
        if ($logo !== '' && is_file($logoPath)) {
            $parts[] = filemtime($logoPath);
        }
        $fav = isset($site['site_favicon']) ? $site['site_favicon'] : '';
        $favPath = $imgDir . $fav;
        if ($fav !== '' && is_file($favPath)) {
            $parts[] = filemtime($favPath);
        }
    }
    foreach (array('pwa_icon_192', 'pwa_icon_512', 'pwa_apple_touch') as $key) {
        if (!empty($pwa[$key]) && $pwaDir !== '' && is_file($pwaDir . $pwa[$key])) {
            $parts[] = filemtime($pwaDir . $pwa[$key]);
        }
    }
    if (empty($parts)) {
        return (string) time();
    }
    return implode('.', $parts);
}

function halchal_pwa_url_with_version($url, $version) {
    if ($url === '' || $version === '') {
        return $url;
    }
    $sep = (strpos($url, '?') !== false) ? '&' : '?';
    return $url . $sep . 'v=' . rawurlencode((string) $version);
}

function halchal_pwa_bump_cache_version($obj) {
    if (!is_object($obj) || !method_exists($obj, 'getSiteSetting')) {
        return;
    }
    $cur = (int) $obj->getSiteSetting('pwa_cache_version', '1');
    $obj->saveSiteSettings(array('pwa_cache_version' => (string) ($cur + 1)));
}

function halchal_pwa_icon_entries($pwa, $site) {
    $icons = array();
    $ver = halchal_pwa_asset_version($pwa, $site);
    $baseImg = halchal_pwa_site_url() . '/assets/images/';
    $pwaDir = halchal_pwa_site_url() . '/assets/images/pwa/';

    $add = function ($src, $sizes, $type, $purpose) use (&$icons, $ver) {
        if ($src === '') {
            return;
        }
        $entry = array(
            'src' => halchal_pwa_url_with_version($src, $ver),
            'sizes' => $sizes,
            'type' => $type,
        );
        if ($purpose !== '') {
            $entry['purpose'] = $purpose;
        }
        $icons[] = $entry;
    };

    if (!empty($pwa['pwa_icon_192'])) {
        $add($pwaDir . $pwa['pwa_icon_192'], '192x192', halchal_pwa_mime_for_file($pwa['pwa_icon_192']), 'any');
    }
    if (!empty($pwa['pwa_icon_512'])) {
        $add($pwaDir . $pwa['pwa_icon_512'], '512x512', halchal_pwa_mime_for_file($pwa['pwa_icon_512']), 'any');
        $add($pwaDir . $pwa['pwa_icon_512'], '512x512', halchal_pwa_mime_for_file($pwa['pwa_icon_512']), 'maskable');
    }

    if (count($icons) === 0) {
        $logo = isset($site['site_logo']) ? $site['site_logo'] : 'logo.png';
        $fav = isset($site['site_favicon']) ? $site['site_favicon'] : '';
        $mode = isset($pwa['pwa_icon_mode']) ? $pwa['pwa_icon_mode'] : 'logo';
        $file = ($mode === 'favicon' && $fav !== '') ? $fav : $logo;
        if ($file !== '') {
            $src = $baseImg . $file;
            $mime = halchal_pwa_mime_for_file($file);
            if (preg_match('/\.svg$/i', $file)) {
                $add($src, 'any', $mime, 'any');
            } else {
                $add($src, '192x192', $mime, 'any');
                $add($src, '512x512', $mime, 'any');
                if (!preg_match('/\.(svg|gif|ico)$/i', $file)) {
                    $add($src, '512x512', $mime, 'maskable');
                }
            }
        }
    }

    return $icons;
}

function halchal_pwa_mime_for_file($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = array(
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
    );
    return isset($map[$ext]) ? $map[$ext] : 'image/png';
}

function halchal_pwa_build_manifest($pwa, $site = array()) {
    $siteTitle = isset($site['site_title']) ? trim($site['site_title']) : 'Halchal News';
    $name = trim($pwa['pwa_name']) !== '' ? trim($pwa['pwa_name']) : $siteTitle;
    $short = trim($pwa['pwa_short_name']) !== '' ? trim($pwa['pwa_short_name']) : $name;
    if (function_exists('mb_substr') && mb_strlen($short) > 12) {
        $short = mb_substr($short, 0, 12);
    } elseif (strlen($short) > 12) {
        $short = substr($short, 0, 12);
    }

    $desc = trim($pwa['pwa_description']);
    if ($desc === '' && isset($site['meta_description'])) {
        $desc = trim($site['meta_description']);
    }
    if ($desc === '') {
        $desc = $name . ' — install for quick access';
    }

    $startRel = $pwa['pwa_start_url'] !== '' ? $pwa['pwa_start_url'] : './';
    $scopeRel = $pwa['pwa_scope'] !== '' ? $pwa['pwa_scope'] : './';

    $manifest = array(
        'name' => $name,
        'short_name' => $short,
        'description' => $desc,
        'start_url' => halchal_pwa_abs_url($startRel),
        'scope' => halchal_pwa_abs_url($scopeRel),
        'display' => halchal_pwa_valid_display($pwa['pwa_display']),
        'background_color' => halchal_pwa_valid_color($pwa['pwa_background_color'], '#1a3030'),
        'theme_color' => halchal_pwa_valid_color($pwa['pwa_theme_color'], '#1e5552'),
        'orientation' => halchal_pwa_valid_orientation($pwa['pwa_orientation']),
        'icons' => halchal_pwa_icon_entries($pwa, $site),
    );

    $lang = trim($pwa['pwa_lang']);
    if ($lang !== '') {
        $manifest['lang'] = $lang;
    }
    $dir = trim($pwa['pwa_dir']);
    if (in_array($dir, array('ltr', 'rtl', 'auto'), true)) {
        $manifest['dir'] = $dir;
    }
    $cats = trim($pwa['pwa_categories']);
    if ($cats !== '') {
        $manifest['categories'] = array_values(array_filter(array_map('trim', preg_split('/\s*,\s*/', $cats))));
    }
    $id = trim($pwa['pwa_id']);
    if ($id === '' && trim($pwa['pwa_manifest_id']) !== '') {
        $id = trim($pwa['pwa_manifest_id']);
    }
    if ($id === '') {
        $id = halchal_pwa_site_url() . '/?pwa=1';
    } elseif (!preg_match('#^https?://#i', $id)) {
        $id = halchal_pwa_abs_url($id);
    }
    $manifest['id'] = $id;

    $icons = isset($manifest['icons']) ? $manifest['icons'] : array();
    if (count($icons) === 0) {
        unset($manifest['icons']);
    }

    return $manifest;
}

function halchal_pwa_valid_display($v) {
    $allowed = array('standalone', 'fullscreen', 'minimal-ui', 'browser');
    return in_array($v, $allowed, true) ? $v : 'standalone';
}

function halchal_pwa_valid_orientation($v) {
    $allowed = array(
        'any', 'natural', 'landscape', 'landscape-primary', 'landscape-secondary',
        'portrait', 'portrait-primary', 'portrait-secondary',
    );
    return in_array($v, $allowed, true) ? $v : 'portrait-primary';
}

function halchal_pwa_valid_color($v, $fallback) {
    $v = trim($v);
    if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v)) {
        return $v;
    }
    return $fallback;
}

function halchal_pwa_cache_assets($pwa) {
    $assets = array('./');
    $css = 'assets/css/style3.css';
    $js = 'assets/js/halchal-engagement.js';
    if (defined('CSS_URL')) {
        $path = parse_url(CSS_URL . 'style3.css', PHP_URL_PATH);
        if ($path) {
            $css = ltrim($path, '/');
        }
    }
    if (defined('JS_URL')) {
        $path = parse_url(JS_URL . 'halchal-engagement.js', PHP_URL_PATH);
        if ($path) {
            $js = ltrim($path, '/');
        }
    }
    $assets[] = './' . $css;
    $assets[] = './' . $js;

    $extra = isset($pwa['pwa_cache_extra']) ? $pwa['pwa_cache_extra'] : '';
    if ($extra !== '') {
        $lines = preg_split('/\r\n|\r|\n/', $extra);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '//') === 0) {
                continue;
            }
            if (strpos($line, 'http://') === 0 || strpos($line, 'https://') === 0) {
                continue;
            }
            if ($line[0] !== '/') {
                $line = './' . ltrim($line, './');
            }
            $assets[] = $line;
        }
    }
    return array_values(array_unique($assets));
}

function halchal_pwa_build_sw_js($pwa) {
    $enabled = isset($pwa['pwa_offline_enabled']) && $pwa['pwa_offline_enabled'] === '1';
    $ver = preg_replace('/[^a-zA-Z0-9._-]/', '', isset($pwa['pwa_cache_version']) ? $pwa['pwa_cache_version'] : '1');
    if ($ver === '') {
        $ver = '1';
    }
    $cacheName = 'halchal-pwa-v' . $ver;
    $assets = $enabled ? halchal_pwa_cache_assets($pwa) : array();
    $assetsJson = json_encode($assets, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
    $offlineJs = $enabled ? 'true' : 'false';

    return <<<JS
/* Halchal PWA service worker — generated from admin settings */
var CACHE = '{$cacheName}';
var OFFLINE = {$offlineJs};
var ASSETS = {$assetsJson};

self.addEventListener('install', function (e) {
  if (!OFFLINE) {
    self.skipWaiting();
    return;
  }
  e.waitUntil(
    caches.open(CACHE).then(function (cache) {
      return cache.addAll(ASSETS).catch(function () {});
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', function (e) {
  e.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); })
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', function (e) {
  if (!OFFLINE || e.request.method !== 'GET') return;
  var isDoc = e.request.destination === 'document';
  var isStyle = e.request.destination === 'style';
  var isScript = e.request.destination === 'script';
  var accept = (e.request.headers && e.request.headers.get) ? e.request.headers.get('accept') : '';
  var isHtml = !!accept && accept.indexOf('text/html') !== -1;
  if (isDoc || isStyle || isScript || isHtml) {
    e.respondWith(
      fetch(e.request).catch(function () {
        return caches.match(e.request);
      })
    );
    return;
  }
  var url = e.request.url;
  if (url.indexOf(self.location.origin) !== 0) return;
  e.respondWith(
    caches.match(e.request).then(function (cached) {
      return cached || fetch(e.request).catch(function () { return cached; });
    })
  );
});
JS;
    // Fix placeholder - I used {$enabledJson} wrong in heredoc
}
