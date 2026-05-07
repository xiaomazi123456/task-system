<?php
/**
 * ============================================
 * 任务发布接单结算系统 - 公共函数库
 * ============================================
 */

require_once __DIR__ . '/config.php';

// =============================================
// JSON 数据读写（带文件锁，防并发冲突）
// =============================================

/**
 * 读取 JSON 文件并解析为数组
 */
function load_json($file) {
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

/**
 * 保存数组到 JSON 文件（独占锁写入）
 */
function save_json($file, $data) {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    file_put_contents($file, $json, LOCK_EX);
}

/**
 * 获取下一个可用 ID
 */
function get_next_id($data) {
    if (empty($data)) return 1;
    $ids = array_column($data, 'id');
    return max($ids) + 1;
}

/**
 * 获取当前时间字符串
 */
function now() {
    return date('Y-m-d H:i:s');
}

/**
 * 获取当前日期
 */
function today() {
    return date('Y-m-d');
}

// =============================================
// 用户认证
// =============================================

/**
 * 检查用户是否已登录，未登录则跳转
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /task-system/user/login.php');
        exit;
    }
}

/**
 * 获取当前登录用户信息
 */
function get_logged_user() {
    if (!isset($_SESSION['user_id'])) return null;
    $users = load_json(USERS_FILE);
    foreach ($users as $u) {
        if ($u['id'] == $_SESSION['user_id']) {
            return $u;
        }
    }
    return null;
}

// =============================================
// 管理员认证
// =============================================

/**
 * 检查管理员是否已登录
 */
function require_admin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: /task-system/admin/login.php');
        exit;
    }
}

/**
 * 验证管理员密码
 */
function verify_admin($password) {
    $settings = load_json(SETTINGS_FILE);
    return password_verify($password, $settings['admin_password_hash']);
}

/**
 * 修改管理员密码
 */
function change_admin_password($new_password) {
    $settings = load_json(SETTINGS_FILE);
    $settings['admin_password_hash'] = password_hash($new_password, PASSWORD_BCRYPT);
    save_json(SETTINGS_FILE, $settings);
}

// =============================================
// 消息提示
// =============================================

function set_message($msg, $type = 'success') {
    $_SESSION['message'] = ['text' => $msg, 'type' => $type];
}

function get_message() {
    if (isset($_SESSION['message'])) {
        $msg = $_SESSION['message'];
        unset($_SESSION['message']);
        return $msg;
    }
    return null;
}

function show_message() {
    $msg = get_message();
    if ($msg) {
        $cls = $msg['type'] === 'success' ? 'msg-success' : 'msg-error';
        echo '<div class="msg ' . $cls . '">' . htmlspecialchars($msg['text']) . '</div>';
    }
}

// =============================================
// 文件上传
// =============================================

/**
 * 处理截图上传，返回保存文件名
 */
function handle_upload($file_input_name) {
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'msg' => '上传失败，请重试'];
    }

    $file = $_FILES[$file_input_name];

    // 检查大小
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'msg' => '文件过大，最大支持 2MB'];
    }

    // 检查扩展名
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'msg' => '仅支持 jpg/png/gif/webp 格式'];
    }

    // 生成唯一文件名
    $filename = uniqid('upload_') . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => true, 'filename' => $filename];
    }

    return ['success' => false, 'msg' => '文件保存失败'];
}

/**
 * 获取上传文件的 URL 路径
 */
function upload_url($filename) {
    if (empty($filename)) return '';
    return '/task-system/uploads/' . $filename;
}

// =============================================
// 任务相关
// =============================================

/**
 * 获取任务类型列表
 */
function get_task_types() {
    $settings = load_json(SETTINGS_FILE);
    return $settings['task_types'] ?? ['点赞', '关注', '投票'];
}

/**
 * 获取后台自定义颜色配置
 */
function get_admin_colors() {
    $settings = load_json(SETTINGS_FILE);
    $colors = $settings['admin_colors'] ?? [];
    return [
        'sidebar_bg' => $colors['sidebar_bg'] ?? '#0f172a',
        'sidebar_text' => $colors['sidebar_text'] ?? '#cbd5e1',
        'sidebar_text_hover' => $colors['sidebar_text_hover'] ?? '#ffffff',
        'header_bg' => $colors['header_bg'] ?? '#0f172a',
        'header_text' => $colors['header_text'] ?? '#cbd5e1',
    ];
}

/**
 * 生成后台自定义样式的 <style> 标签
 */
function admin_css_vars() {
    $c = get_admin_colors();
    return '<style>
.admin-sidebar { background: ' . $c['sidebar_bg'] . ' !important; }
.admin-sidebar a { color: ' . $c['sidebar_text'] . ' !important; }
.admin-sidebar a:hover, .admin-sidebar a.active { color: ' . $c['sidebar_text_hover'] . ' !important; }
.admin-header { background: ' . $c['header_bg'] . ' !important; }
.admin-header span { color: #fff; }
.admin-header a { color: ' . $c['header_text'] . ' !important; }
</style>';
}

/**
 * 保存后台自定义颜色
 */
function save_admin_colors($colors) {
    $settings = load_json(SETTINGS_FILE);
    $settings['admin_colors'] = $colors;
    save_json(SETTINGS_FILE, $settings);
}

/**
 * 检查用户是否已领取某任务
 */
function has_taken_task($user_id, $task_id) {
    $orders = load_json(ORDERS_FILE);
    foreach ($orders as $o) {
        if ($o['user_id'] == $user_id && $o['task_id'] == $task_id && $o['status'] !== 'rejected') {
            return true;
        }
    }
    return false;
}

/**
 * 统计用户的接单数量
 */
function count_user_orders($user_id, $status = null) {
    $orders = load_json(ORDERS_FILE);
    $count = 0;
    foreach ($orders as $o) {
        if ($o['user_id'] == $user_id) {
            if ($status === null || $o['status'] === $status) {
                $count++;
            }
        }
    }
    return $count;
}

/**
 * 统计用户已完成订单的总奖励
 */
function sum_user_rewards($user_id) {
    $orders = load_json(ORDERS_FILE);
    $total = 0;
    foreach ($orders as $o) {
        if ($o['user_id'] == $user_id && $o['status'] === 'approved') {
            $total += floatval($o['reward']);
        }
    }
    return $total;
}

/**
 * 更新用户统计数据（余额、接单数）
 */
function update_user_stats($user_id) {
    $users = load_json(USERS_FILE);
    foreach ($users as &$u) {
        if ($u['id'] == $user_id) {
            $adjustment = floatval($u['admin_adjustment'] ?? 0);
            $u['balance'] = sum_user_rewards($user_id) + $adjustment;
            $u['total_orders'] = count_user_orders($user_id);
            $u['completed_orders'] = count_user_orders($user_id, 'approved');
            break;
        }
    }
    unset($u);
    save_json(USERS_FILE, $users);
}

// =============================================
// 统计概览
// =============================================

function count_users() {
    return count(load_json(USERS_FILE));
}

function count_tasks($status = null) {
    $tasks = load_json(TASKS_FILE);
    if ($status === null) return count($tasks);
    $count = 0;
    foreach ($tasks as $t) {
        if ($t['status'] === $status) $count++;
    }
    return $count;
}

function count_orders($status = null) {
    $orders = load_json(ORDERS_FILE);
    if ($status === null) return count($orders);
    $count = 0;
    foreach ($orders as $o) {
        if ($o['status'] === $status) $count++;
    }
    return $count;
}

// =============================================
// 提现相关
// =============================================

/**
 * 提交提现申请
 */
function create_withdrawal($user_id, $username, $alipay_name, $alipay_account, $amount) {
    $withdrawals = load_json(WITHDRAWALS_FILE);
    $w = [
        'id' => get_next_id($withdrawals),
        'user_id' => $user_id,
        'username' => $username,
        'alipay_name' => $alipay_name,
        'alipay_account' => $alipay_account,
        'amount' => floatval($amount),
        'status' => 'pending',
        'created_at' => now(),
        'reviewed_at' => ''
    ];
    $withdrawals[] = $w;
    save_json(WITHDRAWALS_FILE, $withdrawals);
    return $w;
}

/**
 * 统计用户提现总额（已打款）
 */
function sum_user_withdrawn($user_id) {
    $withdrawals = load_json(WITHDRAWALS_FILE);
    $total = 0;
    foreach ($withdrawals as $w) {
        if ($w['user_id'] == $user_id && $w['status'] === 'paid') {
            $total += floatval($w['amount']);
        }
    }
    return $total;
}

/**
 * 统计用户待处理提现总额
 */
function sum_user_pending_withdrawal($user_id) {
    $withdrawals = load_json(WITHDRAWALS_FILE);
    $total = 0;
    foreach ($withdrawals as $w) {
        if ($w['user_id'] == $user_id && $w['status'] === 'pending') {
            $total += floatval($w['amount']);
        }
    }
    return $total;
}

/**
 * 统计提现数量（按状态）
 */
function count_withdrawals($status = null) {
    $withdrawals = load_json(WITHDRAWALS_FILE);
    if ($status === null) return count($withdrawals);
    $count = 0;
    foreach ($withdrawals as $w) {
        if ($w['status'] === $status) $count++;
    }
    return $count;
}

/**
 * 保存用户支付宝提现信息到用户记录
 */
function save_user_alipay($user_id, $alipay_name, $alipay_account) {
    $users = load_json(USERS_FILE);
    foreach ($users as &$u) {
        if ($u['id'] == $user_id) {
            $u['alipay_name'] = $alipay_name;
            $u['alipay_account'] = $alipay_account;
            break;
        }
    }
    unset($u);
    save_json(USERS_FILE, $users);
}
