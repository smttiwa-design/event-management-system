(() => {
  const ticket = document.querySelector('.ticket-arrival');
  const demo = ticket?.hasAttribute('data-qr-demo');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  if (ticket && (!reduced.matches || demo)) {
    const qr = ticket.querySelector('.pass-qr');
    const image = qr?.querySelector('img');
    if (image && typeof image.animate === 'function') {
      const reveal = () => {
        qr.querySelector('.qr-build')?.remove();
        const cover = document.createElement('div');
        cover.className = 'qr-build';
        cover.setAttribute('aria-hidden', 'true');
        const tiles = 12;
        const animations = [];
        for (let row = 0; row < tiles; row++) {
          for (let col = 0; col < tiles; col++) {
            const tile = document.createElement('span');
            cover.append(tile);
            const order = (row + col) / (2 * (tiles - 1));
            const ripple = Math.sin((row * 7 + col * 3) * 2.4) * 90;
            animations.push(tile.animate([
              { opacity: 1, transform: 'scale(1)' },
              { opacity: 0, transform: 'scale(.12)' }
            ], { duration: 560, delay: 900 + order * 1700 + ripple, fill: 'both', easing: 'ease-out' }));
          }
        }
        qr.append(cover);
        Promise.allSettled(animations.map(animation => animation.finished)).then(() => cover.remove());
      };
      reveal();
      if (demo) document.querySelector('#replay-ticket')?.addEventListener('click', reveal);
    }
  }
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
