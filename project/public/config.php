<?php
/**
 * SmartMES 系统配置文件
 * VULN (V-05): debug 模式下可泄露数据库密码
 */

// -------------------------------------------------------
// 数据库配置
// -------------------------------------------------------
define('DB_HOST', getenv('SM_MYSQL_HOST') ?: 'mysql');
define('DB_USER', getenv('SM_MYSQL_USER') ?: 'mesuser');
define('DB_PASS', getenv('SM_MYSQL_PASS') ?: 'mespass123');
define('DB_NAME', getenv('SM_MYSQL_DB')   ?: 'smart_mes');

// -------------------------------------------------------
// Redis 配置
// -------------------------------------------------------
define('REDIS_HOST', getenv('SM_REDIS_HOST') ?: 'redis');
define('REDIS_PORT', 6379);

// -------------------------------------------------------
// 调试模式 (VULN V-05: 可通过 ?debug=1 触发敏感信息泄露)
// -------------------------------------------------------
define('DEBUG', isset($_GET['debug']) && $_GET['debug'] == '1');

// 生产环境应关闭错误回显，调试模式下开启
if (DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// -------------------------------------------------------
// 会话配置
// -------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 0);  // VULN: 不设 HttpOnly，便于 XSS 攻击
    session_start();
}
