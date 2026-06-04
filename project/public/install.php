<?php
/**
 * 自动安装脚本
 * 安全隐患: 允许未授权访问，创建数据库表及默认账户
 * 部署完成后应删除此文件
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/db.php';

$message = '';
$db = getDB();

// 创建表
$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) DEFAULT '',
        role ENUM('admin','user') DEFAULT 'user',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS work_orders (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        order_no VARCHAR(50) NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        quantity INT(11) NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_by INT(11) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS files (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        saved_name VARCHAR(255) NOT NULL,
        uploader INT(11) DEFAULT NULL,
        upload_time DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($tables as $sql) {
    $db->query($sql);
}

// 插入默认账户（如果不存在）
$check = $db->query("SELECT id FROM users WHERE username = 'admin'");
if ($check && $check->num_rows === 0) {
    $db->query("INSERT INTO users (username, password, email, role) VALUES
        ('admin',    'password',    'admin@smartmes.local',  'admin'),
        ('zhangsan', 'zhang123',    'zhangsan@smartmes.local','user'),
        ('lisi',     'lisi456',     'lisi@smartmes.local',    'user'),
        ('operator', 'op123456',    'operator@smartmes.local','user')");
    $message .= "默认账户已创建。\n";
}

// 插入示例工单
$check = $db->query("SELECT id FROM work_orders LIMIT 1");
if ($check && $check->num_rows === 0) {
    $db->query("INSERT INTO work_orders (order_no, product_name, quantity, status, created_by) VALUES
        ('WO-2026-001', 'CNC精密零件A型',   500,  'processing', 1),
        ('WO-2026-002', '传感器模块B型',     200,  'pending',    1),
        ('WO-2026-003', '电路板PCB-C型',    1000, 'completed',  1),
        ('WO-2026-004', '伺服电机壳体',       300,  'processing', 2),
        ('WO-2026-005', '液压阀组件',         150,  'pending',    3)");
    $message .= "示例工单已创建。\n";
}

$message .= "安装完成！<a href='/login.php'>前往登录</a>";
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 安装</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>SmartMES 系统安装</h1>
    <pre class="message"><?= htmlspecialchars($message) ?></pre>
    <p class="warn">安全警告: 安装完成后请立即删除 install.php！</p>
</div>
</body>
</html>
