// Behaviour of the public pages: scroll reveal, pointer light, quick play, hero portrait.
(() => {
  'use strict';
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // --- reveal on scroll, once ---
  const items = document.querySelectorAll('.reveal');
  if (reduced || !('IntersectionObserver' in window)) {
    items.forEach((el) => el.classList.add('in'));
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('in');
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '-60px' });
    items.forEach((el) => observer.observe(el));
  }

  // --- specular highlight that follows the finger / pointer on .sheen elements ---
  let lit = null;
  const move = (e) => {
    const el = e.target.closest ? e.target.closest('.sheen') : null;
    if (lit && lit !== el) lit.removeAttribute('data-lit');
    lit = el;
    if (!el) return;
    const r = el.getBoundingClientRect();
    el.style.setProperty('--mx', `${e.clientX - r.left}px`);
    el.style.setProperty('--my', `${e.clientY - r.top}px`);
    el.setAttribute('data-lit', '1');
  };
  const end = () => { if (lit) lit.removeAttribute('data-lit'); lit = null; };
  document.addEventListener('pointermove', move, { passive: true });
  document.addEventListener('pointerdown', move, { passive: true });
  document.addEventListener('pointerup', end, { passive: true });
  document.addEventListener('pointerleave', end);

  // --- quick play next to the text ---
  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-quick]');
    if (!button) return;
    const frame = button.closest('[data-player]').querySelector('[data-frame]');
    const label = button.querySelector('span');
    const open = frame.querySelector('[data-media]');
    if (open) {
      open.remove();
      label.textContent = 'پخش سریع کنار متن';
      return;
    }
    const isFile = button.dataset.kind === 'file';
    const media = document.createElement(isFile ? 'video' : 'iframe');
    media.dataset.media = '';
    media.className = 'absolute inset-0 h-full w-full bg-black';
    media.src = button.dataset.src;
    if (isFile) {
      media.controls = true;
      media.autoplay = true;
      media.playsInline = true;
    } else {
      media.title = button.dataset.title;
      media.allow = 'autoplay; fullscreen; picture-in-picture';
      media.allowFullscreen = true;
    }
    frame.append(media);
    label.textContent = 'بستن پخش';
  });

  // --- hero portrait lit by one cone of light (port of PortraitStage.tsx) ---
  // [distance along the cone 0-1, offset across it -1..1, size px, drift seconds, dx, dy]
  const MOTES = [
    [0.12, 0.1, 2, 19, -14, 10], [0.2, -0.4, 1.5, 24, 10, 14], [0.28, 0.5, 2.5, 17, -12, -8], [0.35, -0.1, 1.5, 26, 14, 12],
    [0.42, 0.3, 2, 21, -10, 16], [0.5, -0.6, 1.5, 28, 12, -10], [0.56, 0.0, 2, 23, -16, 8], [0.62, 0.55, 1.5, 18, 9, -14],
    [0.7, -0.3, 2.5, 27, -8, 12], [0.76, 0.2, 1.5, 20, 14, 8], [0.82, -0.5, 2, 25, -12, -12], [0.88, 0.4, 1.5, 22, 10, 12],
    [0.3, 0.8, 2, 29, -14, 10], [0.6, -0.8, 1.5, 16, 12, -8],
  ];

  // still: fully lit at once (admin preview). Returns update() for new settings and pick() for clicks.
  window.PortraitStage = (stage, settings, { still = false } = {}) => {
    let hero = settings;
    let box = null; // where the photo currently sits
    let started = false;
    let loaded = '';

    const layer = (className) => {
      const el = document.createElement('div');
      el.className = className;
      stage.append(el);
      return el;
    };
    const dim = layer('absolute inset-0');
    const beam = layer('absolute inset-0 will-change-[opacity]');
    const haze = layer('absolute inset-0 will-change-[opacity]');
    const dust = layer('pointer-events-none absolute inset-0');
    [dim, beam, haze].forEach((el) => { el.style.opacity = '0'; });

    const photo = new Image();
    const copies = [dim, beam].map((parent) => {
      const img = document.createElement('img');
      img.alt = '';
      img.draggable = false;
      img.style.position = 'absolute';
      img.style.maxWidth = 'none';
      parent.append(img);
      return img;
    });

    // cover + zoom + focus for the photo, then the cone from a top corner to the light point
    const layout = () => {
      const w = stage.clientWidth, h = stage.clientHeight;
      if (!w || !h || !photo.naturalWidth) return false;
      const right = hero.side === 'right';
      const scale = Math.max(w / photo.naturalWidth, h / photo.naturalHeight) * hero.zoom;
      const dw = photo.naturalWidth * scale, dh = photo.naturalHeight * scale;
      const left = (w - dw) * (hero.focusX / 100), top = (h - dh) * (hero.focusY / 100);
      box = { left, top, dw, dh };
      copies.forEach((img) => Object.assign(img.style, { left: `${left}px`, top: `${top}px`, width: `${dw}px`, height: `${dh}px` }));

      const apexX = right ? w : 0;
      const dx = left + (hero.lightX / 100) * dw - apexX;
      const dy = top + (hero.lightY / 100) * dh;
      const deg = ((Math.atan2(dx, -dy) * 180) / Math.PI + 360) % 360; // clockwise from "up"
      const s = hero.spread;
      const corner = right ? '100%' : '0%';
      const mask = `conic-gradient(from ${(deg - s / 2 + 360) % 360}deg at ${corner} 0%, transparent 0deg, rgba(0,0,0,0.5) ${s * 0.19}deg, black ${s * 0.4}deg, black ${s * 0.6}deg, rgba(0,0,0,0.5) ${s * 0.81}deg, transparent ${s}deg, transparent 360deg)`;
      [beam, haze].forEach((el) => { el.style.webkitMaskImage = mask; el.style.maskImage = mask; });
      haze.style.background = `radial-gradient(circle at ${corner} 0%, rgba(210,228,255,0.22), rgba(150,200,255,0.07) 55%, transparent 80%)`;

      const dist = Math.hypot(dx, dy);
      dust.replaceChildren();
      MOTES.forEach(([t, o, size, duration, mx, my]) => {
        const r = dist * (0.15 + t * 1.1);
        const a = ((deg + o * s * 0.35) * Math.PI) / 180;
        const x = apexX + Math.sin(a) * r, y = -Math.cos(a) * r;
        if (x < 0 || y < 0 || x > w || y > h) return;
        const mote = document.createElement('span');
        mote.className = 'mote absolute rounded-full bg-white/60';
        mote.style.cssText = `left:${x}px;top:${y}px;width:${size}px;height:${size}px;--d:${duration}s;--dx:${mx}px;--dy:${my}px`;
        dust.append(mote);
      });
      return true;
    };

    // lamp start: the cone climbs to full strength while it flutters, then the flutter dies out
    const light = () => {
      if (still || reduced) {
        dim.style.opacity = '0.22';
        beam.style.opacity = '1';
        haze.style.opacity = '0.9';
        return;
      }
      const start = performance.now();
      let target = Math.random(), noise = target, nextPick = 0;
      const smooth = (x) => x * x * (3 - 2 * x);
      const loop = (now) => {
        requestAnimationFrame(loop);
        const t = (now - start) / 1000;
        dim.style.opacity = String(0.22 * smooth(Math.min(1, t / 1.2)));
        if (t < 0.5) return;
        const base = smooth(Math.min(1, (t - 0.5) / 3.2));
        if (now > nextPick) { target = Math.random(); nextPick = now + 45 + Math.random() * 110; }
        noise += (target - noise) * 0.35;
        let level = 0.1 + 0.9 * base - 0.6 * Math.pow(1 - base, 1.3) * noise;
        if (base >= 1) level = 1 - (0.008 * (1 + Math.sin(t * 4.4))) / 2;
        level = Math.max(0, Math.min(1, level));
        beam.style.opacity = String(level);
        haze.style.opacity = String(level * 0.9);
      };
      requestAnimationFrame(loop);
    };

    const draw = () => {
      if (layout() && !started) { started = true; light(); }
    };
    const load = () => {
      stage.style.visibility = hero.photo ? '' : 'hidden';
      if (!hero.photo || hero.photo === loaded) { draw(); return; }
      loaded = hero.photo;
      photo.src = hero.photo;
    };
    photo.onload = () => {
      copies.forEach((img) => { img.src = photo.src; });
      draw();
    };
    if ('ResizeObserver' in window) new ResizeObserver(draw).observe(stage);
    load();

    return {
      update(next) { hero = next; load(); },
      // the clicked point as a percentage of the photo itself
      pick(clientX, clientY) {
        if (!box) return null;
        const r = stage.getBoundingClientRect();
        const percent = (v) => Math.round(Math.max(0, Math.min(100, v * 100)));
        return { x: percent((clientX - r.left - box.left) / box.dw), y: percent((clientY - r.top - box.top) / box.dh) };
      },
    };
  };

  const heroStage = document.querySelector('[data-hero]');
  if (heroStage) window.PortraitStage(heroStage, JSON.parse(heroStage.dataset.hero));
})();
