<?php
/**
 * 数据库连接模块
 * VULN (V-05): 调试模式下泄露连接信息
 */

require_once __DIR__ . '/../public/config.php';

function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            if (DEBUG) {
                // VULN (V-05): 调试模式输出数据库连接错误详情
                die("DB连接失败: " . $conn->connect_error .
                    " (Host: " . DB_HOST . ", User: " . DB_USER . ", Pass: " . DB_PASS . ")");
            }
            die("数据库连接失败，请联系管理员。");
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
