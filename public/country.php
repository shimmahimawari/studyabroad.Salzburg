<?php
require __DIR__ . '/../src/auth.php';
require_login();
require __DIR__ . '/../src/db.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 並び順の保存
    if (isset($_POST['order'])) {
        $stmt = $pdo->prepare('UPDATE countries SET sort_order = ? WHERE id = ?');
        foreach ((array) $_POST['order'] as $i => $id) {
            $stmt->execute([(int) $i, (int) $id]);
        }
        exit;
    }

    // 削除
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM countries WHERE id = ?')->execute([(int) $_POST['delete_id']]);
        header('Location: /country.php');
        exit;
    }

    // 追加（一番後ろに入れる）
    $name = trim($_POST['name'] ?? '');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM countries WHERE name = ?');
    $stmt->execute([$name]);

    if ($name === '') {
        $error = '国名を入力してください';
    } elseif ($stmt->fetchColumn() > 0) {
        $error = 'その国はもう登録されています';
    } else {
        $pdo->prepare(
            'INSERT INTO countries (name, sort_order) SELECT ?, COALESCE(MAX(sort_order), 0) + 1 FROM countries'
        )->execute([$name]);
        header('Location: /country.php');
        exit;
    }
}

$countries = $pdo->query('SELECT * FROM countries ORDER BY sort_order, id')->fetchAll();
$hideNav = true;
require __DIR__ . '/../src/header.php';
?>
<main class="w-[89%] max-w-md mx-auto bg-cream min-h-screen px-6 pt-4 pb-10">
  <a href="/#countries" aria-label="戻る" class="text-4xl">←</a>
  <h1 class="font-display text-4xl text-center my-6">Add Country</h1>
  <p class="text-red-600 mb-4"><?= h($error) ?></p>

  <form method="post" class="space-y-4">
    <input type="text" name="name" maxlength="50" placeholder="国名（例：Hungary）" required class="w-full border rounded-full px-4 py-2">
    <button type="submit" class="block mx-auto bg-brown text-white font-display px-8 py-2">Add</button>
  </form>

  <ul id="list" class="mt-10">
    <?php foreach ($countries as $c): ?>
      <li data-id="<?= (int) $c['id'] ?>" class="flex items-center gap-3 border-b py-2 bg-cream">
        <span class="handle cursor-grab touch-none text-2xl px-1">≡</span>
        <span class="dot w-5 h-5 rounded-full"></span>
        <span class="flex-1"><?= h($c['name']) ?></span>
        <form method="post" onsubmit="return confirm('削除しますか？')">
          <input type="hidden" name="delete_id" value="<?= (int) $c['id'] ?>">
          <button type="submit" class="text-red-600">削除</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</main>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script>
const list = document.getElementById('list');
const colors = ['#a84343', '#4456a8', '#3f7a4e', '#a88845'];

// 上から順に色を付ける
function paint() {
  list.querySelectorAll('.dot').forEach((dot, i) => {
    dot.style.backgroundColor = colors[i % colors.length];
  });
}
paint();

new Sortable(list, {
  handle: '.handle',
  animation: 150,
  onEnd: async () => {
    paint();
    const data = new FormData();
    list.querySelectorAll('li').forEach((li) => data.append('order[]', li.dataset.id));
    const response = await fetch('country.php', { method: 'POST', body: data });
    if (!response.ok) alert('並び順を保存できませんでした');
  },
});
</script>
</body>
</html>