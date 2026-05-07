<?php
/**
 * ============================================
 * 用户个人中心 + 提现功能
 * ============================================
 */
require_once __DIR__ . '/../functions.php';
require_login();

$user = get_logged_user();

// 统计 - 使用 users.json 中存储的余额（含任务奖励 + 管理员手动调整）
$balance = floatval($user['balance'] ?? 0);
$total_withdrawn = sum_user_withdrawn($user['id']);
$pending_withdrawal = sum_user_pending_withdrawal($user['id']);
$available_balance = $balance - $total_withdrawn - $pending_withdrawal;

$total_orders = count_user_orders($user['id']);
$completed_orders = count_user_orders($user['id'], 'approved');
$pending_orders = count_user_orders($user['id'], 'pending');
$rejected_orders = count_user_orders($user['id'], 'rejected');

// 获取用户的提现记录
$all_withdrawals = load_json(WITHDRAWALS_FILE);
$my_withdrawals = [];
foreach ($all_withdrawals as $w) {
    if ($w['user_id'] == $user['id']) {
        $my_withdrawals[] = $w;
    }
}
usort($my_withdrawals, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

// 处理提现提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_withdraw'])) {
    $alipay_name = trim($_POST['alipay_name'] ?? '');
    $alipay_account = trim($_POST['alipay_account'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);

    if ($alipay_name === '' || $alipay_account === '') {
        set_message('请填写支付宝姓名和账号', 'error');
    } elseif ($amount < 1) {
        set_message('提现金额最低 1 元', 'error');
    } elseif ($amount > $available_balance) {
        set_message('可提现金额不足，当前可提现 ¥' . number_format($available_balance, 2), 'error');
    } else {
        create_withdrawal($user['id'], $user['username'], $alipay_name, $alipay_account, $amount);
        save_user_alipay($user['id'], $alipay_name, $alipay_account);
        set_message('提现申请已提交，请等待管理员审核打款', 'success');
        header('Location: profile.php');
        exit;
    }
}
// 处理密码修改
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pwd'])) {
    $old_pwd = $_POST['old_password'] ?? '';
    $new_pwd = $_POST['new_password'] ?? '';
    $confirm_pwd = $_POST['confirm_password'] ?? '';

    if ($old_pwd === '' || $new_pwd === '' || $confirm_pwd === '') {
        set_message('请填写所有密码字段', 'error');
    } elseif (!password_verify($old_pwd, $user['password_hash'])) {
        set_message('旧密码错误', 'error');
    } elseif ($new_pwd !== $confirm_pwd) {
        set_message('两次输入的新密码不一致', 'error');
    } elseif (strlen($new_pwd) < 6) {
        set_message('新密码长度至少6位', 'error');
    } else {
        $users = load_json(USERS_FILE);
        foreach ($users as &$u) {
            if ($u['id'] == $user['id']) {
                $u['password_hash'] = password_hash($new_pwd, PASSWORD_BCRYPT);
                break;
            }
        }
        unset($u);
        save_json(USERS_FILE, $users);
        set_message('密码修改成功', 'success');
        header('Location: profile.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>个人中心 - 任务接单系统</title>
<link rel="stylesheet" href="../style.css">
<style>
/* 提现弹窗覆盖层 */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    align-items: center;
    justify-content: center;
}
.modal-overlay.show {
    display: flex;
}
.modal-box {
    background: var(--bg-card);
    border-radius: var(--radius);
    padding: 28px 24px;
    width: 90%;
    max-width: 420px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    max-height: 90vh;
    overflow-y: auto;
}
.modal-box h2 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
}
.modal-close {
    float: right;
    background: none;
    border: none;
    font-size: 22px;
    cursor: pointer;
    color: var(--text-secondary);
    padding: 0 4px;
}
.modal-close:hover { color: var(--text); }
</style>
</head>
<body>
<div class="header">
    <div class="container">
        <a href="tasks.php" class="header-logo">📋 任务接单</a>
        <button class="nav-toggle" id="navToggle" aria-label="菜单">
            <span></span><span></span><span></span>
        </button>
        <nav class="header-nav" id="headerNav">
            <a href="tasks.php">📋 任务市场</a>
            <a href="mytasks.php">📝 我的任务</a>
            <a href="profile.php">👤 个人中心</a>
            <a href="login.php?action=logout" class="nav-logout">🚪 退出</a>
        </nav>
    </div>
</div>
<div class="nav-overlay" id="navOverlay"></div>
<main class="container" style="max-width:640px;">
    <h1 class="page-title">个人中心</h1>

    <?php show_message(); ?>

    <!-- 基本信息 + 余额 -->
    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar"><?= mb_strtoupper(mb_substr($user['username'], 0, 1)) ?></div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($user['username']) ?></h2>
                <p>注册时间：<?= htmlspecialchars($user['register_time'] ?? '未知') ?></p>
            </div>
        </div>

        <div class="profile-balance">¥<?= number_format($available_balance, 2) ?></div>
        <div style="font-size:14px;color:var(--text-secondary);">可提现金额</div>

        <div style="display:flex;gap:20px;margin-top:12px;font-size:13px;color:var(--text-secondary);">
            <span>累计收益：¥<?= number_format($balance, 2) ?></span>
            <span>已提现：¥<?= number_format($total_withdrawn, 2) ?></span>
            <span>处理中：¥<?= number_format($pending_withdrawal, 2) ?></span>
        </div>

        <div style="margin-top:16px;">
            <button class="btn btn-primary" onclick="document.getElementById('withdrawModal').classList.add('show')">
                💰 申请提现
            </button>
        </div>
    </div>

    <!-- 统计数据 -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_orders ?></div>
            <div class="stat-label">总接单</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:var(--success);"><?= $completed_orders ?></div>
            <div class="stat-label">已完成</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:var(--warning);"><?= $pending_orders ?></div>
            <div class="stat-label">进行中</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:var(--danger);"><?= $rejected_orders ?></div>
            <div class="stat-label">已驳回</div>
        </div>
    </div>

    <!-- 提现记录 -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-title">提现记录</div>
        <?php if (empty($my_withdrawals)): ?>
            <div class="empty-state" style="padding:20px 0;"><p>暂无提现记录</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>时间</th><th>金额</th><th>支付宝</th><th>状态</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_withdrawals as $w): ?>
                        <tr>
                            <td style="font-size:13px;"><?= htmlspecialchars($w['created_at']) ?></td>
                            <td><strong>¥<?= number_format($w['amount'], 2) ?></strong></td>
                            <td style="font-size:13px;"><?= htmlspecialchars($w['alipay_name']) ?></td>
                            <td>
                                <?php if ($w['status'] === 'pending'): ?>
                                    <span class="status-badge status-pending">处理中</span>
                                <?php elseif ($w['status'] === 'paid'): ?>
                                    <span class="status-badge status-approved">已打款</span>
                                <?php elseif ($w['status'] === 'rejected'): ?>
                                    <span class="status-badge status-rejected">已驳回</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- 修改密码 -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-title">🔑 修改密码</div>
        <form method="post" style="max-width:360px;">
            <div class="form-group">
                <label for="old_password">旧密码</label>
                <input type="password" id="old_password" name="old_password" class="form-input" placeholder="请输入当前密码" required>
            </div>
            <div class="form-group">
                <label for="new_password">新密码</label>
                <input type="password" id="new_password" name="new_password" class="form-input" placeholder="至少6位" minlength="6" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">确认新密码</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="再次输入新密码" minlength="6" required>
            </div>
            <button type="submit" name="change_pwd" class="btn btn-primary">修改密码</button>
        </form>
    </div>

    <!-- 退出 -->
    <div style="text-align:center;margin-top:24px;">
        <a href="login.php?action=logout" class="btn btn-danger" onclick="return confirm('确定要退出登录吗？')">退出登录</a>
    </div>
</main>

<!-- 提现弹窗 -->
<div class="modal-overlay" id="withdrawModal" onclick="if(event.target===this)this.classList.remove('show')">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('withdrawModal').classList.remove('show')">&times;</button>
        <h2>申请提现</h2>
        <form method="post">
            <div class="form-group">
                <label for="alipay_name">支付宝姓名</label>
                <input type="text" id="alipay_name" name="alipay_name" class="form-input" placeholder="请输入收款人真实姓名" value="<?= htmlspecialchars($user['alipay_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="alipay_account">支付宝账号</label>
                <input type="text" id="alipay_account" name="alipay_account" class="form-input" placeholder="请输入支付宝账号（手机号/邮箱）" value="<?= htmlspecialchars($user['alipay_account'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="amount">提现金额</label>
                <input type="number" id="amount" name="amount" class="form-input" step="0.01" min="1" max="<?= $available_balance ?>" placeholder="最低 1 元" required>
                <div class="form-hint">可提现余额：¥<?= number_format($available_balance, 2) ?> | 最低提现 1 元</div>
            </div>
            <button type="submit" name="action_withdraw" class="btn btn-primary btn-block">提交提现申请</button>
        </form>
    </div>
</div>

<div class="footer">
    <div class="container">
        <p>任务接单系统 &copy; <?= date('Y') ?></p>
    </div>
</div>
<script>
(function(){
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('headerNav');
    var overlay = document.getElementById('navOverlay');
    if(!toggle||!nav||!overlay)return;
    function closeNav(){ toggle.classList.remove('open'); nav.classList.remove('open'); overlay.classList.remove('open'); document.body.style.overflow=''; }
    toggle.onclick = function(e){ e.stopPropagation(); var o=nav.classList.contains('open'); if(o)closeNav(); else { toggle.classList.add('open'); nav.classList.add('open'); overlay.classList.add('open'); document.body.style.overflow='hidden'; } };
    overlay.onclick = closeNav;
})();
</script>
</body>
</html>
