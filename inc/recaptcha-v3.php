<?php
/**
 * reCAPTCHA v3 — load script + config for frontend forms.
 * Include once before </body> when $obj is available.
 */
if (!isset($obj)) {
    return;
}
require_once dirname(__DIR__) . '/system/halchal_security.php';
if (!Halchal_Security::isRecaptchaEnabled($obj)) {
    return;
}
$rcSiteKey = Halchal_Security::recaptchaSiteKey($obj);
if ($rcSiteKey === '') {
    return;
}
$rcOnContact = Halchal_Security::isRecaptchaEnabledFor($obj, 'contact');
$rcOnFeedback = Halchal_Security::isRecaptchaEnabledFor($obj, 'feedback');
$rcOnAdminLogin = Halchal_Security::isRecaptchaEnabledFor($obj, 'admin_login');
?>
<script src="https://www.google.com/recaptcha/api.js?render=<?php echo htmlspecialchars($rcSiteKey, ENT_QUOTES, 'UTF-8'); ?>" async defer></script>
<script>
window.halchalRecaptcha = {
    siteKey: <?php echo json_encode($rcSiteKey, JSON_UNESCAPED_UNICODE); ?>,
    onContact: <?php echo $rcOnContact ? 'true' : 'false'; ?>,
    onFeedback: <?php echo $rcOnFeedback ? 'true' : 'false'; ?>,
    onAdminLogin: <?php echo $rcOnAdminLogin ? 'true' : 'false'; ?>
};
</script>
<script src="<?php echo htmlspecialchars(JS_URL . 'halchal-recaptcha-v3.js?v=1', ENT_QUOTES, 'UTF-8'); ?>"></script>
