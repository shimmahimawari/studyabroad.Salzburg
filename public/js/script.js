// ◀▶ボタン
document.querySelectorAll('[data-scroll]').forEach((button) => {
  button.addEventListener('click', () => {
    const box = document.getElementById(button.dataset.scroll);
    box.scrollBy({ left: box.clientWidth * Number(button.dataset.dir), behavior: 'smooth' });
  });
});

// 日記の月切り替え
const tabs = document.querySelectorAll('[data-tab]');

function showMonth(month) {
  tabs.forEach((tab) => {
    const active = tab.dataset.tab === month;
    tab.classList.toggle('bg-brown', active);
    tab.classList.toggle('text-white', active);
  });

  let count = 0;
  document.querySelectorAll('#diary-cards .card').forEach((card) => {
    const match = card.dataset.month === month;
    card.classList.toggle('hidden', !match);
    if (match) count++;
  });
  document.getElementById('diary-empty').classList.toggle('hidden', count > 0);
  document.getElementById('diary-cards').scrollLeft = 0;
}

tabs.forEach((tab) => tab.addEventListener('click', () => showMonth(tab.dataset.tab)));
showMonth('1');

// 検索と「もっと見る」
document.querySelectorAll('[data-list]').forEach((section) => {
  const input = section.querySelector('input');
  const more = section.querySelector('.more');
  const cards = [...section.querySelectorAll('.card')];
  let limit = 4;

  function update() {
    const word = input.value.trim().toLowerCase();
    const hits = cards.filter((c) => c.dataset.title.toLowerCase().includes(word));
    cards.forEach((c) => c.classList.add('hidden'));
    hits.slice(0, limit).forEach((c) => c.classList.remove('hidden'));
    more.classList.toggle('hidden', hits.length <= limit);
  }

  input.addEventListener('input', update);
  more.addEventListener('click', () => { limit += 4; update(); });
  update();
});