(() => {
  const ticket = document.querySelector('.event-pass');
  const qr = ticket?.querySelector('.pass-qr');
  const image = qr?.querySelector('img');
  if (!image) return;
  const replay = document.querySelector('[data-replay-qr], #replay-ticket');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const demo = ticket.hasAttribute('data-qr-demo');
  let active;

  // Read the exact modules from the locally generated admission QR.
  function readModules() {
    const source = image.getAttribute('src') || '';
    const prefix = 'data:image/svg+xml;base64,';
    if (!source.startsWith(prefix)) return null;
    const svg = new DOMParser().parseFromString(atob(source.slice(prefix.length)), 'image/svg+xml');
    const bounds = svg.documentElement.getAttribute('viewBox')?.split(/\s+/).map(Number);
    const count = bounds?.[2];
    if (!Number.isInteger(count) || count < 21 || count > 185 || bounds[3] !== count) return null;
    const cells = [];
    svg.querySelectorAll('path.dark').forEach(path => {
      for (const match of (path.getAttribute('d') || '').matchAll(/M\s*(\d+)\s+(\d+)\s+h1\s+v1\s+h-1Z/g)) {
        cells.push({x: Number(match[1]), z: Number(match[2])});
      }
    });
    return cells.length ? {count, cells} : null;
  }

  const clamp = value => Math.max(0, Math.min(1, value));
  const smooth = value => { const t = clamp(value); return t * t * (3 - 2 * t); };
  const mix = (a, b, t) => a + (b - a) * t;
  function colour(a, b, t) {
    return 'rgb(' + a.map((value, i) => Math.round(mix(value, b[i], t))).join(',') + ')';
  }

  function makeScene(modules) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 480;
    canvas.className = 'sakura-qr-scene';
    canvas.setAttribute('aria-hidden', 'true');
    const ctx = canvas.getContext('2d');
    if (!ctx) return null;
    const size = canvas.width;
    let seed = 24971;
    const random = () => { seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0; return seed / 4294967296; };
    const petals = Array.from({length: 80}, () => ({
      x: random() * 2 - 1, z: random() * 2 - 1,
      y: .5 + random() * 1.55, spin: random() * Math.PI * 2,
      drift: random() * 1.6 - .8, radius: 3 + random() * 5
    }));
    const branches = [
      [[0,0,0],[-.09,.55,.02],[-.03,1.04,.01],.09],
      [[-.05,.60,.02],[-.42,.94,-.03],[-.66,1.23,-.12],.055],
      [[-.04,.72,.02],[.30,1.06,-.1],[.67,1.3,-.17],.05],
      [[-.02,.94,.01],[-.22,1.30,.18],[-.35,1.66,.12],.044],
      [[.03,.90,.05],[.23,1.28,.25],[.54,1.52,.39],.04],
      [[-.26,.95,-.04],[-.41,1.22,-.36],[-.61,1.43,-.43],.03],
      [[.32,1.04,-.09],[.44,1.34,-.38],[.39,1.58,-.51],.034]
    ];
    const crown = [[-.65,1.25,-.12], [.67,1.31,-.17],[-.35,1.66,.12],[.54,1.52,.39],[-.61,1.43,-.43],[.39,1.58,-.51],[0,1.47,-.03]];
    const blossoms = Array.from({length: 122}, (_, index) => {
      const root = crown[index % crown.length];
      const angle = random() * Math.PI * 2;
      const radius = Math.sqrt(random()) * .39;
      return {x:root[0]+Math.cos(angle)*radius,y:root[1]+(random()-.5)*.48,z:root[2]+Math.sin(angle)*radius,r:.085+random()*.12,shade:random()};
    });
    const unit = 2 / modules.count;
    let view = 0;
    let scale = 150;
    let groundY = 340;
    function project(x, y, z) {
      const yaw = .62 * (1-view), elevation = mix(.50, Math.PI/2, view);
      const rx = x * Math.cos(yaw) - z * Math.sin(yaw);
      const rz = x * Math.sin(yaw) + z * Math.cos(yaw);
      return [size/2 + rx*scale, groundY + (rz*Math.sin(elevation)-y*Math.cos(elevation))*scale];
    }
    function polygon(points, fill) {
      ctx.beginPath();
      points.forEach((point, i) => { const p = project(...point); if (i === 0) ctx.moveTo(...p); else ctx.lineTo(...p); });
      ctx.closePath(); ctx.fillStyle = fill; ctx.fill();
    }
    function drawBoard() {
      const c = colour([235,209,199],[255,255,255],view);
      polygon([[-1,0,-1],[1,0,-1],[1,0,1],[-1,0,1]], c);
      polygon([[-1,-.10,1],[1,-.10,1],[1,0,1],[-1,0,1]], colour([192,154,143],[255,255,255],view));
      polygon([[1,-.10,-1],[1,-.10,1],[1,0,1],[1,0,-1]], colour([207,171,159],[255,255,255],view));
    }
    function drawTree(fold) {
      if (fold <= .005) return;
      const move = p => project(p[0]*fold,p[1]*fold,p[2]*fold);
      ctx.lineCap = 'round'; ctx.lineJoin = 'round';
      for (const [from, via, to, width] of branches) {
        const start=move(from), mid=move(via), end=move(to);
        const bark=ctx.createLinearGradient(start[0]-8,start[1],end[0]+8,end[1]);
        bark.addColorStop(0,'#705044'); bark.addColorStop(.55,'#b68b78'); bark.addColorStop(1,'#79564b');
        ctx.beginPath(); ctx.moveTo(...start); ctx.quadraticCurveTo(...mid,...end);
        ctx.lineWidth=Math.max(1,width*scale*fold); ctx.strokeStyle=bark; ctx.stroke();
      }
      const points = blossoms.map(b => ({...b, position: move([b.x,b.y,b.z])})).sort((a,b)=>a.position[1]-b.position[1]);
      for (const b of points) {
        const [x,y] = b.position;
        const r = Math.max(1,b.r*scale*fold);
        const shade = ctx.createRadialGradient(x-r*.32,y-r*.38,r*.05,x,y,r);
        shade.addColorStop(0,'#fff6f2');
        shade.addColorStop(.42,b.shade>.5?'#f6b6c7':'#ffd4dc');
        shade.addColorStop(1,b.shade>.5?'#cb788a':'#e49bad');
        ctx.beginPath(); ctx.arc(x,y,r,0,Math.PI*2); ctx.fillStyle=shade; ctx.fill();
      }
    }
    function drawModules(progress) {
      if (progress <= 0) return;
      const black = colour([182,100,122],[0,0,0],smooth((progress-.62)/.38));
      for (const cell of modules.cells) {
        const x=-1+cell.x*unit, z=-1+cell.z*unit;
        const distance=Math.hypot(x+unit/2,z+unit/2)/1.42;
        const rise=smooth((progress-distance*.38)/.62);
        if (rise <= 0) continue;
        const side=unit*mix(.75,1,smooth((progress-.55)/.45));
        const h=unit*2.5*Math.sin(Math.PI*rise)*(1-view);
        const left=x+(unit-side)/2, front=z+(unit-side)/2;
        ctx.globalAlpha=rise;
        if (h > .001) {
          polygon([[left,0,front+side],[left+side,0,front+side],[left+side,h,front+side],[left,h,front+side]],'#a65d70');
          polygon([[left+side,0,front],[left+side,0,front+side],[left+side,h,front+side],[left+side,h,front]],'#db91a4');
        }
        polygon([[left,h,front],[left+side,h,front],[left+side,h,front+side],[left,h,front+side]],black);
      }
      ctx.globalAlpha=1;
    }
    function drawPetals(progress) {
      if (progress <= 0 || progress >= 1) return;
      ctx.globalAlpha=Math.sin(Math.PI*progress)*.86;
      for (const p of petals) {
        const [x,y]=project(p.x+p.drift*progress,p.y*(1-progress*.9),p.z+progress*.6);
        ctx.save(); ctx.translate(x,y); ctx.rotate(p.spin+progress*8);
        ctx.beginPath(); ctx.ellipse(0,0,p.radius,p.radius*.47,0,0,Math.PI*2);
        ctx.fillStyle='#f5b5c7'; ctx.fill(); ctx.restore();
      }
      ctx.globalAlpha=1;
    }
    function frame(elapsed, delay) {
      const t = clamp((elapsed-delay-500)/3600);
      view = smooth((t-.08)/.78);
      scale = mix(130, size/2, view);
      groundY = mix(350, size/2, view);
      ctx.fillStyle=colour([251,239,234],[255,255,255],view);
      ctx.fillRect(0,0,size,size);
      drawBoard();
      drawModules(smooth((t-.12)/.82));
      drawTree(1-smooth(t/.52));
      drawPetals(smooth((t-.02)/.87));
      canvas.style.opacity=String(1-smooth((t-.93)/.07));
      return t >= 1;
    }
    return {canvas, frame};
  }

  function stop() {
    if (!active) return;
    cancelAnimationFrame(active.request);
    active.canvas.remove();
    active = null;
    if (replay) replay.disabled = false;
  }
  function start(delay = 0) {
    stop();
    let modules;
    try { modules=readModules(); } catch { return; }
    if (!modules) return;
    const scene=makeScene(modules);
    if (!scene) return;
    const state={canvas:scene.canvas,request:0};
    active=state;
    if (replay) replay.disabled=true;
    qr.append(scene.canvas);
    const started=performance.now();
    scene.frame(0,delay);
    const tick=now => {
      if (active!==state) return;
      if (scene.frame(now-started,delay)) stop();
      else state.request=requestAnimationFrame(tick);
    };
    state.request=requestAnimationFrame(tick);
  }
  if (replay) replay.hidden = false;
  replay?.addEventListener('click',()=>start());
  window.addEventListener('beforeprint',stop);
  if (ticket.classList.contains('ticket-arrival') && (!reduced.matches || demo)) start(1600);
})();

