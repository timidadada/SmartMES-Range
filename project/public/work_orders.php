<?php
/**
 * 工单管理页面
 * VULN (V-01): SQL 注入 — 搜索和更新部分故意拼接字符串
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

requireLogin();

$db     = getDB();
$search = $_GET['search'] ?? '';
$msg    = '';

// 处理工单新增
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $orderNo     = $_POST['order_no'] ?? '';
    $productName = $_POST['product_name'] ?? '';
    $quantity    = intval($_POST['quantity'] ?? 0);
    $status      = $_POST['status'] ?? 'pending';
    $createdBy   = $_SESSION['user_id'];

    // VULN (V-01): SQL 注入 — 字符串拼接
    $sql = "INSERT INTO work_orders (order_no, product_name, quantity, status, created_by)
            VALUES ('$orderNo', '$productName', $quantity, '$status', $createdBy)";
    if ($db->query($sql)) {
        $msg = "工单创建成功。";
    } else {
        $msg = "创建失败: " . $db->error;
    }
}

// 处理状态更新
if (isset($_GET['action']) && $_GET['action'] === 'update' && isset($_GET['id'])) {
    $id     = $_GET['id'];
    $status = $_GET['status'] ?? 'pending';
    // VULN (V-01): SQL 注入 — id 参数直接拼接
    $db->query("UPDATE work_orders SET status = '$status' WHERE id = $id");
    $msg = "状态已更新。";
}

// 查询工单列表
$sql = "SELECT wo.*, u.username FROM work_orders wo
        LEFT JOIN users u ON wo.created_by = u.id";
if ($search !== '') {
    // VULN (V-01): SQL 注入 — 搜索参数直接拼接
    $sql .= " WHERE wo.product_name LIKE '%$search%' OR wo.order_no LIKE '%$search%'";
}
$sql .= " ORDER BY wo.created_at DESC";
$result = $db->query($sql);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SmartMES - 工单管理</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>SmartMES 工单管理</h1>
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
            <p class="message"><?= htmlspecialchars($msg) ?></p>
        <?php endif; ?>

        <h2>创建工单</h2>
        <form method="POST" class="inline-form">
            <input type="hidden" name="action" value="create">
            <input type="text" name="order_no" placeholder="工单号" required>
            <input type="text" name="product_name" placeholder="产品名称" required>
            <input type="number" name="quantity" placeholder="数量" required>
            <select name="status">
                <option value="pending">待处理</option>
                <option value="processing">生产中</option>
                <option value="completed">已完成</option>
            </select>
            <button type="submit">创建</button>
        </form>

        <h2>工单列表</h2>
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="搜索工单号或产品名..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">搜索</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>工单号</th>
                    <th>产品名称</th>
                    <th>数量</th>
                    <th>状态</th>
                    <th>创建人</th>
                    <th>创建时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result): while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['order_no']) ?></td>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    <td class="status-<?= $row['status'] ?>"><?= $row['status'] ?></td>
                    <td><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td>
                        <a href="?action=update&id=<?= $row['id'] ?>&status=processing">生产中</a>
                        <a href="?action=update&id=<?= $row['id'] ?>&status=completed">完成</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
