<?php
/**
 * Domain license activation (opaque single-use key).
 * GET = confirm page only. POST = actually approve (blocks email-scanner auto-click).
 */
require_once __DIR__ . '/system/config.php';

$key = '';
if (isset($_POST['k'])) {
    $key = (string) $_POST['k'];
} elseif (isset($_GET['k'])) {
    $key = (string) $_GET['k'];
}

$result = null;
$peek = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_approve']) && $key !== '') {
    $result = halchal_license_approve_token($key);
} elseif ($key !== '') {
    $peek = halchal_license_peek_token($key);
} else {
    $peek = array('ok' => false, 'message' => 'Missing activation key.');
}

$ok = $result !== null && !empty($result['ok']);
$err = '';
if ($result !== null && empty($result['ok'])) {
    $err = isset($result['message']) ? $result['message'] : 'Approval failed.';
} elseif ($peek !== null && empty($peek['ok'])) {
    $err = isset($peek['message']) ? $peek['message'] : 'Invalid link.';
}
$canConfirm = $peek !== null && !empty($peek['ok']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>License activation</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f6f8; margin: 0; padding: 40px 16px; color: #222; }
        .box { max-width: 520px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .ok { color: #0a7a32; }
        .err { color: #b00020; }
        .btn { display: inline-block; border: 0; background: #0d6efd; color: #fff; padding: 12px 18px; border-radius: 6px; font-size: 1rem; cursor: pointer; }
        .btn:hover { background: #0b5ed7; }
        a { color: #0d6efd; }
        code { word-break: break-all; font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="box">
    <h1 style="font-size:1.25rem;margin:0 0 12px">Domain license</h1>

    <?php if ($ok): ?>
        <p class="ok"><?php echo htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p>The site is now unlocked for this domain.</p>
        <p><a href="<?php echo htmlspecialchars(defined('SITE_URL') ? SITE_URL : '/', ENT_QUOTES, 'UTF-8'); ?>">Open site</a></p>
    <?php elseif ($canConfirm): ?>
        <p>Confirm activation for:</p>
        <p><strong><?php echo htmlspecialchars($peek['domain'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <p style="color:#666;font-size:0.9rem">Link expires: <?php echo htmlspecialchars(date('Y-m-d H:i:s', (int) $peek['expires']), ENT_QUOTES, 'UTF-8'); ?></p>
        <form method="post" action="">
            <input type="hidden" name="k" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" name="confirm_approve" value="1" class="btn">Confirm &amp; activate license</button>
        </form>
        <p style="margin-top:16px;font-size:0.85rem;color:#666">This step is required so automated email scanners cannot activate the license.</p>
    <?php else: ?>
        <p class="err"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
</div>
</body>
</html>
