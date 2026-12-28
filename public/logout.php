<?php
require __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_origin();
    $_SESSION = [];
    session_destroy();
}
header('Location: /');
exit;