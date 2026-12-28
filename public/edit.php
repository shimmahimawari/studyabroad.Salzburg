<?php
require __DIR__ . '/../src/auth.php';
require_login();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/body.php';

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
    // 本文の1枚目の写真をカード用にする
    preg_match('#\[img:(uploadimages/[a-f0-9]{16}\.(?:jpg|png|webp))[|\]]#', $body, $m);
    $image = $m[1] ?? null;
    // 前の方法で保存した写真は残す
    if (!$image && $post && $post['image'] && !str_contains($post['body'], $post['image'])) {
        $image = $post['image'];
    }

    if (!isset($types[$type]) || $title === '' || $body === '' || $date === '') {
        $error = 'すべての項目を入力してください';
    } elseif ($id) {
        $stmt = $pdo->prepare('UPDATE posts SET type = ?, title = ?, body = ?, image = ?, post_date = ? WHERE id = ?');
        $stmt->execute([$type, $title, $body, $image, $date, $id]);
        header("Location: /post.php?id={$id}");
        exit;
    } else {
        $stmt = $pdo->prepare('INSERT INTO posts (type, title, body, image, post_date) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$type, $title, $body, $image, $date]);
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

    <div class="relative">
      <div id="editor" contenteditable="true" role="textbox" aria-label="本文"
           class="min-h-80 border rounded-3xl p-4 pb-16 whitespace-pre-wrap"><?= render_body($body) ?></div>
      <div class="sticky bottom-16 -mt-14 h-14 flex items-center justify-end pr-3 pointer-events-none">
        <label class="pointer-events-auto cursor-pointer bg-brown text-white rounded-full px-4 py-2 text-sm italic">
          Picture
          <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" multiple class="hidden">
        </label>
      </div>
      <div id="handle" class="hidden absolute w-6 h-6 rounded-full bg-brown border-2 border-white cursor-nwse-resize touch-none z-10"></div>
    </div>
    <input type="hidden" name="body" id="body">

    <div class="text-right">
      <button id="submit" type="submit" class="bg-brown text-white font-display text-lg px-4 py-2 disabled:opacity-50">Post</button>
    </div>
  </form>
</main>

<script>
const editor = document.getElementById('editor');
const submitButton = document.getElementById('submit');
let savedRange = null;

// カーソルの位置を覚えておく
document.addEventListener('selectionchange', () => {
  const selection = window.getSelection();
  if (selection.rangeCount && editor.contains(selection.anchorNode)) {
    savedRange = selection.getRangeAt(0).cloneRange();
  }
});

// 写真をアップロードして、カーソルの位置に順番に入れる
document.getElementById('photo').addEventListener('change', async (e) => {
  const files = [...e.target.files];
  if (files.length === 0) return;
  submitButton.disabled = true;

  // カーソルがなければ本文の最後に入れる
  let range = savedRange;
  if (!range) {
    range = document.createRange();
    range.selectNodeContents(editor);
    range.collapse(false);
  }

  let failed = 0;
  for (const file of files) {
    try {
      const data = new FormData();
      data.append('photo', file);
      const response = await fetch('upload.php', { method: 'POST', body: data });
      if (!response.ok) throw new Error();
      const { path } = await response.json();

      const img = document.createElement('img');
      img.src = path;
      img.dataset.path = path;
      img.className = 'block max-w-full my-3 rounded-lg';
      const br = document.createElement('br');

      range.deleteContents();
      range.insertNode(br);
      range.insertNode(img);
      range.setStartAfter(br);
      range.collapse(true);
    } catch {
      failed++;
    }
  }

  savedRange = range;
  submitButton.disabled = false;
  e.target.value = '';
  if (failed) alert(`${failed}枚の写真を追加できませんでした（10MBまでのJPG・PNG・WebP）`);
});

// 写真の大きさをドラッグで変える
const handle = document.getElementById('handle');
let selected = null;

function placeHandle() {
  if (!selected || !editor.contains(selected)) {
    handle.classList.add('hidden');
    return;
  }
  handle.classList.remove('hidden');
  handle.style.left = `${selected.offsetLeft + selected.offsetWidth - 12}px`;
  handle.style.top = `${selected.offsetTop + selected.offsetHeight - 12}px`;
}

editor.addEventListener('click', (e) => {
  selected = e.target.tagName === 'IMG' ? e.target : null;
  placeHandle();
});
editor.addEventListener('input', placeHandle);
window.addEventListener('resize', placeHandle);

handle.addEventListener('pointerdown', (e) => {
  e.preventDefault();
  handle.setPointerCapture(e.pointerId);
});

handle.addEventListener('pointermove', (e) => {
  if (!selected || !handle.hasPointerCapture(e.pointerId)) return;
  const style = getComputedStyle(editor);
  const maxWidth = editor.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
  const width = e.clientX - selected.getBoundingClientRect().left;
  const percent = Math.min(100, Math.max(20, Math.round((width / maxWidth) * 100)));
  selected.style.width = `${percent}%`;
  placeHandle();
});

// 送信前に、写真を目印に変えて本文を取り出す
document.getElementById('post-form').addEventListener('submit', () => {
  editor.querySelectorAll('img').forEach((img) => {
    const width = parseInt(img.style.width);
    const size = width ? `|${width}` : '';
    img.replaceWith(img.dataset.path ? `[img:${img.dataset.path}${size}]` : '');
  });
  document.getElementById('body').value = editor.innerText;
});
</script>
<footer class="fixed bottom-0 inset-x-0 z-20 h-12 bg-brown text-white text-sm flex items-center justify-center">© Hima</footer>
</body>
</html>