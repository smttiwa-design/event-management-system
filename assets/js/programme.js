(() => {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let departingCover;
  const palette = {music:'#ba8428', technology:'#5082be', design:'#90699f', sports:'#408467'};
  const cover = document.querySelector('.detail-cover[data-cover-category]');
  if (cover) document.documentElement.style.setProperty('--cover-accent', palette[cover.dataset.coverCategory] || '#508874');
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (!link.pathname.endsWith('/event-detail.php')) return;
    const card = link.closest('.lp-card, .event-card');
    const image = card?.querySelector('.lp-thumb img, .event-card-media img');
    if (!image) return;
    const category = card.querySelector('[data-category]')?.dataset.category || card.querySelector('.category-label')?.textContent.trim().toLowerCase();
    if (departingCover) departingCover.style.viewTransitionName = '';
    departingCover = image;
    image.style.viewTransitionName = 'programme-cover';
    document.documentElement.style.setProperty('--cover-accent', palette[category] || '#508874');
  });
  window.addEventListener('pageshow', () => {
    if (departingCover) departingCover.style.viewTransitionName = '';
  });
})();
