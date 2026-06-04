<?php
/**
 * 注销
 */
require_once __DIR__ . '/config.php';

session_destroy();
header('Location: /login.php');
exit;
