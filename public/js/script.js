const tabs = document.querySelectorAll('[data-tab]');
const diaryCards = document.getElementById('diary-cards');
const sections = document.querySelectorAll('[data-list]');
const saved = JSON.parse(sessionStorage.getItem('topState'));
let currentMonth = new Date().getMonth() + 1;

// ◀▶ボタン
document.querySelectorAll('[data-scroll]').forEach((button) => {
  button.addEventListener('click', () => {
    const dir = Number(button.dataset.dir);
    if (button.dataset.scroll === 'months') {
      showMonth(String((currentMonth - 1 + dir + 12) % 12 + 1));
    } else {
      diaryCards.scrollBy({ left: diaryCards.clientWidth * dir, behavior: 'smooth' });
    }
  });
});

// 日記の月切り替え
function showMonth(month) {
  currentMonth = Number(month);
  tabs.forEach((tab) => {
    const active = tab.dataset.tab === month;
    tab.classList.toggle('bg-brown', active);
    tab.classList.toggle('text-white', active);
    if (active) {
      const box = document.getElementById('months');
      box.scrollTo({ left: tab.offsetLeft - box.offsetLeft - (box.clientWidth - tab.clientWidth) / 2 });
    }
  });

  let count = 0;
  diaryCards.querySelectorAll('.card').forEach((card) => {
    const match = card.dataset.month === month;
    card.classList.toggle('hidden', !match);
    if (match) count++;
  });
  document.getElementById('diary-empty').classList.toggle('hidden', count > 0);
  diaryCards.scrollLeft = 0;
}

tabs.forEach((tab) => tab.addEventListener('click', () => showMonth(tab.dataset.tab)));
showMonth(saved ? saved.month : String(currentMonth));

// 検索と「もっと見る」
sections.forEach((section) => {
  const input = section.querySelector('input');
  const more = section.querySelector('.more');
  const cards = [...section.querySelectorAll('.card')];
  let limit = saved?.lists[section.id]?.limit ?? 4;
  input.value = saved?.lists[section.id]?.word ?? '';

  function update() {
    const word = input.value.trim().toLowerCase();
    const hits = cards.filter((c) => c.dataset.title.toLowerCase().includes(word));
    cards.forEach((c) => c.classList.add('hidden'));
    hits.slice(0, limit).forEach((c) => c.classList.remove('hidden'));
    more.classList.toggle('hidden', hits.length <= limit);
    section.dataset.limit = limit;
  }

  input.addEventListener('input', update);
  more.addEventListener('click', () => { limit += 4; update(); });
  update();
});

// ページを離れるときに、見ていた場所を保存する
window.addEventListener('pagehide', () => {
  const lists = {};
  sections.forEach((s) => {
    lists[s.id] = { limit: Number(s.dataset.limit), word: s.querySelector('input').value };
  });
  sessionStorage.setItem('topState', JSON.stringify({
    month: String(currentMonth),
    cardsLeft: diaryCards.scrollLeft,
    scrollY: window.scrollY,
    lists,
  }));
});

// 戻ってきたら、保存した場所に移動する
window.addEventListener('load', () => {
  if (!saved) return;
  setTimeout(() => {
    showMonth(saved.month);
    diaryCards.scrollLeft = saved.cardsLeft;
    if (!location.hash) window.scrollTo({ top: saved.scrollY, behavior: 'instant' });
  }, 100);
});