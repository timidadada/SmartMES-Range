<?php
/**
 * 文件上传页面
 * VULN (V-03): 文件上传无任何校验，允许上传任意类型文件（包括 .php）
 * 上传目录为 uploads/，Apache 允许执行 PHP
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

requireLogin();

$msg    = '';
$db     = getDB();

// ========================================
// VULN (V-03): 文件上传漏洞
// 1. 不校验文件类型（允许 .php）
// 2. 不重命名文件（保留原始文件名）
// 3. 上传目录可执行 PHP（Apache 未禁用 engine）
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['report'])) {
    $file     = $_FILES['report'];
    $filename = $file['name'];
    $tmpPath  = $file['tmp_name'];
    $destPath = __DIR__ . '/uploads/' . $filename;

    if (move_uploaded_file($tmpPath, $destPath)) {
        // 记录到数据库
        $uploader = $_SESSION['user_id'];
        $sql = "INSERT INTO files (filename, saved_name, uploader) VALUES ('$filename', '$filename', $uploader)";
        $db->query($sql);
        $msg = "文件上传成功: <a href='/uploads/$filename' target='_blank'>$filename</a>";
    } else {
        $msg = "上传失败";
    }
}

// 获取上传记录
$files = $db->query("SELECT f.*, u.username FROM files f LEFT JOIN users u ON f.uploader = u.id ORDER BY f.upload_time DESC");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 文件上传</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 文件上传</h1>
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
        <?php if ($msg): ?>
            <p class="message"><?= $msg ?></p>
        <?php endif; ?>

        <h2>上传生产报告</h2>
        <p class="hint">支持上传生产报告（PDF、Excel等格式）</p>
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="report" required>
            <button type="submit">上 传</button>
        </form>

        <h2>已上传文件</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>文件名</th>
                    <th>上传人</th>
                    <th>上传时间</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($files): while ($row = $files->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><a href="/uploads/<?= htmlspecialchars($row['saved_name']) ?>" target="_blank"><?= htmlspecialchars($row['filename']) ?></a></td>
                    <td><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                    <td><?= $row['upload_time'] ?></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
