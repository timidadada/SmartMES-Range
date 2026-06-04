<?php
/**
 * 个人信息页面
 * VULN (V-07): PHP 反序列化漏洞 — 接受 base64 序列化数据自动反序列化
 * 利用方式: profile.php?data=<base64_encoded_serialized_object>
 *
 * 可利用的 Gadget 类 (RCEExploit):
 *   该类在 __destruct() 中调用 shell_exec()，触发命令执行
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

// ========================================
// VULN (V-07): 反序列化漏洞
// 从 GET 参数 data= 接收 base64 编码的序列化对象并反序列化
// 配合下方的 RCEExploit 类实现远程代码执行
// ========================================

/**
 * 危险的辅助类 - 用于反序列化 Gadget Chain
 * __destruct() 会执行 $cmd 属性中的系统命令
 */
class RCEExploit {
    public $cmd = '';
    public function __destruct() {
        if (!empty($this->cmd)) {
            // VULN (V-07): __destruct 中执行系统命令
            $result = shell_exec($this->cmd);
            echo "<!-- RCE Result: " . htmlspecialchars($result ?? '') . " -->";
        }
    }
}

$msg = '';
if (isset($_GET['data']) && !empty($_GET['data'])) {
    $decoded = base64_decode($_GET['data']);
    $obj = unserialize($decoded);  // VULN (V-07): 反序列化不可信数据
    $msg = "数据已加载。";
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 个人信息</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 个人信息</h1>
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
        <h2>用户信息</h2>
        <table>
            <tr><th>用户名</th><td><?= htmlspecialchars($_SESSION['username']) ?></td></tr>
            <tr><th>角色</th><td><?= $_SESSION['role'] ?></td></tr>
            <tr><th>用户ID</th><td><?= $_SESSION['user_id'] ?></td></tr>
        </table>

        <?php if ($msg): ?>
            <p class="message"><?= $msg ?></p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
