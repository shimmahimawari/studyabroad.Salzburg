<?php
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/body.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// URLのidに合う投稿を1件取り出す
$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
}

require __DIR__ . '/../src/header.php';
?>
<main class="w-[50%] mx-auto bg-cream min-h-screen px-6 sm:px-12 pt-20 pb-20">
  <div class="flex justify-between items-center">
    <a href="/" aria-label="戻る" class="text-4xl">×</a>

    <?php if ($post && is_logged_in()): ?>
      <details class="relative">
        <summary aria-label="メニュー" class="list-none [&::-webkit-details-marker]:hidden cursor-pointer text-3xl px-3">...</summary>
        <div class="absolute right-0 mt-1 w-32 bg-white border rounded-lg shadow-lg overflow-hidden z-10">
          <a href="edit.php?id=<?= (int) $post['id'] ?>" class="block px-4 py-2 hover:bg-beige">編集</a>
          <form method="post" action="delete.php" onsubmit="return confirm('削除しますか？')">
            <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
            <button type="submit" class="w-full text-left px-4 py-2 text-red-600 hover:bg-beige">削除</button>
          </form>
        </div>
      </details>
    <?php endif; ?>
  </div>

  <?php if ($post): ?>
    <div class="flex items-end justify-between gap-4 mt-8 mb-6 border-b-2 border-line pb-2">
        <h1 class="text-2xl font-semibold min-w-0 break-words"><?= h($post['title']) ?></h1>
        <p class="text-sm shrink-0"><?= date('Y.n.j', strtotime($post['post_date'])) ?><?= !empty($post['end_date']) ? '〜' . date('n.j', strtotime($post['end_date'])) : '' ?></p>
    </div>
    <?php
    // 本文の先頭がサムネの写真かを調べる
    $start = preg_replace('#^(\s|\[size:\d\]|\[/size\]|\[b\]|\[/b\])+#', '', $post['body']);
    ?>
    <?php if ($post['image'] && !str_starts_with($start, '[img:' . $post['image'])): ?>
      <img src="<?= h($post['image']) ?>" alt="" class="w-full mb-6">
    <?php endif; ?>
    <div class="whitespace-pre-wrap leading-relaxed"><?= render_body($post['body']) ?></div>
  <?php else: ?>
    <p class="mt-8">投稿が見つかりません</p>
  <?php endif; ?>
</main>
<footer class="fixed bottom-0 inset-x-0 z-20 h-12 bg-brown text-white text-sm flex items-center justify-center">© Hima</footer>
</body>
</html>