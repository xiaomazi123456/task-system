<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$task_types = get_task_types();
$tasks = load_json(TASKS_FILE);

// 处理删除
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $tasks = array_values(array_filter($tasks, function ($t) use ($id) {
        return $t['id'] !== $id;
    }));
    save_json(TASKS_FILE, $tasks);
    set_message('任务已删除', 'success');
    header('Location: tasks.php');
    exit;
}

// 处理上架/下架
if (isset($_GET['action']) && in_array($_GET['action'], ['activate', 'deactivate']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $new_status = $_GET['action'] === 'activate' ? 'active' : 'inactive';
    foreach ($tasks as &$t) {
        if ($t['id'] === $id) {
            $t['status'] = $new_status;
            break;
        }
    }
    unset($t);
    save_json(TASKS_FILE, $tasks);
    set_message('任务状态已更新', 'success');
    header('Location: tasks.php');
    exit;
}

// 处理新增/编辑提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edit_id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type'] ?? '';
    $reward = floatval($_POST['reward'] ?? 0);
    $max_times = intval($_POST['max_times'] ?? 1);
    $deadline = $_POST['deadline'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if ($title === '' || $description === '' || $type === '' || $reward <= 0 || $deadline === '') {
        set_message('请填写所有必填字段', 'error');
    } else {
        // 处理图片上传
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = handle_upload('image');
            if ($upload['success']) {
                $image = $upload['filename'];
            } else {
                set_message($upload['msg'], 'error');
                $image_error = true;
            }
        } elseif ($edit_id > 0) {
            // 编辑时保留原图
            foreach ($tasks as $t) {
                if ($t['id'] === $edit_id && !empty($t['image'])) {
                    $image = $t['image'];
                    break;
                }
            }
        }

        if (empty($image_error)) {
            if ($edit_id > 0) {
                // 编辑
                foreach ($tasks as &$t) {
                    if ($t['id'] === $edit_id) {
                        $t['title'] = $title;
                        $t['description'] = $description;
                        $t['type'] = $type;
                        $t['reward'] = $reward;
                        $t['max_times'] = $max_times;
                        $t['deadline'] = $deadline;
                        $t['status'] = $status;
                        if ($image !== '') {
                            $t['image'] = $image;
                        }
                        break;
                    }
                }
                unset($t);
                save_json(TASKS_FILE, $tasks);
                set_message('任务已更新', 'success');
            } else {
                // 新增
                $new_task = [
                    'id' => get_next_id($tasks),
                    'title' => $title,
                    'description' => $description,
                    'image' => $image,
                    'type' => $type,
                    'reward' => $reward,
                    'max_times' => $max_times,
                    'deadline' => $deadline,
                    'status' => $status,
                    'created_at' => now(),
                    'created_by' => 'admin'
                ];
                $tasks[] = $new_task;
                save_json(TASKS_FILE, $tasks);
                set_message('任务已创建', 'success');
            }
            header('Location: tasks.php');
            exit;
        }
    }
}

// 筛选
$filter = $_GET['filter'] ?? 'all';
if ($filter === 'active') {
    $filtered = array_values(array_filter($tasks, fn($t) => $t['status'] === 'active'));
} elseif ($filter === 'inactive') {
    $filtered = array_values(array_filter($tasks, fn($t) => $t['status'] === 'inactive'));
} else {
    $filtered = $tasks;
}
// 按创建时间倒序
usort($filtered, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

// 编辑模式
$edit_task = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    foreach ($tasks as $t) {
        if ($t['id'] === $edit_id) {
            $edit_task = $t;
            break;
        }
    }
}
$is_form = isset($_GET['action']) && in_array($_GET['action'], ['add', 'edit']);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>后台 - 任务管理</title>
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
.task-form-wrap { max-width: 600px; margin-bottom: 30px; }
</style>
</head>
<body>
<div class="admin-header"><span style="font-weight:700;font-size:18px;">⚙ 任务管理后台</span><a href="login.php?action=logout">退出</a></div>
<div class="admin-layout">
  <div class="admin-sidebar">
    <a href="index.php" data-icon="📊">概览</a>
    <a href="tasks.php" data-icon="📝" class="active">任务管理</a>
    <a href="users.php" data-icon="👥">用户管理</a>
    <a href="reviews.php" data-icon="✅">审核管理</a>
    <a href="withdrawals.php" data-icon="💰">提现管理</a>
    <a href="settings.php" data-icon="⚙">系统设置</a>
  </div>
  <div class="admin-content">
    <?php show_message(); ?>

    <?php if ($is_form): ?>
        <h2 class="page-title" style="margin-top:0;"><?= $edit_task ? '编辑任务' : '新增任务' ?></h2>
        <div class="task-form-wrap">
            <form method="post" enctype="multipart/form-data" class="card">
                <?php if ($edit_task): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_task['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="title">任务标题</label>
                    <input type="text" id="title" name="title" class="form-input" required value="<?= htmlspecialchars($edit_task['title'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="description">任务描述</label>
                    <textarea id="description" name="description" class="form-textarea" required><?= htmlspecialchars($edit_task['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="type">任务类型</label>
                    <select id="type" name="type" class="form-select">
                        <?php foreach ($task_types as $tt): ?>
                            <option value="<?= htmlspecialchars($tt) ?>" <?= ($edit_task['type'] ?? '') === $tt ? 'selected' : '' ?>><?= htmlspecialchars($tt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="reward">奖励金额</label>
                    <input type="number" id="reward" name="reward" class="form-input" step="0.01" min="0" required value="<?= htmlspecialchars($edit_task['reward'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="max_times">最大接单次数</label>
                    <input type="number" id="max_times" name="max_times" class="form-input" min="1" value="<?= htmlspecialchars($edit_task['max_times'] ?? '1') ?>">
                    <div class="form-hint">每个用户最多可接此任务的次数</div>
                </div>

                <div class="form-group">
                    <label for="deadline">截止日期</label>
                    <input type="date" id="deadline" name="deadline" class="form-input" required value="<?= htmlspecialchars($edit_task['deadline'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="status">状态</label>
                    <select id="status" name="status" class="form-select">
                        <option value="active" <?= ($edit_task['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>上架</option>
                        <option value="inactive" <?= ($edit_task['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>下架</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="image">任务图片（可选）</label>
                    <input type="file" id="image" name="image" class="form-input" accept="image/*">
                    <?php if (!empty($edit_task['image'])): ?>
                        <div class="form-hint">当前图片：<a href="<?= upload_url($edit_task['image']) ?>" target="_blank">查看</a>（上传新图将替换旧图）</div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="submit" class="btn btn-primary"><?= $edit_task ? '保存修改' : '创建任务' ?></button>
                    <a href="tasks.php" class="btn btn-outline">取消</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <h2 class="page-title" style="margin-top:0;">任务管理</h2>

        <div class="filter-bar">
            <a href="tasks.php?action=add" class="btn btn-primary btn-sm">+ 新增任务</a>
            <a href="tasks.php?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">全部</a>
            <a href="tasks.php?filter=active" class="btn btn-sm <?= $filter === 'active' ? 'btn-primary' : 'btn-outline' ?>">活跃</a>
            <a href="tasks.php?filter=inactive" class="btn btn-sm <?= $filter === 'inactive' ? 'btn-primary' : 'btn-outline' ?>">已下架</a>
        </div>

        <?php if (empty($filtered)): ?>
            <div class="empty-state"><div class="empty-icon">📋</div><p>暂无任务</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>标题</th>
                            <th>类型</th>
                            <th>奖励</th>
                            <th>最大次数</th>
                            <th>有效期</th>
                            <th>状态</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= htmlspecialchars($t['title']) ?></td>
                            <td><?= htmlspecialchars($t['type']) ?></td>
                            <td><?= htmlspecialchars($t['reward']) ?></td>
                            <td><?= htmlspecialchars($t['max_times']) ?></td>
                            <td><?= htmlspecialchars($t['deadline']) ?></td>
                            <td><span class="status-badge status-<?= $t['status'] ?>"><?= $t['status'] === 'active' ? '上架' : '已下架' ?></span></td>
                            <td>
                                <a href="tasks.php?action=edit&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline">编辑</a>
                                <?php if ($t['status'] === 'active'): ?>
                                    <a href="tasks.php?action=deactivate&id=<?= $t['id'] ?>" class="btn btn-sm btn-warning" onclick="return confirm('确定下架该任务？')">下架</a>
                                <?php else: ?>
                                    <a href="tasks.php?action=activate&id=<?= $t['id'] ?>" class="btn btn-sm btn-success">上架</a>
                                <?php endif; ?>
                                <a href="tasks.php?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除该任务？此操作不可恢复。')">删除</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
