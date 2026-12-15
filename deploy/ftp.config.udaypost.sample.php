<?php
/**
 * Copy to ftp.udaypost.local.php (gitignored) and fill password.
 *
 * In cPanel: Files → FTP Accounts → Create:
 *   Log In: newsportel   (becomes newsportel@udaypost.com)
 *   Directory: /public_html   (or /home/udaypost/public_html)
 *   Password: (strong password)
 *
 * If FTP Accounts is missing, ask the host to enable it,
 * or use main account: user=udaypost, directory=/.
 */
return array(
    'host' => 'udaypost.com',
    'port' => 21,
    'user' => 'newsportel@udaypost.com', // or 'udaypost' for main account
    'pass' => 'CHANGE_ME',
    // FTP account jailed to public_html → remote root is "/"
    // Main account (udaypost) → use '/public_html'
    'remote_root' => '/',
    'passive' => true,
    'timeout' => 45,
);
