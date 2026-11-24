<?php
/**
 * One-time helper to reset an admin user's password.
 * Usage: ?user=USERNAME&newpass=YourNewPassword
 * To apply reset in DB directly: add &do=1 (e.g. ?user=Administrator&newpass=admin123&do=1)
 * Table: u01user, columns: u01username, u01password. DELETE this file after use.
 */
$user = isset($_GET['user']) ? trim($_GET['user']) : '';
$newpass = isset($_GET['newpass']) ? $_GET['newpass'] : '';
$do = isset($_GET['do']) && $_GET['do'] === '1';

if ($user === '' || $newpass === '') {
    echo '<p>Usage: <code>reset_password_helper.php?user=USERNAME&newpass=YourNewPassword</code></p>';
    echo '<p>Example: <code>?user=Administrator&newpass=admin123</code></p>';
    echo '<p>To reset password <strong>directly in the database</strong> (no phpMyAdmin), add <code>&amp;do=1</code>:<br><code>?user=Administrator&amp;newpass=admin123&amp;do=1</code></p>';
    exit;
}

$options = ['cost' => 12];
$hash = password_hash($newpass, PASSWORD_DEFAULT, $options);

if ($do) {
    require_once __DIR__ . '/../system/config.php';
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
        );
        $stmt = $pdo->prepare('UPDATE u01user SET u01password = ?, status = 1 WHERE u01username = ?');
        $stmt->execute(array($hash, $user));
        $n = $stmt->rowCount();
        if ($n > 0) {
            echo '<p style="color:green;"><strong>Password updated.</strong> You can now log in with username <strong>' . htmlspecialchars($user, ENT_QUOTES, 'UTF-8') . '</strong> and your new password.</p>';
            echo '<p><a href="login.php">Go to login</a></p>';
        } else {
            echo '<p style="color:orange;">No row updated. Is the username exactly <strong>' . htmlspecialchars($user, ENT_QUOTES, 'UTF-8') . '</strong>? Check spelling and case in the database (u01user.u01username).</p>';
        }
    } catch (Exception $e) {
        echo '<p style="color:red;">Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '<p style="color:red;">Delete this file (reset_password_helper.php) after use for security.</p>';
    exit;
}

echo '<p><strong>Option A – Run this SQL in phpMyAdmin:</strong></p>';
echo '<p>Table must be <strong>u01user</strong>, columns <strong>u01password</strong> and <strong>u01username</strong> (digit 0 and 1, not letter O or l).</p>';
echo '<pre>UPDATE u01user SET u01password = ' . var_export($hash, true) . ' WHERE u01username = ' . var_export($user, true) . ';</pre>';
echo '<p><strong>Option B – Reset directly:</strong> <a href="?user=' . rawurlencode($user) . '&amp;newpass=' . rawurlencode($newpass) . '&amp;do=1">Apply this password reset now</a> (updates DB from this script).</p>';
echo '<p>Then log in with username <strong>' . htmlspecialchars($user, ENT_QUOTES, 'UTF-8') . '</strong> and your new password.</p>';
echo '<p style="color:red;">Delete this file (reset_password_helper.php) after use for security.</p>';
