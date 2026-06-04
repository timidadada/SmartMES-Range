<?php
/**
 * 后台管理首页
 * VULN (V-06): 未授权访问 — 没有调用 requireLogin() 进行身份验证
 * 任何人都可以直接访问 /admin/ 目录下的页面
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

// VULN (V-06): 缺少 requireLogin() 调用
// 注释掉下面这行即触发未授权访问漏洞:
// requireLogin();

$db = getDB();
$totalUsers  = $db->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'];
$totalOrders = $db->query("SELECT COUNT(*) AS cnt FROM work_orders")->fetch_assoc()['cnt'];
$totalFiles  = $db->query("SELECT COUNT(*) AS cnt FROM files")->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 后台管理</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 后台管理</h1>
        <div class="user-info">
            <?= htmlspecialchars($_SESSION['username'] ?? '未登录') ?> | <a href="/logout.php">注销</a>
        </div>
    </div>
    <nav>
        <a href="/dashboard.php">仪表盘</a>
        <a href="/admin/">后台概览</a>
        <a href="/admin/users.php">用户管理</a>
    </nav>

    <div class="content">
        <h2>后台管理概览</h2>
        <div class="stats">
            <div class="stat-card">
                <h3>用户总数</h3>
                <p><?= $totalUsers ?></p>
            </div>
            <div class="stat-card">
                <h3>工单总数</h3>
                <p><?= $totalOrders ?></p>
            </div>
            <div class="stat-card">
                <h3>文件总数</h3>
                <p><?= $totalFiles ?></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
