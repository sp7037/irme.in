(() => {
  const card = document.getElementById('irme-admission');
  if (!card || !card.showModal) return;
  const key = 'irme:admission:seen';
  try {
    if (sessionStorage.getItem(key)) return;
  } catch { /* Private browsing can block storage. */ }

  card.querySelector('button').addEventListener('click', () => card.close());
  card.addEventListener('click', event => {
    if (event.target === card) card.close();
  });

  const timer = setTimeout(() => {
    if (document.hidden || document.activeElement !== document.body ||
        document.querySelector('dialog[open], .modal.show, [aria-modal="true"][aria-hidden="false"], #irme-mbbs-promo.is-visible, #irme-mbbs-modal.is-open')) return;
    card.showModal();
    try { sessionStorage.setItem(key, '1'); } catch { /* No persistent state required. */ }
  }, 3000);
  window.addEventListener('pagehide', () => {
    clearTimeout(timer);
    card.close();
  });
  // Don't interrupt someone already navigating, typing or opening chat.
  for (const event of ['pointerdown', 'keydown']) {
    window.addEventListener(event, () => clearTimeout(timer), {once:true, capture:true});
  }
})();
