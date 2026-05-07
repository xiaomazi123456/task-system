<?php
require_once __DIR__ . '/../functions.php';

// 退出登录
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// 已登录直接跳转
if (isset($_SESSION['user_id'])) {
    header('Location: tasks.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = '请输入用户名和密码';
    } else {
        $users = load_json(USERS_FILE);
        $found = false;
        foreach ($users as $u) {
            if ($u['username'] === $username) {
                $found = true;
                if (password_verify($password, $u['password_hash'])) {
                    $_SESSION['user_id'] = $u['id'];
                    $_SESSION['username'] = $u['username'];
                    set_message('登录成功，欢迎回来！');
                    header('Location: tasks.php');
                    exit;
                } else {
                    $error = '密码错误';
                }
                break;
            }
        }
        if (!$found) {
            $error = '用户名不存在';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>用户登录 - 任务接单系统</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<main class="container" style="max-width:420px;padding-top:60px;">
    <h1 class="page-title" style="text-align:center;">用户登录</h1>
    <p class="page-desc" style="text-align:center;">登录后即可浏览和接取任务</p>

    <?php if ($error): ?>
        <div class="msg msg-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php show_message(); ?>

    <div class="card">
        <form method="post">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" class="form-input" placeholder="请输入用户名" required>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="请输入密码" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">登 录</button>
        </form>
    </div>

    <p style="text-align:center;margin-top:16px;font-size:14px;color:var(--text-secondary);">
        还没有账号？<a href="register.php">立即注册</a>
        &nbsp;|&nbsp;
        <a href="../admin/login.php">管理员登录</a>
    </p>
</main>
<div class="footer">
    <div class="container">
        <p>任务接单系统 &copy; <?= date('Y') ?></p>
    </div>
</div>
</body>
</html>
