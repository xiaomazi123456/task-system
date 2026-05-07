<?php
/**
 * ============================================
 * 提现审核管理
 * ============================================
 */
require_once __DIR__ . '/../functions.php';
require_admin();

$withdrawals = load_json(WITHDRAWALS_FILE);

// 处理审核操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $w_id = (int)$_POST['withdraw_id'];

    if (isset($_POST['action_pay'])) {
        foreach ($withdrawals as &$w) {
            if ($w['id'] === $w_id && $w['status'] === 'pending') {
                $w['status'] = 'paid';
                $w['reviewed_at'] = now();
                set_message('提现已确认打款', 'success');
                break;
            }
        }
        unset($w);
        save_json(WITHDRAWALS_FILE, $withdrawals);
        header('Location: withdrawals.php');
        exit;
    }

    if (isset($_POST['action_reject'])) {
        foreach ($withdrawals as &$w) {
            if ($w['id'] === $w_id && $w['status'] === 'pending') {
                $w['status'] = 'rejected';
                $w['reviewed_at'] = now();
                set_message('提现申请已驳回', 'success');
                break;
            }
        }
        unset($w);
        save_json(WITHDRAWALS_FILE, $withdrawals);
        header('Location: withdrawals.php');
        exit;
    }
}

// 按时间倒序
usort($withdrawals, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

// 分类
$tab = $_GET['tab'] ?? 'pending';
$pending_list = array_values(array_filter($withdrawals, fn($w) => $w['status'] === 'pending'));
$paid_list = array_values(array_filter($withdrawals, fn($w) => $w['status'] === 'paid'));
$rejected_list = array_values(array_filter($withdrawals, fn($w) => $w['status'] === 'rejected'));

switch ($tab) {
    case 'paid': $display = $paid_list; break;
    case 'rejected': $display = $rejected_list; break;
    default: $display = $pending_list; $tab = 'pending'; break;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 提现审核</title>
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
.tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 20px; }
.tabs a { padding: 10px 20px; font-size: 14px; font-weight: 500; color: var(--text-secondary); border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; text-decoration: none; }
.tabs a:hover { color: var(--text); }
.tabs a.active { color: var(--primary); border-bottom-color: var(--primary); }
.withdraw-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 16px; margin-bottom: 12px; }
.withdraw-card .info-row { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 8px; font-size: 14px; }
.withdraw-card .label { color: var(--text-secondary); }
.withdraw-card .actions { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
</style>
</head>
<body>
<div class="admin-header"><span style="font-weight:700;font-size:18px;">⚙ 任务管理后台</span><a href="login.php?action=logout">退出</a></div>
<div class="admin-layout">
  <div class="admin-sidebar">
    <a href="index.php" data-icon="📊">概览</a>
    <a href="tasks.php" data-icon="📝">任务管理</a>
    <a href="users.php" data-icon="👥">用户管理</a>
    <a href="reviews.php" data-icon="✅">审核管理</a>
    <a href="withdrawals.php" data-icon="💰" class="active">提现管理</a>
    <a href="settings.php" data-icon="⚙">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <h2 class="page-title" style="margin-top:0;">提现管理</h2>

    <div class="tabs">
        <a href="withdrawals.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">待处理 (<?= count($pending_list) ?>)</a>
        <a href="withdrawals.php?tab=paid" class="<?= $tab === 'paid' ? 'active' : '' ?>">已打款 (<?= count($paid_list) ?>)</a>
        <a href="withdrawals.php?tab=rejected" class="<?= $tab === 'rejected' ? 'active' : '' ?>">已驳回 (<?= count($rejected_list) ?>)</a>
    </div>

    <?php if (empty($display)): ?>
        <div class="empty-state"><div class="empty-icon">💰</div><p>暂无记录</p></div>
    <?php else: ?>
        <?php foreach ($display as $w): ?>
        <div class="withdraw-card">
            <div class="info-row">
                <span><span class="label">用户：</span><?= htmlspecialchars($w['username']) ?></span>
                <span><span class="label">金额：</span><strong>¥<?= number_format($w['amount'], 2) ?></strong></span>
                <span><span class="label">状态：</span>
                    <span class="status-badge status-<?= $w['status'] === 'paid' ? 'approved' : ($w['status'] === 'rejected' ? 'rejected' : 'pending') ?>">
                        <?= $w['status'] === 'pending' ? '待处理' : ($w['status'] === 'paid' ? '已打款' : '已驳回') ?>
                    </span>
                </span>
            </div>
            <div class="info-row">
                <span><span class="label">支付宝姓名：</span><?= htmlspecialchars($w['alipay_name']) ?></span>
                <span><span class="label">支付宝账号：</span><?= htmlspecialchars($w['alipay_account']) ?></span>
            </div>
            <div class="info-row">
                <span><span class="label">申请时间：</span><?= htmlspecialchars($w['created_at']) ?></span>
                <?php if ($w['reviewed_at']): ?>
                    <span><span class="label">处理时间：</span><?= htmlspecialchars($w['reviewed_at']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($w['status'] === 'pending'): ?>
                <div class="actions">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="withdraw_id" value="<?= $w['id'] ?>">
                        <button type="submit" name="action_pay" class="btn btn-sm btn-success" onclick="return confirm('确认已向 <?= htmlspecialchars($w['alipay_name']) ?> 打款 ¥<?= number_format($w['amount'], 2) ?>？')">✅ 确认已打款</button>
                    </form>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="withdraw_id" value="<?= $w['id'] ?>">
                        <button type="submit" name="action_reject" class="btn btn-sm btn-danger" onclick="return confirm('确定驳回该提现申请？')">驳回</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
