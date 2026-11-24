<?php
/**
 * Normalize Contact / footer page data (p01pages id=2 via $getPage).
 */

function halchal_contact_parse_emails($raw) {
    if ($raw === '' || $raw === null) {
        return array();
    }
    $list = preg_split('/[\s,;]+/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);
    $out = array();
    foreach ($list as $e) {
        $e = trim($e);
        if ($e !== '' && strpos($e, '@') !== false) {
            $out[] = $e;
        }
    }
    return $out;
}

function halchal_contact_parse_phones($raw) {
    if ($raw === '' || $raw === null) {
        return array();
    }
    $list = preg_split('/[\s,;]+/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);
    $out = array();
    foreach ($list as $ph) {
        $ph = trim($ph);
        if ($ph !== '') {
            $out[] = $ph;
        }
    }
    return $out;
}

/** Contact form URL for advertisement inquiries (replaces ad-page.php). */
function halchal_advertise_contact_url() {
    return rtrim(defined('SITE_URL') ? SITE_URL : '/', '/') . '/contact-us.php?for=advertise';
}

/** Site setting or legacy ad-page.php → contact form for ads. */
function halchal_resolve_advertise_url($url) {
    $url = trim((string) $url);
    if ($url === '' || stripos($url, 'ad-page') !== false) {
        return halchal_advertise_contact_url();
    }
    return $url;
}

function halchal_contact_build_data($pageRow, $obj = null) {
    $page = is_array($pageRow) ? $pageRow : array();

    $emails = halchal_contact_parse_emails(isset($page['p01email']) ? $page['p01email'] : '');
    $adEmails = halchal_contact_parse_emails(isset($page['footer_ad_email']) ? $page['footer_ad_email'] : '');
    if (empty($adEmails) && !empty($emails)) {
        $adEmails = $emails;
    }

    $org = !empty($page['footer_org_name'])
        ? $page['footer_org_name']
        : ($obj ? $obj->getSiteSetting('site_title', 'हालचाल मिडिया') : 'हालचाल मिडिया');

    $logoUrl = '';
    $logoFile = !empty($page['p01image']) ? trim((string) $page['p01image']) : '';
    if ($logoFile !== '' && defined('UPLOADS')) {
        $rel = 'uploads/pages/' . $logoFile;
        $path = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($path)) {
            $logoUrl = UPLOADS . 'pages/' . rawurlencode($logoFile) . '?v=' . filemtime($path);
        }
    }

    $social = array(
        'fb' => ($obj && class_exists('Functions')) ? Functions::socialProfileUrl(isset($page['p01fb']) ? $page['p01fb'] : '', 'https://www.facebook.com') : '',
        'tw' => ($obj && class_exists('Functions')) ? Functions::socialProfileUrl(isset($page['p01twitter']) ? $page['p01twitter'] : '', 'https://www.twitter.com') : '',
        'yt' => ($obj && class_exists('Functions')) ? Functions::socialProfileUrl(isset($page['p01yt']) ? $page['p01yt'] : '', 'https://www.youtube.com/') : '',
        'tt' => ($obj && class_exists('Functions')) ? Functions::socialProfileUrl(isset($page['p01tiktok']) ? $page['p01tiktok'] : '', 'https://www.tiktok.com/@') : '',
    );

    return array(
        'page' => $page,
        'org' => $org,
        'logo_url' => $logoUrl,
        'chairperson' => isset($page['footer_chairperson']) ? $page['footer_chairperson'] : '',
        'editor' => isset($page['footer_editor']) ? $page['footer_editor'] : '',
        'owner' => isset($page['owner']) ? $page['owner'] : '',
        'register_number' => isset($page['register_number']) ? $page['register_number'] : '',
        'company_reg' => isset($page['footer_company_reg']) ? $page['footer_company_reg'] : '',
        'address' => isset($page['p01address']) ? $page['p01address'] : '',
        'phones' => halchal_contact_parse_phones(isset($page['p01contact']) ? $page['p01contact'] : ''),
        'emails' => $emails,
        'ad_emails' => $adEmails,
        'ad_phones' => halchal_contact_parse_phones(isset($page['footer_ad_contact']) ? $page['footer_ad_contact'] : ''),
        'social' => $social,
        'primary_email' => !empty($emails) ? $emails[0] : '',
    );
}
