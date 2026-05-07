<?php
require_once __DIR__ . '/../functions.php';
require_login();

$user = get_logged_user();
$tab = $_GET['tab'] ?? 'pending';

// 获取用户的所有订单
$all_orders = load_json(ORDERS_FILE);
$orders = [];
foreach ($all_orders as $o) {
    if ($o['user_id'] == $user['id']) {
        $orders[] = $o;
    }
}

// 按提交时间倒序
usort($orders, function ($a, $b) {
    return strcmp($b['submitted_at'] ?? '', $a['submitted_at'] ?? '');
});

// 按状态筛选
$filtered = [];
foreach ($orders as $o) {
    if ($o['status'] === $tab) {
        $filtered[] = $o;
    }
}

// 获取驳回信息（从 orders 中获取 note 作为管理员驳回理由）
// 任务标题通过 order 中的 task_title 获取
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>我的任务 - 任务接单系统</title>
<link rel="stylesheet" href="../style.css">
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
<main class="container">
    <h1 class="page-title">我的任务</h1>

    <?php show_message(); ?>

    <!-- 分类标签 -->
    <div class="tabs">
        <a href="mytasks.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">进行中</a>
        <a href="mytasks.php?tab=approved" class="<?= $tab === 'approved' ? 'active' : '' ?>">已完成</a>
        <a href="mytasks.php?tab=rejected" class="<?= $tab === 'rejected' ? 'active' : '' ?>">已驳回</a>
    </div>

    <?php if (empty($filtered)): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <?php if ($tab === 'pending'): ?>📝
                <?php elseif ($tab === 'approved'): ?>✅
                <?php else: ?>❌
                <?php endif; ?>
            </div>
            <p>
                <?php if ($tab === 'pending'): ?>
                    暂无进行中的任务，<a href="tasks.php">去任务市场看看</a>
                <?php elseif ($tab === 'approved'): ?>
                    暂无已完成的任务
                <?php else: ?>
                    没有被驳回的任务
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>任务名称</th>
                        <th>奖励</th>
                        <th>提交时间</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filtered as $o): ?>
                    <tr>
                        <td><?= htmlspecialchars($o['task_title'] ?? '未知任务') ?></td>
                        <td><strong>¥<?= number_format($o['reward'], 2) ?></strong></td>
                        <td><?= htmlspecialchars($o['submitted_at'] ?? '-') ?></td>
                        <td>
                            <?php if ($o['status'] === 'pending'): ?>
                                <span class="status-badge status-pending">进行中</span>
                            <?php elseif ($o['status'] === 'approved'): ?>
                                <span class="status-badge status-approved">已完成</span>
                            <?php elseif ($o['status'] === 'rejected'): ?>
                                <span class="status-badge status-rejected">已驳回</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($o['status'] === 'pending'): ?>
                                <?php if (empty($o['screenshot'])): ?>
                                    <a href="submit.php?order_id=<?= $o['id'] ?>" class="btn btn-primary btn-sm">去提交</a>
                                <?php else: ?>
                                    <span style="font-size:13px;color:var(--text-secondary);">已提交，等待审核</span>
                                <?php endif; ?>
                            <?php elseif ($o['status'] === 'approved'): ?>
                                <span style="font-size:13px;color:var(--success);">已完成 ✓</span>
                            <?php elseif ($o['status'] === 'rejected'): ?>
                                <span style="font-size:13px;color:var(--text-secondary);">原因：<?= htmlspecialchars(mb_substr($o['note'] ?? '无', 0, 50)) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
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
