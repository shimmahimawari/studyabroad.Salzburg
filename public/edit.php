<?php
require __DIR__ . '/../src/auth.php';
require_login();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/body.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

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
$kind = $_POST['trip_kind'] ?? (empty($post['end_date']) ? 'day' : 'stay');
$end = $_POST['end_date'] ?? $post['end_date'] ?? '';
$thumb = $_POST['thumb'] ?? $post['image'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $endDate = ($type === 'travel' && $kind === 'stay') ? $end : null;

    preg_match_all('#\[img:(uploadimages/[a-f0-9]{16}\.(?:jpg|png|webp))[|\]]#', $body, $m);
    $image = in_array($thumb, $m[1], true) ? $thumb : ($m[1][0] ?? null);
    if (!$image && $post && $post['image'] && !str_contains($post['body'], $post['image'])) {
        $image = $post['image'];
    }

    if (!isset($types[$type]) || $title === '' || $body === '' || $date === '') {
        $error = 'すべての項目を入力してください';
    } elseif ($endDate !== null && ($endDate === '' || $endDate < $date)) {
        $error = '終了日は開始日以降にしてください';
    } elseif ($id) {
        $stmt = $pdo->prepare('UPDATE posts SET type = ?, title = ?, body = ?, image = ?, post_date = ?, end_date = ? WHERE id = ?');
        $stmt->execute([$type, $title, $body, $image, $date, $endDate, $id]);
        header("Location: /post.php?id={$id}");
        exit;
    } else {
        $stmt = $pdo->prepare('INSERT INTO posts (type, title, body, image, post_date, end_date) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$type, $title, $body, $image, $date, $endDate]);
        header('Location: /');
        exit;
    }
}

require __DIR__ . '/../src/header.php';
?>
<main class="w-[50%] mx-auto mt-12 bg-cream min-h-[calc(100vh-1rem)] px-6 sm:px-12 pt-4 pb-28">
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

    <div id="trip-kind" class="flex gap-6">
      <label><input type="radio" name="trip_kind" value="day" <?= $kind === 'day' ? 'checked' : '' ?>> 日帰り</label>
      <label><input type="radio" name="trip_kind" value="stay" <?= $kind === 'stay' ? 'checked' : '' ?>> 連泊</label>
    </div>

    <div class="flex gap-4">
      <label class="block flex-1 font-display text-lg"><span id="date-label">Date</span>
        <input type="date" name="post_date" value="<?= h($date) ?>" required class="block w-full border rounded-full px-4 py-1 font-sans text-base">
      </label>
      <label id="end-box" class="block flex-1 font-display text-lg">To
        <input type="date" name="end_date" value="<?= h($end) ?>" class="block w-full border rounded-full px-4 py-1 font-sans text-base">
      </label>
    </div>

    <label class="block font-display text-lg">Title
      <input type="text" name="title" value="<?= h($title) ?>" maxlength="100" required class="block w-full border rounded-full px-4 py-1 font-sans text-base">
    </label>

    <div class="relative">
      <div id="editor" contenteditable="true" role="textbox" aria-label="本文"
           class="min-h-80 border rounded-3xl p-4 whitespace-pre-wrap"><?= render_body($body) ?></div>
      <div id="handle" class="hidden absolute w-6 h-6 rounded-full bg-brown border-2 border-white cursor-nwse-resize touch-none z-10"></div>
    </div>
    <input type="hidden" name="body" id="body">
    <input type="hidden" name="thumb" id="thumb" value="<?= h($thumb) ?>">

    <!-- スクロールしても下に固定されるボタン -->
    <div class="sticky bottom-14 z-10 flex flex-wrap items-center gap-3 bg-cream py-2">
      <?php foreach ([2 => '小', 3 => '本文', 4 => '小見出し', 5 => '見出し'] as $size => $label): ?>
        <button type="button" data-size="<?= $size ?>" class="h-10 px-3 text-sm border border-brown rounded-full"><?= $label ?></button>
      <?php endforeach; ?>
      <button type="button" id="thumb-set" class="hidden h-10 px-3 text-sm border border-brown rounded-full">サムネにする</button>
      <button type="button" id="crop-open" class="hidden h-10 px-3 text-sm border border-brown rounded-full">切り抜き</button>
      <label class="cursor-pointer bg-brown text-white rounded-full px-4 py-2 text-sm italic">
        Picture
        <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" multiple class="hidden">
      </label>
      <button id="submit" type="submit" class="ml-auto bg-brown text-white font-display text-lg px-4 py-2 disabled:opacity-50">Post</button>
    </div>
  </form>
</main>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>

<dialog id="crop-dialog" class="m-auto w-[90%] max-w-2xl rounded-lg bg-cream p-4 backdrop:bg-black/60">
  <div class="h-[60vh]">
    <img id="crop-image" alt="" class="block max-w-full">
  </div>
  <div class="flex justify-end gap-3 mt-4">
    <button type="button" id="crop-cancel" class="border border-brown px-4 py-2">やめる</button>
    <button type="button" id="crop-ok" class="bg-brown text-white px-4 py-2 disabled:opacity-50">切り抜く</button>
  </div>
</dialog>

<script>
const form = document.getElementById('post-form');
const editor = document.getElementById('editor');
const submitButton = document.getElementById('submit');
const handle = document.getElementById('handle');
let savedRange = null;
let selected = null;

// Tripのときだけ日帰り・連泊を出す
function updateDates() {
  const trip = form.elements.type.value === 'travel';
  const stay = trip && form.elements.trip_kind.value === 'stay';
  document.getElementById('trip-kind').classList.toggle('hidden', !trip);
  document.getElementById('end-box').classList.toggle('hidden', !stay);
  document.getElementById('date-label').textContent = stay ? 'From' : 'Date';
  form.elements.end_date.required = stay;
  form.elements.end_date.disabled = !stay;
}
form.addEventListener('change', updateDates);
updateDates();

// 文字の大きさ
document.querySelectorAll('[data-size]').forEach((button) => {
  button.addEventListener('mousedown', (e) => e.preventDefault());
  button.addEventListener('click', () => {
    editor.focus();
    document.execCommand('fontSize', false, button.dataset.size);
  });
});

// カーソルの位置を覚えておく
document.addEventListener('selectionchange', () => {
  const selection = window.getSelection();
  if (selection.rangeCount && editor.contains(selection.anchorNode)) {
    savedRange = selection.getRangeAt(0).cloneRange();
  }
});

// 送る前に、長い辺を1600pxまでに縮小する
async function shrink(file) {
  const bitmap = await createImageBitmap(file);
  const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
  const canvas = document.createElement('canvas');
  canvas.width = Math.round(bitmap.width * scale);
  canvas.height = Math.round(bitmap.height * scale);
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
}

// 写真をアップロードして本文に入れる
async function addPhotos(files) {
  submitButton.disabled = true;
  let range = savedRange;
  if (!range) {
    range = document.createRange();
    range.selectNodeContents(editor);
    range.collapse(false);
  }

  const errors = [];
  for (const file of files) {
    try {
      const data = new FormData();
      data.append('photo', await shrink(file), 'photo.jpg');
      const response = await fetch('upload.php', { method: 'POST', body: data });
      if (!response.ok) throw new Error(`サーバーエラー ${response.status}`);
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
    } catch (error) {
      errors.push(error.message);
    }
  }

  savedRange = range;
  submitButton.disabled = false;
  if (errors.length) alert(`写真を追加できませんでした\n${errors.join('\n')}`);
}

document.getElementById('photo').addEventListener('change', async (e) => {
  await addPhotos([...e.target.files]);
  e.target.value = '';
});

// コピペ：写真はアップロード、文章は文字だけ貼る
editor.addEventListener('paste', (e) => {
  e.preventDefault();
  const files = [...e.clipboardData.files].filter((f) => f.type.startsWith('image/'));
  const text = e.clipboardData.getData('text/plain');
  if (files.length && !text) {
    addPhotos(files);
  } else {
    const selection = window.getSelection();
    const range = selection.getRangeAt(0);
    const node = document.createTextNode(text.replace(/\r\n?/g, '\n'));
    range.deleteContents();
    range.insertNode(node);
    selection.collapse(node, node.length);
  }
});

// 本文内の写真のドラッグは移動、外からの写真はアップロード
let dragged = null;

editor.addEventListener('dragstart', (e) => {
  dragged = e.target.tagName === 'IMG' ? e.target : null;
});
editor.addEventListener('dragend', () => {
  dragged = null;
});

editor.addEventListener('drop', (e) => {
  if (dragged) {
    e.preventDefault();

    // 指を離した場所を調べる
    let range = null;
    if (document.caretRangeFromPoint) {
      range = document.caretRangeFromPoint(e.clientX, e.clientY);
    } else if (document.caretPositionFromPoint) {
      const pos = document.caretPositionFromPoint(e.clientX, e.clientY);
      range = document.createRange();
      range.setStart(pos.offsetNode, pos.offset);
    }

    // 写真をそのまま移動する（大きさは変わらない）
    if (range && editor.contains(range.startContainer)) {
      range.insertNode(dragged);
    }
    dragged = null;
    placeHandle();
    return;
  }

  if (!e.dataTransfer.files.length) return;
  e.preventDefault();
  addPhotos([...e.dataTransfer.files]);
});

// 写真の大きさをドラッグで変える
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
  selected.style.width = `${Math.min(100, Math.max(20, Math.round((width / maxWidth) * 100)))}%`;
  placeHandle();
});

// 送信前に、写真と太字を目印に変える
form.addEventListener('submit', () => {
  editor.querySelectorAll('img').forEach((img) => {
    const width = parseInt(img.style.width);
    const size = width ? `|${width}` : '';
    img.replaceWith(img.dataset.path ? `[img:${img.dataset.path}${size}]` : '');
  });
  editor.querySelectorAll('font[size]').forEach((el) => {
    el.replaceWith(`[size:${el.getAttribute('size')}]`, ...el.childNodes, '[/size]');
  });
  editor.querySelectorAll('b, strong').forEach((el) => {
    el.replaceWith('[b]', ...el.childNodes, '[/b]');
  });
  document.getElementById('body').value = editor.innerText;
});
// 写真の切り抜き
const cropOpen = document.getElementById('crop-open');
const cropDialog = document.getElementById('crop-dialog');
const cropImage = document.getElementById('crop-image');
const cropOk = document.getElementById('crop-ok');
let cropper = null;
let target = null;

// 写真を選んでいるときだけボタンを出す
editor.addEventListener('click', () => cropOpen.classList.toggle('hidden', !selected));

cropOpen.addEventListener('click', () => {
  if (!selected || !editor.contains(selected)) return;
  target = selected;
  cropImage.src = target.src;
  cropDialog.showModal();
  cropper = new Cropper(cropImage, { viewMode: 1, autoCropArea: 1 });
});

document.getElementById('crop-cancel').addEventListener('click', () => cropDialog.close());
cropDialog.addEventListener('close', () => {
  cropper?.destroy();
  cropper = null;
});

cropOk.addEventListener('click', () => {
  cropOk.disabled = true;
  const canvas = cropper.getCroppedCanvas({ maxWidth: 2000, maxHeight: 2000, fillColor: '#fff' });

  canvas.toBlob(async (blob) => {
    try {
      const data = new FormData();
      data.append('photo', blob, 'crop.jpg');
      const response = await fetch('upload.php', { method: 'POST', body: data });
      if (!response.ok) throw new Error();
      const { path } = await response.json();

      target.onload = placeHandle;
      target.src = path;
      target.dataset.path = path;
      cropDialog.close();
    } catch {
      alert('切り抜いた写真を保存できませんでした');
    } finally {
      cropOk.disabled = false;
    }
  }, 'image/jpeg', 0.9);
});
  // Enterで改行を1つだけ入れる
  editor.addEventListener('beforeinput', (e) => {
    if (e.inputType === 'insertParagraph') {
      e.preventDefault();
      document.execCommand('insertLineBreak');
    }
  });
  // サムネイルを選ぶ
  const thumbButton = document.getElementById('thumb-set');
  const thumbInput = document.getElementById('thumb');
  let thumbImg = [...editor.querySelectorAll('img')].find((img) => img.dataset.path === thumbInput.value) || null;

  // 選んでいるサムネに青い枠を付ける
  function markThumb() {
    editor.querySelectorAll('img').forEach((img) => {
      img.classList.toggle('ring-4', img === thumbImg);
      img.classList.toggle('ring-line', img === thumbImg);
    });
  }
  markThumb();

  editor.addEventListener('click', () => thumbButton.classList.toggle('hidden', !selected));

  thumbButton.addEventListener('click', () => {
    if (!selected || !editor.contains(selected)) return;
    thumbImg = selected;
    markThumb();
  });

  form.addEventListener('submit', () => {
    thumbInput.value = thumbImg ? thumbImg.dataset.path : '';
  });
</script>
<footer class="fixed bottom-0 inset-x-0 z-20 h-12 bg-brown text-white text-sm flex items-center justify-center">© Hima</footer>
</body>
</html>