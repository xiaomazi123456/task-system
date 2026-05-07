<?php
require_once __DIR__ . '/../functions.php';

// 已登录直接跳转
if (isset($_SESSION['user_id'])) {
    header('Location: tasks.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    // 校验
    if ($username === '') {
        $error = '用户名不可为空';
    } elseif (mb_strlen($username, 'UTF-8') < 2) {
        $error = '用户名至少2个字符';
    } elseif (strlen($password) < 6) {
        $error = '密码至少6位';
    } elseif ($password !== $confirm_password) {
        $error = '两次密码输入不一致';
    } elseif ($phone !== '' && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
        $error = '请输入正确的手机号（11位）';
    } else {
        $users = load_json(USERS_FILE);

        // 检查用户名是否重复
        foreach ($users as $u) {
            if ($u['username'] === $username) {
                $error = '该用户名已被注册';
                break;
            }
        }

        if (!$error) {
            $new_user = [
                'id' => get_next_id($users),
                'username' => $username,
                'phone' => $phone,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'register_time' => now(),
                'balance' => 0,
                'total_orders' => 0,
                'completed_orders' => 0,
            ];
            $users[] = $new_user;
            save_json(USERS_FILE, $users);

            $_SESSION['user_id'] = $new_user['id'];
            $_SESSION['username'] = $new_user['username'];
            set_message('注册成功，欢迎加入！');
            header('Location: tasks.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>用户注册 - 任务接单系统</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<main class="container" style="max-width:420px;padding-top:60px;">
    <h1 class="page-title" style="text-align:center;">用户注册</h1>
    <p class="page-desc" style="text-align:center;">创建一个新账号开始接任务</p>

    <?php if ($error): ?>
        <div class="msg msg-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="post">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" class="form-input" placeholder="请输入用户名" required>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="至少6位密码" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">确认密码</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="再次输入密码" required>
            </div>
            <div class="form-group">
                <label for="phone">手机号 <span style="font-weight:400;color:var(--text-muted);">（选填，用于找回密码）</span></label>
                <input type="tel" id="phone" name="phone" class="form-input" placeholder="请输入11位手机号" pattern="1[3-9]\d{9}" maxlength="11">
            </div>
            <button type="submit" class="btn btn-primary btn-block">注 册</button>
        </form>
    </div>

    <p style="text-align:center;margin-top:16px;font-size:14px;color:var(--text-secondary);">
        已有账号？<a href="login.php">立即登录</a>
    </p>
</main>
<div class="footer">
    <div class="container">
        <p>任务接单系统 &copy; <?= date('Y') ?></p>
    </div>
</div>
</body>
</html>
