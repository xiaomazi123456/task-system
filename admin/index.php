<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$total_tasks = count_tasks();
$active_tasks = count_tasks('active');
$total_users = count_users();
$pending_orders = count_orders('pending');
$pending_withdrawals = count_withdrawals('pending');

$tasks = load_json(TASKS_FILE);
$orders = load_json(ORDERS_FILE);

// 最近5条任务
usort($tasks, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});
$recent_tasks = array_slice($tasks, 0, 5);

// 最近5条待审核订单
$pending_list = [];
foreach ($orders as $o) {
    if ($o['status'] === 'pending') {
        $pending_list[] = $o;
    }
}
usort($pending_list, function ($a, $b) {
    return strcmp($b['submitted_at'] ?? '', $a['submitted_at'] ?? '');
});
$recent_pending = array_slice($pending_list, 0, 5);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 概览</title>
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
</style>
</head>
<body>
<div class="admin-header"><span style="font-weight:700;font-size:18px;">⚙ 任务管理后台</span><a href="login.php?action=logout">退出</a></div>
<div class="admin-layout">
  <div class="admin-sidebar">
    <a href="index.php" data-icon="📊" class="active">概览</a>
    <a href="tasks.php" data-icon="📝">任务管理</a>
    <a href="users.php" data-icon="👥">用户管理</a>
    <a href="reviews.php" data-icon="✅">审核管理</a>
    <a href="withdrawals.php" data-icon="💰">提现管理</a>
    <a href="settings.php" data-icon="⚙">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <h2 class="page-title" style="margin-top:0;">管理概览</h2>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_tasks ?></div>
            <div class="stat-label">总任务数</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $active_tasks ?></div>
            <div class="stat-label">活跃任务</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">总用户数</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $pending_orders ?></div>
            <div class="stat-label">待审核订单</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:<?= $pending_withdrawals > 0 ? 'var(--warning)' : 'var(--text-secondary)' ?>"><?= $pending_withdrawals ?></div>
            <div class="stat-label">待处理提现</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
        <div class="card">
            <div class="card-title">最近任务</div>
            <?php if (empty($recent_tasks)): ?>
                <div class="empty-state" style="padding:30px 0;"><p>暂无任务</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>标题</th><th>类型</th><th>奖励</th><th>状态</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_tasks as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['title']) ?></td>
                                <td><?= htmlspecialchars($t['type']) ?></td>
                                <td><?= htmlspecialchars($t['reward']) ?></td>
                                <td><span class="status-badge status-<?= $t['status'] ?>"><?= $t['status'] === 'active' ? '上架' : '已下架' ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:12px;"><a href="tasks.php" class="btn btn-outline btn-sm">查看全部任务 →</a></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">待审核订单</div>
            <?php if (empty($recent_pending)): ?>
                <div class="empty-state" style="padding:30px 0;"><p>暂无待审核订单</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>任务</th><th>用户</th><th>提交时间</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_pending as $o): ?>
                            <tr>
                                <td><?= htmlspecialchars($o['task_title']) ?></td>
                                <td><?= htmlspecialchars($o['username']) ?></td>
                                <td><?= htmlspecialchars($o['submitted_at']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:12px;"><a href="reviews.php" class="btn btn-outline btn-sm">去审核 →</a></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-title">快捷操作</div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="tasks.php?action=add" class="btn btn-primary btn-sm">发布新任务</a>
            <a href="reviews.php" class="btn btn-warning btn-sm">审核订单</a>
            <a href="users.php" class="btn btn-outline btn-sm">管理用户</a>
            <a href="settings.php" class="btn btn-outline btn-sm">系统设置</a>
        </div>
    </div>

  </div>
</div>
</body>
</html>
