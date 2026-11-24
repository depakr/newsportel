<?php
/**
 * Developer-only revoke page. Key is never shown here — use your private saved copy.
 */
require_once __DIR__ . '/system/config.php';

$result = null;
// POST only — do not put the key in the URL (browser history / access logs)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = isset($_POST['key']) ? (string) $_POST['key'] : '';
    $result = halchal_license_revoke($key, 'revoke_form');
}

$info = function_exists('halchal_license_status_info') ? halchal_license_status_info() : array();
$status = isset($info['status']) ? $info['status'] : 'unknown';
$domain = isset($info['domain']) && $info['domain'] !== '' ? $info['domain'] : (isset($info['current_host']) ? $info['current_host'] : '');
$ok = $result !== null && !empty($result['ok']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>License control</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f6f8; margin: 0; padding: 40px 16px; color: #222; }
        .box { max-width: 520px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .ok { color: #0a7a32; }
        .err { color: #b00020; }
        label { display: block; margin: 0 0 6px; font-weight: 600; }
        input[type=password] { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 1rem; }
        .btn { margin-top: 14px; border: 0; background: #b71c1c; color: #fff; padding: 12px 18px; border-radius: 6px; font-size: 1rem; cursor: pointer; }
        .btn:hover { background: #8e0000; }
        .meta { color: #555; font-size: 0.9rem; margin: 0 0 16px; }
    </style>
</head>
<body>
<div class="box">
    <h1 style="font-size:1.25rem;margin:0 0 12px">License control</h1>
    <p class="meta">
        Host: <strong><?php echo htmlspecialchars(isset($info['current_host']) ? $info['current_host'] : '', ENT_QUOTES, 'UTF-8'); ?></strong><br>
        Status: <strong><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></strong>
        <?php if ($domain !== ''): ?>
            <br>Domain: <strong><?php echo htmlspecialchars($domain, ENT_QUOTES, 'UTF-8'); ?></strong>
        <?php endif; ?>
    </p>

    <?php if ($result !== null): ?>
        <p class="<?php echo $ok ? 'ok' : 'err'; ?>"><?php echo htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($ok): ?>
            <p>License blocked. Admin must request verification again.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$ok): ?>
        <form method="post" action="" autocomplete="off">
            <label for="key">Secret key</label>
            <input type="password" name="key" id="key" required autocomplete="off" placeholder="••••••••">
            <button type="submit" class="btn">Revoke / force re-verify</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
