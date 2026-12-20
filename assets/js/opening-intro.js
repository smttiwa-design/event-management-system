(() => {
  const film = document.querySelector('.peacock-film');
  if (!film) return;
  const hero = film.closest('.lp-hero');
  const play = hero.querySelector('.intro-start');
  const replay = hero.querySelector('.lp-replay');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const fine = matchMedia('(hover: hover) and (pointer: fine)');
  const revealSite = () => document.body.classList.remove('intro-pending');
  let active = false;
  let frame;
  let watchdog;
  let landingOverlay;
  function fadeFromFilm() {
    if (reduce.matches || !film.videoWidth || film.readyState < 2) return;
    const canvas = document.createElement('canvas');
    canvas.width = film.videoWidth;
    canvas.height = film.videoHeight;
    try {
      canvas.getContext('2d').drawImage(film, 0, 0);
    } catch {
      return;
    }
    canvas.className = 'intro-crossfade';
    canvas.setAttribute('aria-hidden', 'true');
    landingOverlay?.remove();
    landingOverlay = canvas;
    document.body.append(canvas);
    requestAnimationFrame(() => requestAnimationFrame(() => canvas.classList.add('is-leaving')));
    setTimeout(() => {
      canvas.remove();
      if (landingOverlay === canvas) landingOverlay = null;
    }, 1300);
  }
  const progress = (time, start, end) => {
    const p = Math.min(1, Math.max(0, (time - start) / (end - start)));
    return p * p * (3 - 2 * p);
  };
  function pose(time) {
    const style = hero.style;
    style.setProperty('--landing', progress(time, 2.7, 4.35));
    style.setProperty('--spread', progress(time, 4.1, 6.15));
    style.setProperty('--left-card', progress(time, 4.25, 5.7));
    style.setProperty('--right-card', progress(time, 4.65, 6.15));
    hero.classList.toggle('is-fanned', time >= 4.3);
    if (time >= 4.1) hero.querySelector('.lp-copy').inert = false;
    if (time >= 5.9) hero.querySelector('.lp-cluster').inert = false;
  }
  function tick(now, metadata) {
    if (!active) return;
    pose(metadata ? metadata.mediaTime : film.currentTime);
    frame = film.requestVideoFrameCallback ? film.requestVideoFrameCallback(tick) : requestAnimationFrame(tick);
  }
  function finish() {
    if (active && film.currentTime > 0) fadeFromFilm();
    active = false;
    if (film.cancelVideoFrameCallback) film.cancelVideoFrameCallback(frame);
    else cancelAnimationFrame(frame);
    clearTimeout(watchdog);
    film.pause();
    // Keep the actual last frame on screen after natural playback.
    hero.classList.toggle('use-poster', !film.ended);
    hero.classList.remove('scene-running');
    pose(8);
    revealSite();
    play.hidden = true;
    if (document.activeElement === play) replay.focus({preventScroll:true});
  }
  function watch() {
    clearTimeout(watchdog);
    watchdog = setTimeout(finish, 12000);
  }
  function start() {
    if (active) finish();
    landingOverlay?.remove();
    document.body.classList.add('intro-pending');
    active = true;
    hero.classList.add('scene-running','motion-requested','is-playing','is-revealed');
    hero.classList.remove('use-poster');
    hero.querySelector('.lp-copy').inert = true;
    hero.querySelector('.lp-cluster').inert = true;
    play.hidden = true;
    pose(0);
    film.muted = true;
    if (film.error) film.load();
    if (film.readyState >= 1) film.currentTime = 0;
    film.play().catch(error => {
      if (!active || error.name === 'AbortError') return;
      if (error.name === 'NotAllowedError') play.hidden = false;
      else finish();
    });
    tick();
    watch();
  }
  function track(x, y) {
    hero.style.setProperty('--look-x', x.toFixed(3));
    hero.style.setProperty('--look-y', y.toFixed(3));
  }
  hero.addEventListener('pointermove', event => {
    if (reduce.matches || event.pointerType === 'touch' || !fine.matches) return;
    const r = hero.getBoundingClientRect();
    track((event.clientX-r.left)/r.width*2-1, (event.clientY-r.top)/r.height*2-1);
  });
  hero.addEventListener('pointerleave', () => track(0, 0));
  if (!fine.matches && !reduce.matches) {
    let scheduled = false;
    window.addEventListener('scroll', () => {
      if (scheduled) return;
      scheduled = true;
      requestAnimationFrame(() => {
        const r = hero.getBoundingClientRect();
        if (r.bottom > 0) track(0, Math.min(1, Math.max(0, -r.top/r.height)));
        scheduled = false;
      });
    }, { passive:true });
  }
  const cards = hero.querySelector('.lp-cards');
  const colours = {
    music: '255 183 52', technology: '57 157 255', sports: '117 234 147',
    design: '217 145 255', business: '255 199 110', culture: '255 149 132', community: '96 227 198'
  };
  function illuminate(card) {
    if (!card) {
      hero.classList.remove('feather-lit');
      return;
    }
    const category = card.querySelector('.lp-slide')?.dataset.category;
    hero.style.setProperty('--feather-rgb', colours[category] || colours.community);
    hero.style.setProperty('--feather-x', card.dataset.slot === '1' ? '36%' : '64%');
    hero.classList.add('feather-lit');
  }
  if (cards) {
    const cardFor = target => target?.closest?.('.lp-card');
    cards.addEventListener('pointerover', e => {
      if (e.pointerType !== 'touch') illuminate(cardFor(e.target));
    });
    cards.addEventListener('pointerout', e => {
      if (e.pointerType !== 'touch') illuminate(cardFor(e.relatedTarget) || cardFor(document.activeElement));
    });
    cards.addEventListener('pointerdown', e => illuminate(cardFor(e.target)));
    cards.addEventListener('pointercancel', () => illuminate(null));
    cards.addEventListener('pointerup', e => { if (e.pointerType === 'touch') illuminate(null); });
    cards.addEventListener('focusin', e => illuminate(cardFor(e.target)));
    cards.addEventListener('focusout', e => illuminate(cardFor(e.relatedTarget)));
  }
  film.addEventListener('timeupdate', () => { if (active && !film.paused) watch(); });
  film.addEventListener('ended', finish);
  film.addEventListener('error', finish);
  replay.addEventListener('click', start);
  play.addEventListener('click', start);
  document.addEventListener('keydown', e => { if (active && e.key === 'Escape') finish(); });
  if (location.hash) finish();
  else start();
})();
