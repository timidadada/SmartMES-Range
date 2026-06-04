<?php
/**
 * 用户管理页面
 * VULN (V-06): 未授权访问 — 没有调用 requireLogin()
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

// VULN (V-06): 缺少 requireLogin() / requireAdmin() 调用
// 任何人均可直接访问 /admin/users.php

$db  = getDB();
$msg = '';

// 新增用户
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email    = $_POST['email'] ?? '';
    $role     = $_POST['role'] ?? 'user';

    // VULN (V-01): SQL 注入 — 拼接字符串
    $sql = "INSERT INTO users (username, password, email, role) VALUES ('$username', '$password', '$email', '$role')";
    if ($db->query($sql)) {
        $msg = "用户创建成功。";
    } else {
        $msg = "创建失败: " . $db->error;
    }
}

// 删除用户
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    // VULN (V-01): SQL 注入
    $db->query("DELETE FROM users WHERE id = $id");
    $msg = "用户已删除。";
}

// 获取用户列表
$users = $db->query("SELECT * FROM users ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 用户管理</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 用户管理</h1>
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
        <?php if ($msg): ?>
            <p class="message"><?= htmlspecialchars($msg) ?></p>
        <?php endif; ?>

        <h2>创建用户</h2>
        <form method="POST" class="inline-form">
            <input type="hidden" name="action" value="create">
            <input type="text" name="username" placeholder="用户名" required>
            <input type="text" name="password" placeholder="密码" required>
            <input type="email" name="email" placeholder="邮箱">
            <select name="role">
                <option value="user">普通用户</option>
                <option value="admin">管理员</option>
            </select>
            <button type="submit">创建</button>
        </form>

        <h2>用户列表</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>密码</th>
                    <th>邮箱</th>
                    <th>角色</th>
                    <th>创建时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($users): while ($row = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td class="password-cell"><?= htmlspecialchars($row['password']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= $row['role'] ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td>
                        <a href="?action=delete&id=<?= $row['id'] ?>" onclick="return confirm('确认删除？')">删除</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
