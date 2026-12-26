// 2D cinema hall: lights go down, curtains open, dust falls through the projector beam.
(() => {
  'use strict';
  const hall = document.querySelector('[data-theater]');
  if (!hall) return;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hall3d = document.querySelector('[data-hall3d]');
  const webgl = () => {
    try {
      const canvas = document.createElement('canvas');
      return !!(canvas.getContext('webgl2') || canvas.getContext('webgl'));
    } catch {
      return false;
    }
  };

  hall.querySelector('[data-fullscreen]').addEventListener('click', () => {
    if (hall.requestFullscreen) hall.requestFullscreen().catch(() => {});
  });

  const play = () => {
    hall.dataset.stage = 'playing';
    const video = hall.querySelector('video');
    if (video) video.play().catch(() => {});
    const embed = hall.querySelector('template[data-embed]');
    if (embed) hall.querySelector('[data-screen]').replaceChildren(embed.content.cloneNode(true));
  };

  // Also the fallback when the 3D hall cannot start.
  const start2d = () => {
    if (hall3d) hall3d.hidden = true;
    hall.hidden = false;
    if (reduced) {
      play();
      return;
    }
    setTimeout(() => { hall.dataset.stage = 'curtains'; }, 900);
    setTimeout(play, 3000);

    const canvas = hall.querySelector('[data-dust]');
    const context = canvas.getContext('2d');
    if (!context) return;
    const resize = () => {
      canvas.width = canvas.clientWidth;
      canvas.height = canvas.clientHeight;
    };
    resize();
    window.addEventListener('resize', resize);

    const motes = Array.from({ length: 70 }, () => ({
      x: Math.random(), y: Math.random(), r: Math.random() * 1.6 + 0.4,
      v: Math.random() * 0.00025 + 0.00005, o: Math.random() * 0.5 + 0.15,
    }));
    const tick = () => {
      requestAnimationFrame(tick);
      context.clearRect(0, 0, canvas.width, canvas.height);
      motes.forEach((m) => {
        m.y -= m.v;
        m.x += Math.sin(m.y * 20 + m.x * 6) * 0.00015;
        if (m.y < 0) { m.y = 1; m.x = Math.random(); }
        context.fillStyle = `rgba(232,237,245,${m.o})`;
        context.beginPath();
        context.arc(m.x * canvas.width, m.y * canvas.height, m.r, 0, Math.PI * 2);
        context.fill();
      });
    };
    tick();
  };

  if (!hall3d || reduced || !webgl()) {
    start2d();
    return;
  }
  hall.hidden = true;
  hall3d.hidden = false;
  window.startCinema2d = start2d;
  const script = document.createElement('script');
  script.src = hall3d.dataset.script;
  script.onerror = start2d;
  document.body.appendChild(script);
})();
