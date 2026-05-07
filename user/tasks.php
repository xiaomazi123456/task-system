<?php
require_once __DIR__ . '/../functions.php';
require_login();

$user = get_logged_user();
$type_filter = $_GET['type'] ?? '';
$now = now();

// 获取所有 active 任务
$all_tasks = load_json(TASKS_FILE);
$tasks = [];
foreach ($all_tasks as $t) {
    if ($t['status'] !== 'active') continue;

    // 检查是否过期
    if (!empty($t['deadline']) && $t['deadline'] < today()) continue;

    // 类型筛选
    if ($type_filter !== '' && $t['type'] !== $type_filter) continue;

    $tasks[] = $t;
}

$task_types = get_task_types();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>任务市场 - 任务接单系统</title>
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
    <h1 class="page-title">任务市场</h1>
    <p class="page-desc">浏览并选择你感兴趣的任务，完成后获得奖励</p>

    <?php show_message(); ?>

    <!-- 筛选栏 -->
    <div class="filter-bar">
        <form method="get" style="display:flex;gap:10px;align-items:center;">
            <label style="font-size:14px;font-weight:500;">任务类型：</label>
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">全部</option>
                <?php foreach ($task_types as $tt): ?>
                    <option value="<?= htmlspecialchars($tt) ?>" <?= $type_filter === $tt ? 'selected' : '' ?>>
                        <?= htmlspecialchars($tt) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (empty($tasks)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>暂无可用任务</p>
        </div>
    <?php else: ?>
        <div class="task-grid">
            <?php foreach ($tasks as $t):
                $taken = has_taken_task($user['id'], $t['id']);
                $remaining = $t['max_times'] - count_user_orders($t['id']); // approximate via orders count
                $orders = load_json(ORDERS_FILE);
                $taken_count = 0;
                foreach ($orders as $o) {
                    if ($o['task_id'] == $t['id'] && $o['status'] !== 'rejected') {
                        $taken_count++;
                    }
                }
                $remaining = max(0, $t['max_times'] - $taken_count);
            ?>
            <div class="task-card">
                <div class="task-title"><?= htmlspecialchars($t['title']) ?></div>
                <div class="task-meta">
                    <span class="tag tag-primary"><?= htmlspecialchars($t['type']) ?></span>
                    <?php if ($taken): ?>
                        <span class="tag tag-success">已领取</span>
                    <?php endif; ?>
                </div>
                <div class="task-reward">¥<?= number_format($t['reward'], 2) ?></div>
                <div class="task-meta">
                    <span>截止：<?= htmlspecialchars($t['deadline'] ?? '不限') ?></span>
                    <span>剩余：<?= $remaining ?> 次</span>
                </div>
                <div class="task-footer">
                    <a href="detail.php?task_id=<?= $t['id'] ?>" class="btn btn-primary btn-sm">查看详情</a>
                </div>
            </div>
            <?php endforeach; ?>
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
