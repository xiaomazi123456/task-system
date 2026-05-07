<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$settings = load_json(SETTINGS_FILE);

// 处理任务类型更新
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_task_types'])) {
    $types_raw = trim($_POST['task_types'] ?? '');
    // 支持逗号、换行、中英文逗号分隔
    $types = preg_split('/[\s,，]+/', $types_raw);
    $types = array_values(array_filter(array_map('trim', $types)));
    if (empty($types)) {
        set_message('至少需要一个任务类型', 'error');
    } else {
        $settings['task_types'] = $types;
        save_json(SETTINGS_FILE, $settings);
        set_message('任务类型已更新', 'success');
        header('Location: settings.php');
        exit;
    }
}

// 处理密码修改
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_pwd = $_POST['old_password'] ?? '';
    $new_pwd = $_POST['new_password'] ?? '';
    $confirm_pwd = $_POST['confirm_password'] ?? '';

    if ($old_pwd === '' || $new_pwd === '' || $confirm_pwd === '') {
        set_message('请填写所有密码字段', 'error');
    } elseif (!verify_admin($old_pwd)) {
        set_message('旧密码错误', 'error');
    } elseif ($new_pwd !== $confirm_pwd) {
        set_message('两次输入的新密码不一致', 'error');
    } elseif (strlen($new_pwd) < 6) {
        set_message('新密码长度至少6位', 'error');
    } else {
        change_admin_password($new_pwd);
        set_message('管理员密码已修改', 'success');
        header('Location: settings.php');
        exit;
    }
}

// 处理颜色自定义
$ac = get_admin_colors();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_colors'])) {
    $colors = [
        'sidebar_bg' => $_POST['sidebar_bg'] ?? '#0f172a',
        'sidebar_text' => $_POST['sidebar_text'] ?? '#cbd5e1',
        'sidebar_text_hover' => $_POST['sidebar_text_hover'] ?? '#ffffff',
        'header_bg' => $_POST['header_bg'] ?? '#0f172a',
        'header_text' => $_POST['header_text'] ?? '#cbd5e1',
    ];
    save_admin_colors($colors);
    set_message('后台颜色已更新，刷新页面生效', 'success');
    header('Location: settings.php');
    exit;
}

$task_types_str = implode("\n", $settings['task_types'] ?? []);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 系统设置</title>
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
.settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 768px) { .settings-grid { grid-template-columns: 1fr; } }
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
    <a href="withdrawals.php" data-icon="💰">提现管理</a>
    <a href="settings.php" data-icon="⚙" class="active">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <h2 class="page-title" style="margin-top:0;">系统设置</h2>

    <div class="settings-grid">
        <div class="card">
            <div class="card-title">任务类型管理</div>
            <form method="post">
                <div class="form-group">
                    <label for="task_types">任务类型（每行一个，或以逗号分隔）</label>
                    <textarea id="task_types" name="task_types" class="form-textarea" rows="8"><?= htmlspecialchars($task_types_str) ?></textarea>
                    <div class="form-hint">当前类型会作为任务创建时的类型选项</div>
                </div>
                <button type="submit" name="save_task_types" class="btn btn-primary">保存任务类型</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">修改管理员密码</div>
            <form method="post">
                <div class="form-group">
                    <label for="old_password">旧密码</label>
                    <input type="password" id="old_password" name="old_password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="new_password">新密码（至少6位）</label>
                    <input type="password" id="new_password" name="new_password" class="form-input" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">确认新密码</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" minlength="6" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">修改密码</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">🎨 后台颜色自定义</div>
            <form method="post">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label>侧边栏背景色</label>
                        <input type="color" name="sidebar_bg" class="form-input" style="height:44px;padding:4px;" value="<?= htmlspecialchars($ac['sidebar_bg']) ?>">
                    </div>
                    <div class="form-group">
                        <label>侧边栏文字色</label>
                        <input type="color" name="sidebar_text" class="form-input" style="height:44px;padding:4px;" value="<?= htmlspecialchars($ac['sidebar_text']) ?>">
                    </div>
                    <div class="form-group">
                        <label>侧边栏高亮色</label>
                        <input type="color" name="sidebar_text_hover" class="form-input" style="height:44px;padding:4px;" value="<?= htmlspecialchars($ac['sidebar_text_hover']) ?>">
                    </div>
                    <div class="form-group">
                        <label>顶栏背景色</label>
                        <input type="color" name="header_bg" class="form-input" style="height:44px;padding:4px;" value="<?= htmlspecialchars($ac['header_bg']) ?>">
                    </div>
                    <div class="form-group">
                        <label>顶栏文字色</label>
                        <input type="color" name="header_text" class="form-input" style="height:44px;padding:4px;" value="<?= htmlspecialchars($ac['header_text']) ?>">
                    </div>
                </div>
                <div class="form-hint" style="margin-bottom:12px;">修改后后台所有页面立即生效</div>
                <button type="submit" name="save_colors" class="btn btn-primary">保存颜色设置</button>
            </form>
        </div>
    </div>

  </div>
</div>
</body>
</html>
