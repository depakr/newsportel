<?php
/**
 * Legacy URL — forwards to opaque activator.
 */
$k = '';
if (isset($_GET['k'])) {
    $k = (string) $_GET['k'];
} elseif (isset($_GET['token'])) {
    // Old readable tokens are no longer valid
    $k = '';
}
$qs = $k !== '' ? ('?k=' . rawurlencode($k)) : '';
header('Location: hl-activate.php' . $qs, true, 302);
exit;
