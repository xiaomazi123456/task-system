<?php
/**
 * ============================================
 * 任务发布接单结算系统 - 入口文件
 * ============================================
 */
require_once __DIR__ . '/functions.php';

// 已登录用户跳转到任务市场
if (isset($_SESSION['user_id'])) {
    header('Location: /task-system/user/tasks.php');
    exit;
}

// 管理员已登录跳转到后台
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: /task-system/admin/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>任务接单系统</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .welcome-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 80vh;
            text-align: center;
        }
        .welcome-page h1 {
            font-size: 36px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--primary), #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .welcome-page p {
            color: var(--text-secondary);
            font-size: 16px;
            margin-bottom: 32px;
            max-width: 400px;
        }
        .welcome-links {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .welcome-links .btn {
            min-width: 140px;
            padding: 14px 28px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="welcome-page">
            <h1>📋 任务接单系统</h1>
            <p>发布任务 · 在线接单 · 自动结算 · 一站式管理</p>
            <div class="welcome-links">
                <a href="user/register.php" class="btn btn-primary">用户注册</a>
                <a href="user/login.php" class="btn btn-outline">用户登录</a>
                <a href="admin/login.php" class="btn btn-outline" style="border-color:var(--gray-300);color:var(--text-secondary);">管理后台</a>
            </div>
        </div>
    </div>
    <div class="footer">
        <div class="container">
            <p>任务接单系统 &copy; <?php echo date('Y'); ?></p>
        </div>
    </div>
</body>
</html>
