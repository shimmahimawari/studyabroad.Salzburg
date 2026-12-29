<?php
require __DIR__ . '/../src/auth.php';
require_login();
require __DIR__ . '/../src/db.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM countries WHERE id = ?')->execute([(int) $_POST['delete_id']]);
        header('Location: /country.php');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    if ($name === '' || !preg_match('/^[A-Z]{2}$/', $code)) {
        $error = '国名と、アルファベット2文字の国コードを入力してください';
    } else {
        try {
            $pdo->prepare('INSERT INTO countries (name, code) VALUES (?, ?)')->execute([$name, $code]);
            header('Location: /#countries');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $error = 'その国コードはもう登録されています';
        }
    }
}

$countries = $pdo->query('SELECT * FROM countries ORDER BY id')->fetchAll();
$hideNav = true;
require __DIR__ . '/../src/header.php';
?>
<main class="w-[89%] max-w-md mx-auto bg-cream min-h-screen px-6 pt-4 pb-10">
  <a href="/#countries" aria-label="戻る" class="text-4xl">←</a>
  <h1 class="font-display text-4xl text-center my-6">Add Country</h1>
  <p class="text-red-600 mb-4"><?= h($error) ?></p>

  <form method="post" class="space-y-4">
    <input type="text" name="name" maxlength="50" placeholder="国名（例：Hungary）" required class="w-full border rounded-full px-4 py-2">
    <input type="text" name="code" maxlength="2" placeholder="国コード（例：HU）" required class="w-full border rounded-full px-4 py-2">
    <button type="submit" class="block mx-auto bg-brown text-white font-display px-8 py-2">Add</button>
  </form>

  <ul class="mt-10 space-y-2">
    <?php foreach ($countries as $c): ?>
      <li class="flex justify-between border-b py-2">
        <?= h($c['name']) ?>
        <form method="post" onsubmit="return confirm('削除しますか？')">
          <input type="hidden" name="delete_id" value="<?= (int) $c['id'] ?>">
          <button type="submit" class="text-red-600">削除</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</main>
</body>
</html>