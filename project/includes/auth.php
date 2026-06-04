<?php
/**
 * 认证辅助模块
 */

require_once __DIR__ . '/../public/config.php';

/**
 * 检查用户是否已登录
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * 检查用户是否为管理员
 */
function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * VULN (V-06): 要求登录的检查函数。
 * admin/ 目录下的页面应调用此函数，但部分页面故意未调用。
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * 要求管理员权限
 */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        die("权限不足: 需要管理员权限。");
    }
}
