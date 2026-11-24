<?php

session_start();
require_once dirname(__FILE__) . '/config.php';
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $DB_con = new PDO($dsn, DB_USER, DB_PASS);
    $DB_con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $DB_con->exec('SET NAMES ' . DB_CHARSET);
} catch (PDOException $e) {
    echo 'Database connection failed: ' . $e->getMessage();
}