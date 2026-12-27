<?php
require __DIR__ . '/../src/db.php';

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

$hideNav = true;
require __DIR__ . '/../src/header.php';
?>
<main class="w-[89%] mx-auto bg-cream min-h-screen px-6 sm:px-12 pt-4 pb-10">
  <a href="/" aria-label="戻る" class="text-4xl">←</a>

  <?php if ($post): ?>
    <p class="text-sm mt-8"><?= date('Y.n.j', strtotime($post['post_date'])) ?></p>
    <h1 class="text-2xl mb-6 border-b-2 border-line pb-2"><?= h($post['title']) ?></h1>
    <?php if ($post['image']): ?>
      <img src="<?= h($post['image']) ?>" alt="" class="w-full mb-6">
    <?php endif; ?>
    <p class="whitespace-pre-wrap leading-relaxed"><?= h($post['body']) ?></p>
  <?php else: ?>
    <p class="mt-8">投稿が見つかりません</p>
  <?php endif; ?>
</main>
</body>
</html>