<?php
require_once __DIR__ . '/../functions.php';
require_login();

$user = get_logged_user();
$order_id = intval($_GET['order_id'] ?? 0);

$orders = load_json(ORDERS_FILE);
$order = null;
$order_index = -1;
foreach ($orders as $i => $o) {
    if ($o['id'] === $order_id && $o['user_id'] == $user['id']) {
        $order = $o;
        $order_index = $i;
        break;
    }
}

if (!$order) {
    set_message('订单不存在或无权访问', 'error');
    header('Location: mytasks.php');
    exit;
}

if ($order['status'] !== 'pending') {
    set_message('该任务订单状态已变更，不可提交', 'error');
    header('Location: mytasks.php');
    exit;
}

// 获取任务详情以显示要求
$tasks = load_json(TASKS_FILE);
$task = null;
foreach ($tasks as $t) {
    if ($t['id'] == $order['task_id']) {
        $task = $t;
        break;
    }
}

// 已经是已提交状态则跳转
if (!empty($order['screenshot'])) {
    header('Location: mytasks.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = trim($_POST['note'] ?? '');

    // 处理截图上传
    $upload_result = handle_upload('screenshot');
    if (!$upload_result['success']) {
        set_message($upload_result['msg'], 'error');
    } else {
        // 更新 order
        $orders[$order_index]['screenshot'] = $upload_result['filename'];
        $orders[$order_index]['note'] = $note;
        $orders[$order_index]['submitted_at'] = now();
        save_json(ORDERS_FILE, $orders);

        set_message('提交成功，请等待管理员审核', 'success');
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
<title>提交任务 - 任务接单系统</title>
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
<main class="container" style="max-width:640px;">
    <h1 class="page-title">提交任务</h1>

    <?php show_message(); ?>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-title"><?= htmlspecialchars($order['task_title']) ?></div>
        <?php if ($task): ?>
            <div style="font-size:14px;color:var(--text-secondary);margin-bottom:12px;white-space:pre-wrap;">
                <strong>任务要求：</strong><br>
                <?= nl2br(htmlspecialchars($task['description'])) ?>
            </div>
            <div style="font-size:14px;color:var(--text-secondary);">
                <strong>奖励：</strong> ¥<?= number_format($order['reward'], 2) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="screenshot">提交截图（任务完成证明）</label>
                <input type="file" id="screenshot" name="screenshot" class="form-input" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <div class="form-hint">支持 jpg、png、gif、webp 格式，最大 2MB</div>
            </div>
            <div class="form-group">
                <label for="note">备注说明（可选）</label>
                <textarea id="note" name="note" class="form-textarea" placeholder="可填写补充说明，如完成截图中的账号信息等"><?= htmlspecialchars($order['note'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">提交审核</button>
        </form>
    </div>

    <p style="text-align:center;margin-top:16px;">
        <a href="mytasks.php">← 返回我的任务</a>
    </p>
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
