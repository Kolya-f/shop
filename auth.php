<?php
if (session_status() === PHP_SESSION_NONE) session_start();
const USERS_FILE = __DIR__ . '/data/users.php';

function load_users() {
    return file_exists(USERS_FILE) ? require USERS_FILE : [];
}

function save_users($users) {
    file_put_contents(USERS_FILE, '<?php return ' . var_export($users, true) . ';', LOCK_EX);
    if (function_exists('opcache_invalidate')) opcache_invalidate(USERS_FILE, true);
}

function is_admin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_admin() {
    if (!is_admin()) {
        http_response_code(403);
        exit('Доступ тільки для адміністратора. <a href="account.php">Увійти</a>');
    }
}
