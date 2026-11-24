<?php
define('HALCHAL_SKIP_MAINTENANCE', true);
require_once __DIR__ . '/system/application_top.php';
require_once __DIR__ . '/system/halchal_security.php';

http_response_code(400);
$err = Halchal_Security::getErrorPageContent($obj, 400);
$error_title = $err['title'];
$error_message = $err['message'];
$error_image = isset($err['image']) ? $err['image'] : '';
$error_code = 400;
$thePage = 'error';
include __DIR__ . '/inc/error-page-shell.php';
