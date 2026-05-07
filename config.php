<?php
/**
 * ============================================
 * 任务发布接单结算系统 - 配置文件
 * ============================================
 */

// 错误报告（部署时注释掉下一行）
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 时区
date_default_timezone_set('Asia/Shanghai');

// ---------- 路径配置 ----------
define('DATA_DIR', __DIR__ . '/data');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('USERS_FILE', DATA_DIR . '/users.json');
define('TASKS_FILE', DATA_DIR . '/tasks.json');
define('ORDERS_FILE', DATA_DIR . '/orders.json');
define('SETTINGS_FILE', DATA_DIR . '/settings.json');
define('WITHDRAWALS_FILE', DATA_DIR . '/withdrawals.json');

// ---------- 管理员配置 ----------
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');

// ---------- 上传配置 ----------
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// ---------- 分页 ----------
define('PAGE_SIZE', 12);

// ---------- Session ----------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * 初始化 JSON 数据文件（自动创建）
 */
function init_data_files() {
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0755, true);
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // settings.json
    if (!file_exists(SETTINGS_FILE)) {
        $default_settings = [
            'task_types' => ['点赞', '关注', '投票', '图文任务', '注册任务', '评论'],
            'admin_password_hash' => password_hash(ADMIN_PASSWORD, PASSWORD_BCRYPT),
            'admin_colors' => [
                'sidebar_bg' => '#0f172a',
                'sidebar_text' => '#cbd5e1',
                'sidebar_text_hover' => '#ffffff',
                'header_bg' => '#0f172a',
                'header_text' => '#cbd5e1'
            ]
        ];
        file_put_contents(SETTINGS_FILE, json_encode($default_settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    // users.json
    if (!file_exists(USERS_FILE)) {
        file_put_contents(USERS_FILE, json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    // tasks.json
    if (!file_exists(TASKS_FILE)) {
        file_put_contents(TASKS_FILE, json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    // orders.json
    if (!file_exists(ORDERS_FILE)) {
        file_put_contents(ORDERS_FILE, json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    // withdrawals.json
    if (!file_exists(WITHDRAWALS_FILE)) {
        file_put_contents(WITHDRAWALS_FILE, json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }
}

// 自动初始化
init_data_files();
