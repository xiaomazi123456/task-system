<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$orders = load_json(ORDERS_FILE);

// 处理审核操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)$_POST['order_id'];

    if (isset($_POST['action_approve'])) {
        foreach ($orders as &$o) {
            if ($o['id'] === $order_id && $o['status'] === 'pending') {
                $o['status'] = 'approved';
                $o['reviewed_at'] = now();
                update_user_stats($o['user_id']);
                set_message('订单已通过审核', 'success');
                break;
            }
        }
        unset($o);
        save_json(ORDERS_FILE, $orders);
        header('Location: reviews.php');
        exit;
    }

    if (isset($_POST['action_reject'])) {
        $reject_reason = trim($_POST['reject_reason'] ?? '');
        foreach ($orders as &$o) {
            if ($o['id'] === $order_id && $o['status'] === 'pending') {
                $o['status'] = 'rejected';
                $o['reviewed_at'] = now();
                $o['note'] = $reject_reason ?: ($o['note'] ?? '');
                set_message('订单已驳回', 'success');
                break;
            }
        }
        unset($o);
        save_json(ORDERS_FILE, $orders);
        header('Location: reviews.php');
        exit;
    }
}

// 按提交时间倒序
usort($orders, function ($a, $b) {
    return strcmp($b['submitted_at'] ?? '', $a['submitted_at'] ?? '');
});

// 分类
$tab = $_GET['tab'] ?? 'pending';
$pending_orders = array_values(array_filter($orders, fn($o) => $o['status'] === 'pending'));
$approved_orders = array_values(array_filter($orders, fn($o) => $o['status'] === 'approved'));
$rejected_orders = array_values(array_filter($orders, fn($o) => $o['status'] === 'rejected'));

switch ($tab) {
    case 'approved':
        $display_orders = $approved_orders;
        break;
    case 'rejected':
        $display_orders = $rejected_orders;
        break;
    default:
        $display_orders = $pending_orders;
        $tab = 'pending';
        break;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 审核管理</title>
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
.review-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 16px; margin-bottom: 12px; }
.review-card .review-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px; flex-wrap: wrap; gap: 8px; }
.review-card .review-title { font-weight: 600; font-size: 15px; }
.review-card .review-meta { font-size: 13px; color: var(--text-secondary); margin-bottom: 8px; }
.review-card .review-actions { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.review-card img { max-width: 200px; max-height: 150px; border-radius: var(--radius-sm); border: 1px solid var(--border); cursor: pointer; }
.review-card .screenshot-link { display: inline-block; }
.reject-form { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
.reject-form input { width: 180px; padding: 6px 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; }
.tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 20px; }
.tabs a { padding: 10px 20px; font-size: 14px; font-weight: 500; color: var(--text-secondary); border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; text-decoration: none; }
.tabs a:hover { color: var(--text); }
.tabs a.active { color: var(--primary); border-bottom-color: var(--primary); }
</style>
</head>
<body>
<div class="admin-header"><span style="font-weight:700;font-size:18px;">⚙ 任务管理后台</span><a href="login.php?action=logout">退出</a></div>
<div class="admin-layout">
  <div class="admin-sidebar">
    <a href="index.php" data-icon="📊">概览</a>
    <a href="tasks.php" data-icon="📝">任务管理</a>
    <a href="users.php" data-icon="👥">用户管理</a>
    <a href="reviews.php" data-icon="✅" class="active">审核管理</a>
    <a href="withdrawals.php" data-icon="💰">提现管理</a>
    <a href="settings.php" data-icon="⚙">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <h2 class="page-title" style="margin-top:0;">审核管理</h2>

    <div class="tabs">
        <a href="reviews.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">待审核 (<?= count($pending_orders) ?>)</a>
        <a href="reviews.php?tab=approved" class="<?= $tab === 'approved' ? 'active' : '' ?>">已通过 (<?= count($approved_orders) ?>)</a>
        <a href="reviews.php?tab=rejected" class="<?= $tab === 'rejected' ? 'active' : '' ?>">已驳回 (<?= count($rejected_orders) ?>)</a>
    </div>

    <?php if (empty($display_orders)): ?>
        <div class="empty-state"><div class="empty-icon">📭</div><p>暂无记录</p></div>
    <?php else: ?>
        <?php foreach ($display_orders as $o): ?>
        <div class="review-card">
            <div class="review-header">
                <div>
                    <div class="review-title"><?= htmlspecialchars($o['task_title']) ?></div>
                    <div class="review-meta">
                        用户：<?= htmlspecialchars($o['username']) ?> |
                        提交时间：<?= htmlspecialchars($o['submitted_at']) ?>
                        <?php if ($o['status'] !== 'pending'): ?>
                            | 审核时间：<?= htmlspecialchars($o['reviewed_at'] ?? '') ?>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="status-badge status-<?= $o['status'] ?>">
                    <?= $o['status'] === 'pending' ? '待审核' : ($o['status'] === 'approved' ? '已通过' : '已驳回') ?>
                </span>
            </div>

            <?php if (!empty($o['screenshot'])): ?>
                <div class="review-meta">
                    截图：<a href="<?= upload_url($o['screenshot']) ?>" target="_blank" class="screenshot-link"><img src="<?= upload_url($o['screenshot']) ?>" alt="截图"></a>
                </div>
            <?php endif; ?>

            <?php if (!empty($o['note'])): ?>
                <div class="review-meta">备注：<?= htmlspecialchars($o['note']) ?></div>
            <?php endif; ?>

            <?php if ($o['status'] === 'pending'): ?>
                <div class="review-actions">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <button type="submit" name="action_approve" class="btn btn-sm btn-success" onclick="return confirm('确定通过该订单审核？')">通过</button>
                    </form>
                    <form method="post" class="reject-form" onsubmit="return confirm('确定驳回该订单？')">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <input type="text" name="reject_reason" placeholder="驳回原因（可选）" class="form-input" style="width:160px;padding:5px 10px;font-size:13px;">
                        <button type="submit" name="action_reject" class="btn btn-sm btn-danger">驳回</button>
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
