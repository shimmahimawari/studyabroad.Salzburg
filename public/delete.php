<?php
require __DIR__ . '/../src/auth.php';
require_login();
require __DIR__ . '/../src/db.php';

// ボタンから送られたとき（POST）だけ削除する
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([(int) ($_POST['id'] ?? 0)]);
}

header('Location: /');
exit;