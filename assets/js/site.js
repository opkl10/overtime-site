// Mobile menu
(() => {
  const btn = document.querySelector('.nav-toggle');
  if (btn) btn.addEventListener('click', () => {
    const open = document.body.classList.toggle('nav-open');
    btn.setAttribute('aria-expanded', String(open));
  });
})();

// Screenshot lightbox
(() => {
  const items = [...document.querySelectorAll('[data-lightbox]')];
  if (!items.length) return;
  let idx = 0, box = null;
  const show = (i) => {
    idx = (i + items.length) % items.length;
    box.querySelector('img').src = items[idx].href;
  };
  const close = () => { box?.remove(); box = null; document.removeEventListener('keydown', onKey); };
  const onKey = (e) => {
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowRight') show(idx + 1);
    if (e.key === 'ArrowLeft') show(idx - 1);
  };
  items.forEach((a, i) => a.addEventListener('click', (e) => {
    e.preventDefault();
    box = document.createElement('div');
    box.className = 'lightbox';
    box.setAttribute('role', 'dialog');
    box.innerHTML = '<img alt=""><button class="lb-prev" aria-label="Previous">‹</button><button class="lb-next" aria-label="Next">›</button>';
    box.addEventListener('click', (ev) => {
      if (ev.target.classList.contains('lb-prev')) return show(idx - 1);
      if (ev.target.classList.contains('lb-next')) return show(idx + 1);
      close();
    });
    document.body.appendChild(box);
    document.addEventListener('keydown', onKey);
    show(i);
  }));
})();
