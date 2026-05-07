<?php
require_once __DIR__ . '/../functions.php';

$error = '';

// 退出登录
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin_logged_in']);
    session_destroy();
    header('Location: login.php');
    exit;
}

// 处理登录提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = '请输入用户名和密码';
    } elseif ($username !== ADMIN_USERNAME) {
        $error = '用户名或密码错误';
    } elseif (!verify_admin($password)) {
        $error = '用户名或密码错误';
    } else {
        $_SESSION['admin_logged_in'] = true;
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>管理员登录 - 任务管理后台</title>
<link rel="stylesheet" href="../style.css">
<style>
.admin-login-body {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background: var(--gray-900);
}
.login-box {
    background: var(--bg-card);
    border-radius: var(--radius);
    padding: 40px 32px;
    width: 100%;
    max-width: 380px;
    box-shadow: var(--shadow-md);
}
.login-box h1 {
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 8px;
}
.login-box .subtitle {
    text-align: center;
    color: var(--text-secondary);
    font-size: 14px;
    margin-bottom: 24px;
}
.login-box .form-group {
    margin-bottom: 18px;
}
.login-box .btn {
    width: 100%;
    padding: 11px;
    font-size: 15px;
}
.login-error {
    background: var(--danger-bg);
    color: var(--danger);
    padding: 10px 14px;
    border-radius: var(--radius-sm);
    font-size: 14px;
    margin-bottom: 16px;
    text-align: center;
    border: 1px solid var(--danger);
}
</style>
</head>
<body class="admin-login-body">
<div class="login-box">
    <h1>⚙ 任务管理后台</h1>
    <p class="subtitle">请输入管理员账号登录</p>

    <?php if ($error): ?>
        <div class="login-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php show_message(); ?>

    <form method="post">
        <div class="form-group">
            <label for="username">用户名</label>
            <input type="text" id="username" name="username" class="form-input" placeholder="admin" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">密码</label>
            <input type="password" id="password" name="password" class="form-input" placeholder="请输入密码" required>
        </div>
        <button type="submit" class="btn btn-primary">登 录</button>
    </form>
</div>
</body>
</html>
