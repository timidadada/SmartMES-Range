<?php
/**
 * 设备监控页面
 * 从 Redis 读取模拟的设备实时数据
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/redis.php';

requireLogin();

$redis = getRedis();

// 初始化模拟设备数据（如果不存在）
$devices = ['CNC机床-01', 'CNC机床-02', '焊接机器人-A', 'AGV-01', '传送带-01', '质检台-01'];
foreach ($devices as $device) {
    if (!$redis->exists("device:$device:status")) {
        $redis->set("device:$device:status",    ['running','idle','stopped','maintenance'][array_rand([0,1,2,3])]);
        $redis->set("device:$device:temp",      rand(20, 80) . "°C");
        $redis->set("device:$device:production",rand(0, 500));
    }
}

// 获取所有设备数据
$deviceData = [];
foreach ($devices as $device) {
    $deviceData[] = [
        'name'       => $device,
        'status'     => $redis->get("device:$device:status"),
        'temp'       => $redis->get("device:$device:temp"),
        'production' => $redis->get("device:$device:production"),
    ];
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 设备监控</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <meta http-equiv="refresh" content="5">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 设备监控</h1>
        <div class="user-info">
            <?= htmlspecialchars($_SESSION['username']) ?> | <a href="/logout.php">注销</a>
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
        <h2>生产线设备实时状态</h2>
        <p class="hint">数据每 5 秒自动刷新</p>
        <table>
            <thead>
                <tr>
                    <th>设备名称</th>
                    <th>状态</th>
                    <th>温度</th>
                    <th>当日产量</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($deviceData as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['name']) ?></td>
                    <td class="status-<?= $d['status'] ?>"><?= $d['status'] ?></td>
                    <td><?= $d['temp'] ?></td>
                    <td><?= $d['production'] ?> 件</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
