<?php
require_once __DIR__ . '/../functions.php';
require_login();

$user = get_logged_user();
$task_id = intval($_GET['task_id'] ?? 0);

$tasks = load_json(TASKS_FILE);
$task = null;
foreach ($tasks as $t) {
    if ($t['id'] === $task_id) {
        $task = $t;
        break;
    }
}

if (!$task) {
    set_message('任务不存在', 'error');
    header('Location: tasks.php');
    exit;
}

// 检查是否已过期
$is_expired = !empty($task['deadline']) && $task['deadline'] < today();

// 检查是否已领取（未驳回）
$already_taken = has_taken_task($user['id'], $task_id);

// 剩余次数
$orders = load_json(ORDERS_FILE);
$taken_count = 0;
foreach ($orders as $o) {
    if ($o['task_id'] == $task_id && $o['status'] !== 'rejected') {
        $taken_count++;
    }
}
$remaining = max(0, $task['max_times'] - $taken_count);

$can_take = !$is_expired && !$already_taken && $remaining > 0 && $task['status'] === 'active';

// 接单处理
if (isset($_GET['action']) && $_GET['action'] === 'take') {
    if (!$can_take) {
        set_message('该任务当前不可接单', 'error');
    } else {
        $new_order = [
            'id' => get_next_id($orders),
            'task_id' => $task['id'],
            'user_id' => $user['id'],
            'username' => $user['username'],
            'status' => 'pending',
            'screenshot' => '',
            'note' => '',
            'submitted_at' => now(),
            'reviewed_at' => '',
            'reward' => $task['reward'],
            'task_title' => $task['title'],
        ];
        $orders[] = $new_order;
        save_json(ORDERS_FILE, $orders);

        update_user_stats($user['id']);

        set_message('接单成功！请尽快完成任务并提交', 'success');
        header('Location: mytasks.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($task['title']) ?> - 任务详情</title>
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
    <?php show_message(); ?>

    <div class="detail-grid">
        <div class="detail-main">
            <div class="card">
                <h1 class="page-title" style="margin-top:0;"><?= htmlspecialchars($task['title']) ?></h1>

                <div class="task-meta" style="margin-bottom:16px;">
                    <span class="tag tag-primary"><?= htmlspecialchars($task['type']) ?></span>
                    <?php if ($task['status'] === 'active'): ?>
                        <span class="tag tag-success">进行中</span>
                    <?php else: ?>
                        <span class="tag tag-danger">已下架</span>
                    <?php endif; ?>
                    <?php if ($already_taken): ?>
                        <span class="tag tag-success" style="background:var(--success-bg);color:var(--success);">已领取</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($task['image'])): ?>
                    <div style="margin-bottom:16px;">
                        <img src="<?= upload_url($task['image']) ?>" alt="任务配图" style="max-width:100%;border-radius:var(--radius-sm);border:1px solid var(--border);">
                    </div>
                <?php endif; ?>

                <div style="font-size:14px;line-height:1.8;color:var(--text);white-space:pre-wrap;">
                    <?= nl2br(htmlspecialchars($task['description'])) ?>
                </div>
            </div>
        </div>

        <div class="detail-sidebar">
            <div class="card">
                <div style="font-size:14px;color:var(--text-secondary);margin-bottom:8px;">任务奖励</div>
                <div style="font-size:32px;font-weight:700;color:var(--primary);margin-bottom:16px;">¥<?= number_format($task['reward'], 2) ?></div>

                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:6px;">
                    📅 截止日期：<?= htmlspecialchars($task['deadline'] ?? '不限') ?>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:6px;">
                    👤 每人可接：<?= $task['max_times'] ?> 次
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:6px;">
                    📊 剩余次数：<?= $remaining ?> 次
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:16px;">
                    📅 发布时间：<?= htmlspecialchars($task['created_at'] ?? '未知') ?>
                </div>

                <?php if ($already_taken): ?>
                    <div class="msg msg-success" style="margin-bottom:12px;">你已领取该任务</div>
                    <a href="mytasks.php" class="btn btn-primary btn-block">查看我的任务</a>
                <?php elseif ($is_expired): ?>
                    <div class="msg msg-error" style="margin-bottom:12px;">该任务已截止</div>
                <?php elseif ($remaining <= 0): ?>
                    <div class="msg msg-error" style="margin-bottom:12px;">该任务名额已满</div>
                <?php elseif ($task['status'] !== 'active'): ?>
                    <div class="msg msg-error" style="margin-bottom:12px;">该任务已下架</div>
                <?php else: ?>
                    <a href="detail.php?task_id=<?= $task['id'] ?>&action=take" class="btn btn-primary btn-block" style="font-size:16px;padding:12px 0;">立即接单</a>
                <?php endif; ?>

                <p style="text-align:center;margin-top:12px;font-size:13px;color:var(--text-secondary);">
                    <a href="tasks.php">← 返回任务市场</a>
                </p>
            </div>
        </div>
    </div>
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
