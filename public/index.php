<?php
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/header.php';
?>


<!-- トップ画像 -->
<div class="h-[28rem] bg-cover bg-center flex items-center justify-center mt-14"
     style="background-image: url('./images/mainvisual.jpg')">
  <h1 class="font-display text-5xl text-white text-center bg-black/40 px-6 py-6 leading-tight">
    Studyabroad<br>in<br>Salzburg
  </h1>
</div>

<main class="max-w-2xl mx-auto bg-cream px-6 sm:px-10 py-10 space-y-20">

  <!-- Diary -->
  <section id="diary" class="scroll-mt-20">
    <?php heading('Diary'); ?>

    <div class="flex items-center gap-2 mb-6">
      <button type="button" data-scroll="months" data-dir="-1">◀</button>
      <div id="months" class="flex-1 flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <button type="button" data-tab="<?= $m ?>" class="w-14 shrink-0 py-1 border-y font-display">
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

  <!-- Article と Trips -->
  <?php foreach (['article' => 'Article', 'travel' => 'Trips'] as $type => $label): ?>
    <section id="<?= $type ?>" data-list class="scroll-mt-20">
      <?php heading($label); ?>
      <input type="search" placeholder="🔍検索" class="w-full border rounded-full px-3 py-1 mb-6">
      <div class="grid grid-cols-2 gap-x-8 gap-y-6">
        <?php foreach ($posts as $p) {
            if ($p['type'] === $type) card($p);
        } ?>
      </div>
      <button type="button" class="more block mx-auto mt-8">もっと見る▼</button>
    </section>
  <?php endforeach; ?>

  <!-- Countries -->
  <section id="countries" class="scroll-mt-20">
    <?php heading('Countries'); ?>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-5">
      <?php
      $countries = [
          'Austria' => 'bg-[#a84343]',
          'Slovenia' => 'bg-[#4456a8]',
          'Italy' => 'bg-[#3f7a4e]',
          'Czechia' => 'bg-[#a88845]',
      ];
      foreach ($countries as $name => $color): ?>
        <div class="aspect-square rounded-full flex items-center justify-center text-white font-display text-xl <?= $color ?>">
          <?= h($name) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php require __DIR__ . '/../src/footer.php'; ?>