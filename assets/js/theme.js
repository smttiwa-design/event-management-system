(() => {
  'use strict';

  const hero = document.querySelector('.lp-hero');
  const REDUCE = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* The header starts transparent over the film and turns solid after the hero. */
  const header = document.querySelector('.site-header');
  if (header && document.body.classList.contains('page-home')) {
    const onScroll = () => header.classList.toggle('is-stuck', window.scrollY > 40);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Schedule changes also apply when rotation is disabled, paused or reduced.
  let rotationTimer, phaseTimer;
  function startRotation(group) {
    window.clearInterval(rotationTimer);
    window.clearTimeout(phaseTimer);
    if (!group) return;
    let slides = [...group.querySelectorAll('template[data-href]')].map(template => ({
      href: template.dataset.href,
      content: template.content,
      end: Date.parse(template.content.querySelector('.lp-slide').dataset.end)
    }));
    const cards = [...group.querySelectorAll('.lp-card')];
    if (!cards.length) return;
    const rotating = group.dataset.mode === 'automatic' && slides.length > 1;
    let offset = 0;
    const preload = new Image();
    const update = (advance = false) => {
      window.clearTimeout(phaseTimer);
      const now = Date.now();
      let nextChange = Infinity;
      if (rotating) {
        const first = slides[offset];
        slides = slides.filter(item => item.end > now);
        while (cards.length > slides.length) cards.pop().remove();
        if (slides.length < 2) window.clearInterval(rotationTimer);
        if (!slides.length) {
          group.replaceChildren();
          return;
        }
        const index = slides.indexOf(first);
        offset = index < 0 ? offset % slides.length : (index + Number(advance)) % slides.length;
        const image = slides[(offset + cards.length) % slides.length].content.querySelector('img');
        if (image && preload.getAttribute('src') !== image.getAttribute('src')) preload.src = image.getAttribute('src');
      }
      cards.forEach((card, i) => {
        let content = card.querySelector('.lp-slide');
        const next = rotating ? slides[(offset + i) % slides.length] : null;
        if (next && card.getAttribute('href') !== next.href) {
          const replacement = next.content.querySelector('.lp-slide').cloneNode(true);
          card.href = next.href;
          content.replaceWith(replacement);
          content = replacement;
          if (!REDUCE && content.animate) {
            content.animate([
              { opacity: 0, transform: 'translateX(20%)' },
              { opacity: 1, transform: 'translateX(0)' }
            ], { duration: 420, easing: 'ease-out' });
          }
        }
        const start = Date.parse(content.dataset.start);
        const end = Date.parse(content.dataset.end);
        if (now >= end) {
          card.remove();
          return;
        }
        const live = now >= start;
        const heading = card.querySelector('.lp-card-head');
        const phase = live ? 'live' : 'upcoming';
        if (heading.dataset.phase !== phase) {
          heading.dataset.phase = phase;
          heading.firstElementChild.textContent = `${live ? 'Live' : 'Upcoming'} Event ${card.dataset.slot}`;
        }
        nextChange = Math.min(nextChange, live ? end : start);
      });
      if (Number.isFinite(nextChange)) {
        phaseTimer = window.setTimeout(update, Math.min(nextChange - now, 2147483647));
      } else group.replaceChildren();
    };
    update();
    if (rotating && slides.length > 1) {
      rotationTimer = window.setInterval(() => {
        if (document.hidden || group.contains(document.activeElement) || group.matches(':active')) return;
        update(true);
      }, 5000);
    }
  }
  if (!hero) {
    startRotation(document.querySelector('.highlight-editor .lp-cards'));
    return;
  }

  startRotation(hero.querySelector('.lp-cards'));

  /* ------------------------------------------------------- below-fold reveal */
  const observed = Array.from(document.querySelectorAll('[data-observe]'));

  if (REDUCE) {
    observed.forEach((element) => element.classList.add('in-view'));
  } else if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('in-view');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.14, rootMargin: '0px 0px -4% 0px' });

    observed.forEach((element) => observer.observe(element));
  } else {
    observed.forEach((element) => element.classList.add('in-view'));
  }

})();
