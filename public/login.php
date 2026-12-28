<?php
require __DIR__ . '/../src/auth.php';
check_origin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['username'] ?? '') === getenv('ADMIN_USER')
        && password_verify((string) ($_POST['password'] ?? ''), (string) getenv('ADMIN_PASSWORD_HASH'))) {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        header('Location: /');
        exit;
    }
    sleep(1);
    $error = 'ユーザー名かパスワードが違います';
}

$hideNav = true;
require __DIR__ . '/../src/header.php';
?>
<main class="max-w-sm mx-auto px-6 pt-24">
  <h1 class="font-display text-4xl text-center mb-8">Login</h1>
  <p class="text-red-600 mb-4"><?= $error ?></p>
  <form method="post" class="space-y-4">
    <input type="text" name="username" placeholder="ユーザー名" required class="w-full bg-white border rounded-full px-4 py-2">
    <input type="password" name="password" placeholder="パスワード" required class="w-full bg-white border rounded-full px-4 py-2">
    <button type="submit" class="block mx-auto bg-brown text-white px-8 py-2">ログイン</button>
  </form>
</main>
</body>
</html>