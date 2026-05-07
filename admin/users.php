<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$users = load_json(USERS_FILE);

// 处理余额修改（通过调整机制持久生效）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_balance'])) {
    $uid = (int)$_POST['user_id'];
    $new_balance = floatval($_POST['balance']);
    foreach ($users as &$u) {
        if ($u['id'] === $uid) {
            $earned = sum_user_rewards($uid);
            $u['admin_adjustment'] = $new_balance - $earned;
            $u['balance'] = $new_balance;
            break;
        }
    }
    unset($u);
    save_json(USERS_FILE, $users);
    set_message('用户余额已更新', 'success');
    header('Location: users.php');
    exit;
}

// 按注册时间倒序
usort($users, function ($a, $b) {
    return strcmp($b['register_time'] ?? '', $a['register_time'] ?? '');
});

// 处理密码重置
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_pwd'])) {
    $uid = (int)$_POST['user_id'];
    $new_pwd = trim($_POST['new_password'] ?? '');
    if (strlen($new_pwd) < 6) {
        set_message('密码至少6位', 'error');
    } else {
        foreach ($users as &$u) {
            if ($u['id'] === $uid) {
                $u['password_hash'] = password_hash($new_pwd, PASSWORD_BCRYPT);
                break;
            }
        }
        unset($u);
        save_json(USERS_FILE, $users);
        set_message('用户密码已重置', 'success');
        header('Location: users.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 用户管理</title>
<link rel="stylesheet" href="../style.css">
<?= admin_css_vars() ?>
<style>
.admin-layout { display: flex; min-height: calc(100vh - 56px); }
.admin-sidebar { width: 200px; background: var(--gray-900); padding: 16px 0; flex-shrink: 0; }
.admin-sidebar a { display: block; padding: 10px 20px; color: #cbd5e1; font-size: 14px; }
.admin-sidebar a:hover, .admin-sidebar a.active { background: rgba(255,255,255,0.1); color: #fff; text-decoration: none; }
.admin-content { flex: 1; padding: 20px; overflow-x: auto; }
.admin-header { background: var(--gray-900); color: #fff; padding: 0 20px; display: flex; align-items: center; height: 56px; justify-content: space-between; }
.admin-header a { color: #cbd5e1; }
@media (max-width: 768px) { .admin-sidebar { width: 60px; } .admin-sidebar a { padding: 10px 8px; font-size: 0; overflow: hidden; } .admin-sidebar a::before { content: attr(data-icon); font-size: 18px; } }
.balance-form { display: inline-flex; align-items: center; gap: 6px; }
.balance-form input { width: 80px; padding: 4px 8px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; }
.balance-form button { padding: 4px 10px; font-size: 12px; }
</style>
</head>
<body>
<div class="admin-header"><span style="font-weight:700;font-size:18px;">⚙ 任务管理后台</span><a href="login.php?action=logout">退出</a></div>
<div class="admin-layout">
  <div class="admin-sidebar">
    <a href="index.php" data-icon="📊">概览</a>
    <a href="tasks.php" data-icon="📝">任务管理</a>
    <a href="users.php" data-icon="👥" class="active">用户管理</a>
    <a href="reviews.php" data-icon="✅">审核管理</a>
    <a href="withdrawals.php" data-icon="💰">提现管理</a>
    <a href="settings.php" data-icon="⚙">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <h2 class="page-title" style="margin-top:0;">用户管理</h2>

    <?php if (empty($users)): ?>
        <div class="empty-state"><div class="empty-icon">👥</div><p>暂无用户</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户名</th>
                        <th>手机号</th>
                        <th>注册时间</th>
                        <th>余额</th>
                        <th>总接单</th>
                        <th>已完成</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td style="font-size:13px;"><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($u['register_time']) ?></td>
                        <td>
                            <form method="post" class="balance-form">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="number" name="balance" step="0.01" value="<?= htmlspecialchars($u['balance']) ?>">
                                <button type="submit" name="edit_balance" class="btn btn-sm btn-primary">修改</button>
                            </form>
                        </td>
                        <td><?= $u['total_orders'] ?? 0 ?></td>
                        <td><?= $u['completed_orders'] ?? 0 ?></td>
                        <td>
                            <form method="post" style="display:inline-flex;align-items:center;gap:4px;" onsubmit="return confirm('确定重置该用户的密码？')">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="text" name="new_password" placeholder="新密码" class="form-input" style="width:90px;padding:4px 8px;font-size:12px;" minlength="6" required>
                                <button type="submit" name="reset_pwd" class="btn btn-sm btn-warning">重置密码</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
