<?php
/**
 * 仪表盘 - 登录后首页
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

requireLogin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 仪表盘</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 仪表盘</h1>
        <div class="user-info">
            欢迎, <?= htmlspecialchars($_SESSION['username']) ?> (<?= $_SESSION['role'] ?>)
            | <a href="/logout.php">注销</a>
        </div>
    </div>

    <nav>
        <a href="/dashboard.php">仪表盘</a>
        <a href="/devices.php">设备监控</a>
        <a href="/work_orders.php">工单管理</a>
        <a href="/upload.php">文件上传</a>
        <a href="/diagnostic.php">网络诊断</a>
        <a href="/profile.php">个人信息</a>
        <?php if (isAdmin()): ?>
        <a href="/admin/">后台管理</a>
        <?php endif; ?>
    </nav>

    <div class="content">
        <h2>系统概览</h2>
        <div class="stats">
            <?php
            $db = getDB();
            $result = $db->query("SELECT COUNT(*) AS cnt FROM work_orders");
            $row = $result->fetch_assoc();
            ?>
            <div class="stat-card">
                <h3>工单总数</h3>
                <p><?= $row['cnt'] ?></p>
            </div>
            <?php
            $result = $db->query("SELECT COUNT(*) AS cnt FROM users");
            $row = $result->fetch_assoc();
            ?>
            <div class="stat-card">
                <h3>用户数量</h3>
                <p><?= $row['cnt'] ?></p>
            </div>
            <?php
            $result = $db->query("SELECT COUNT(*) AS cnt FROM files");
            $row = $result->fetch_assoc();
            ?>
            <div class="stat-card">
                <h3>文件数量</h3>
                <p><?= $row['cnt'] ?></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
