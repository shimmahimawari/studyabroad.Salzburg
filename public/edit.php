<?php
require __DIR__ . '/../src/db.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// URLにidがあれば編集、なければ新規作成
$id = (int) ($_GET['id'] ?? 0);
$post = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post) {
        http_response_code(404);
        exit('投稿が見つかりません');
    }
}

$types = ['diary' => 'Diary', 'article' => 'Article', 'travel' => 'Trip'];
$error = '';
$type = $_POST['type'] ?? $post['type'] ?? $_GET['type'] ?? 'diary';
$title = trim($_POST['title'] ?? $post['title'] ?? '');
$body = trim($_POST['body'] ?? $post['body'] ?? '');
$date = $_POST['post_date'] ?? $post['post_date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($types[$type]) || $title === '' || $body === '' || $date === '') {
        $error = 'すべての項目を入力してください';
    } elseif ($id) {
        $stmt = $pdo->prepare('UPDATE posts SET type = ?, title = ?, body = ?, post_date = ? WHERE id = ?');
        $stmt->execute([$type, $title, $body, $date, $id]);
        header("Location: /post.php?id={$id}");
        exit;
    } else {
        $stmt = $pdo->prepare('INSERT INTO posts (type, title, body, post_date) VALUES (?, ?, ?, ?)');
        $stmt->execute([$type, $title, $body, $date]);
        header('Location: /');
        exit;
    }
}

require __DIR__ . '/../src/header.php';
?>
<main class="w-[70%] mx-auto mt-12 bg-cream min-h-[calc(100vh-1rem)] px-6 sm:px-12 pt-4 pb-28">
  <a href="/" aria-label="戻る" class="text-4xl">×</a>
  <p class="text-red-600"><?= h($error) ?></p>

  <form id="post-form" method="post" class="space-y-4 mt-8">
    <div class="flex gap-4">
      <?php foreach ($types as $value => $label): ?>
        <label class="cursor-pointer">
          <input type="radio" name="type" value="<?= $value ?>" class="peer sr-only" <?= $type === $value ? 'checked' : '' ?>>
          <span class="block w-20 py-1 text-center border-y font-display text-lg peer-checked:bg-brown peer-checked:text-white"><?= $label ?></span>
        </label>
      <?php endforeach; ?>
    </div>

    <label class="block font-display text-lg">Date
      <input type="date" name="post_date" value="<?= h($date) ?>" required class="block w-full border rounded-full px-4 py-1 font-sans text-base">
    </label>
    <label class="block font-display text-lg">Title
      <input type="text" name="title" value="<?= h($title) ?>" maxlength="100" required class="block w-full border rounded-full px-4 py-1 font-sans text-base">
    </label>

    <div id="editor" contenteditable="true" role="textbox" aria-label="本文"
         class="min-h-80 border rounded-3xl p-4 whitespace-pre-wrap"><?= h($body) ?></div>
    <input type="hidden" name="body" id="body">

    <div class="text-right">
      <button type="submit" class="bg-brown text-white font-display text-lg px-4 py-2">Post</button>
    </div>
  </form>
</main>

<div id="toolbar" class="fixed bottom-12 inset-x-0 z-10 bg-beige border-t p-2 text-center">  <label class="inline-block cursor-pointer px-4 py-1">📷 写真を追加
    <input id="photo" type="file" accept="image/*" class="hidden">
  </label>
</div>

<script>
const editor = document.getElementById('editor');
let savedRange = null;

// カーソルの位置を覚えておく
document.addEventListener('selectionchange', () => {
  const selection = window.getSelection();
  if (selection.rangeCount && editor.contains(selection.anchorNode)) {
    savedRange = selection.getRangeAt(0).cloneRange();
  }
});

// カーソルの位置に写真を入れる
document.getElementById('photo').addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (!file) return;

  const img = document.createElement('img');
  img.src = URL.createObjectURL(file);
  img.className = 'block max-w-full my-3 rounded-lg';
  const br = document.createElement('br');

  if (savedRange) {
    savedRange.deleteContents();
    savedRange.insertNode(br);
    savedRange.insertNode(img);
  } else {
    editor.append(img, br);
  }

  const range = document.createRange();
  range.setStartAfter(br);
  range.collapse(true);
  editor.focus();
  window.getSelection().removeAllRanges();
  window.getSelection().addRange(range);
  e.target.value = '';
});

// 送信前に本文の文字を取り出す
document.getElementById('post-form').addEventListener('submit', () => {
  document.getElementById('body').value = editor.innerText;
});

// スマホのキーボードの上に写真ボタンを出す
const viewport = window.visualViewport;
if (viewport) {
  const moveToolbar = () => {
    const gap = window.innerHeight - viewport.height - viewport.offsetTop;
    document.getElementById('toolbar').style.bottom = gap > 100 ? `${gap}px` : '';
  };
  viewport.addEventListener('resize', moveToolbar);
  viewport.addEventListener('scroll', moveToolbar);
}
</script>
<footer class="fixed bottom-0 inset-x-0 z-20 h-12 bg-brown text-white text-sm flex items-center justify-center">© Hima</footer>
</body>
</html>