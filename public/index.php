<?php
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/db.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// カード1枚を表示する
function card(array $p, string $class = ''): void { ?>
  <article class="card <?= $class ?>"
           data-month="<?= date('n', strtotime($p['post_date'])) ?>"
           data-title="<?= h($p['title']) ?>">
    <a href="post.php?id=<?= (int) $p['id'] ?>" class="block">
      <img src="<?= h($p['image'] ?? 'images/sample.jpg') ?>" alt="" class="w-full aspect-[4/3] object-cover">
      <p class="text-xs mt-2"><?= date('n.j', strtotime($p['post_date'])) ?></p>
      <p><?= h($p['title']) ?></p>
    </a>
  </article>
<?php }

// 見出し（$typeを渡すと右側に＋を表示する）
function heading(string $text, ?string $type = null): void { ?>
  <div class="relative mb-8">
    <h2 class="font-display text-5xl text-black w-fit mx-auto px-8 pb-1 border-b-2 border-line"><?= h($text) ?></h2>
    <?php if ($type && is_logged_in()): ?>
      <a href="edit.php?type=<?= h($type) ?>" aria-label="新規作成"
         class="absolute right-1 bottom-1 text-3xl font-light leading-none">+</a>
    <?php endif; ?>
  </div>
<?php }

$posts = $pdo->query('SELECT * FROM posts ORDER BY post_date DESC, id DESC')->fetchAll();

require __DIR__ . '/../src/header.php';
?>

<div class="h-[28rem] bg-cover bg-center flex items-center justify-center mt-14"
     style="background-image: url('images/mainvisual.jpg')">
  <h1 class="font-display text-5xl text-white text-center bg-black/40 px-6 py-6 leading-tight">
    Studyabroad<br>in<br>Salzburg
  </h1>
</div>

<main class="w-[70%] mx-auto bg-cream px-6 sm:px-10 py-10 space-y-20">
  <section id="diary" class="scroll-mt-20">
    <?php heading('Diary', 'diary'); ?>

    <div class="flex items-center gap-4 mb-6 w-full sm:w-[60%] mx-auto">
  <button type="button" data-scroll="months" data-dir="-1">◀</button>
  <div id="months" class="flex-1 flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    <?php for ($m = 1; $m <= 12; $m++): ?>
      <button type="button" data-tab="<?= $m ?>" class="w-[calc((100%-2.5rem)/6)] shrink-0 py-1 border-y font-display">
        <?= date('M', mktime(0, 0, 0, $m, 1)) ?>
      </button>
    <?php endfor; ?>
  </div>
  <button type="button" data-scroll="months" data-dir="1">▶</button>
</div>

    <div class="flex items-center gap-2">
      <button type="button" data-scroll="diary-cards" data-dir="-1">◀</button>
      <div id="diary-cards" class="flex-1 flex gap-2 overflow-x-auto snap-x [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <?php foreach ($posts as $p) {
            if ($p['type'] === 'diary') {
                card($p, 'w-[calc(50%-0.25rem)] sm:w-[calc(25%-0.375rem)] shrink-0 snap-start');
            }
        } ?>
      </div>
      <button type="button" data-scroll="diary-cards" data-dir="1">▶</button>
    </div>
    <p id="diary-empty" class="hidden text-center text-sm mt-4">この月の日記はまだありません</p>
  </section>

  <?php foreach (['article' => 'Article', 'travel' => 'Trips'] as $type => $label): ?>
    <section id="<?= $type ?>" data-list class="scroll-mt-20">
      <?php heading($label, $type); ?>
      <input type="search" placeholder="🔍検索" class="w-full border rounded-full px-4 py-1 mb-6">
      <div class="grid grid-cols-2 gap-x-8 gap-y-6">
        <?php foreach ($posts as $p) {
            if ($p['type'] === $type) card($p);
        } ?>
      </div>
      <button type="button" class="more block mx-auto mt-8">もっと見る▼</button>
    </section>
  <?php endforeach; ?>

  <section id="countries" class="scroll-mt-20">
  <?php heading('Countries'); ?>
  <div class="flex flex-wrap justify-center gap-[4%]">
    <?php
    $countries = [
        'Austria' => 'bg-[#a84343]',
        'Slovenia' => 'bg-[#4456a8]',
        'Italy' => 'bg-[#3f7a4e]',
        'Czechia' => 'bg-[#a88845]',
    ];
    foreach ($countries as $name => $color): ?>
      <div class="w-[18%] aspect-square rounded-full flex items-center justify-center text-white font-display text-sm sm:text-xl <?= $color ?>">
        <?= h($name) ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
</main>

<?php require __DIR__ . '/../src/footer.php'; ?>