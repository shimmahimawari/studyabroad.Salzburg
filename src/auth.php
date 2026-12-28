<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

function is_logged_in(): bool {
    return !empty($_SESSION['logged_in']);
}

// 他のサイトから送られたPOSTを防ぐ
function check_origin(): void {
    $origin = preg_replace('#^https?://#', '', $_SERVER['HTTP_ORIGIN'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $origin !== $_SERVER['HTTP_HOST']) {
        http_response_code(403);
        exit('不正なリクエストです');
    }
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
    check_origin();
}