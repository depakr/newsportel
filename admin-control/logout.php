<?php
require_once __DIR__ . '/../system/application_top.php';
$usr->logout();
$obj->redirect('login.php');
