<?php
/**
 * 用户登录页面
 * VULN (V-01): SQL 注入 — 用户名直接拼接到 SQL 语句
 * 利用方式: admin' OR '1'='1' --
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // ========================================
    // VULN (V-01): SQL 注入漏洞
    // 用户名直接拼接到查询语句，未经过滤或参数化
    // Payload: admin' OR '1'='1' --
    // ========================================
    $db = getDB();
    $sql = "SELECT id, username, role FROM users WHERE username = '$username' AND password = '$password'";

    $result = $db->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        header('Location: /dashboard.php');
        exit;
    } else {
        $error = '用户名或密码错误。';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 登录</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>SmartMES 生产执行系统</h1>
    <div class="login-box">
        <h2>用户登录</h2>
        <?php if ($error): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>
        <form method="POST">
            <label>用户名:</label>
            <input type="text" name="username" placeholder="请输入用户名" required>
            <label>密码:</label>
            <input type="password" name="password" placeholder="请输入密码" required>
            <button type="submit">登 录</button>
        </form>
        <p class="hint">默认账户: admin / password</p>
    </div>
</div>
</body>
</html>
