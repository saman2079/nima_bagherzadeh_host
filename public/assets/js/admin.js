// Admin panel behaviour: confirm dialogs, unsaved-changes warning, chunked uploads,
// the video series of an article, extra video qualities and the hero preview.
(() => {
  'use strict';
  const CHUNK = 900 * 1024; // below the default request limits of Nginx and PHP
  const csrf = document.querySelector('meta[name="csrf"]').content;
  let dirty = false;
  let uploading = 0;

  const changed = (element) => {
    dirty = true;
    element.dispatchEvent(new Event('input', { bubbles: true }));
  };

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
      return;
    }
    if (uploading > 0) {
      e.preventDefault();
      window.alert('آپلود هنوز تمام نشده است.');
      return;
    }
    dirty = false;
  });
  document.querySelectorAll('form[data-guard]').forEach((form) => {
    form.addEventListener('input', () => { dirty = true; });
  });
  window.addEventListener('beforeunload', (e) => {
    if (dirty || uploading > 0) e.preventDefault();
  });

  // --- chunked upload ---
  async function upload(file, onProgress) {
    const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');
    let offset = 0;
    let failures = 0;
    while (offset < file.size) {
      let response, data;
      try {
        response = await fetch(`/admin/upload?id=${id}&offset=${offset}&total=${file.size}`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/octet-stream', 'X-CSRF-Token': csrf },
          body: file.slice(offset, offset + CHUNK),
        });
        data = await response.json();
      } catch {
        failures += 1; // network hiccup: try the same chunk again
        if (failures > 4) throw new Error('آپلود قطع شد. اینترنت را بررسی کن.');
        await new Promise((done) => setTimeout(done, 1000 * failures));
        continue;
      }
      if (response.status === 409) { offset = data.size; continue; }
      if (!response.ok) throw new Error(data.error || 'آپلود ناموفق بود.');
      if (data.url) return data.url;
      failures = 0;
      offset = data.size;
      onProgress(Math.floor((offset / file.size) * 100));
    }
    throw new Error('آپلود ناموفق بود.');
  }

  // the duration comes from the chosen file, so the admin does not have to type it
  function readDuration(file) {
    const url = URL.createObjectURL(file);
    const video = document.createElement('video');
    video.preload = 'metadata';
    video.onloadedmetadata = () => {
      if (Number.isFinite(video.duration)) {
        const total = Math.round(video.duration);
        document.querySelector('[name="minutes"]').value = Math.floor(total / 60);
        document.querySelector('[name="seconds"]').value = total % 60;
      }
      URL.revokeObjectURL(url);
    };
    video.src = url;
  }

  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-upload]');
    if (!button) return;
    const target = button.dataset.upload
      ? document.getElementById(button.dataset.upload)
      : button.closest('[data-row]').querySelector('[data-url]');
    const picker = document.createElement('input');
    picker.type = 'file';
    picker.accept = button.dataset.accept;
    picker.onchange = async () => {
      const file = picker.files[0];
      if (!file) return;
      const label = button.textContent;
      button.disabled = true;
      uploading += 1;
      try {
        if ('video' in button.dataset) readDuration(file);
        button.textContent = 'در حال آپلود…';
        target.value = await upload(file, (percent) => {
          button.textContent = `در حال آپلود… ${percent.toLocaleString('fa-IR')}٪`;
        });
        if ('video' in button.dataset) document.querySelector('[name="provider"]').value = 'file';
        changed(target);
      } catch (error) {
        window.alert(error.message);
      } finally {
        uploading -= 1;
        button.disabled = false;
        button.textContent = label;
      }
    };
    picker.click();
  });

  // --- image previews ---
  document.querySelectorAll('[data-preview]').forEach((image) => {
    const input = document.getElementById(image.dataset.preview);
    const show = () => {
      image.hidden = !input.value;
      if (input.value) image.src = input.value;
    };
    input.addEventListener('input', show);
    show();
  });

  // --- video series of an article ---
  const series = document.querySelector('[data-series]');
  if (series) {
    const videos = JSON.parse(series.dataset.videos);
    const field = series.querySelector('[name="video_ids"]');
    const titles = new Map(videos.map((v) => [v.id, v.title]));
    let ids = JSON.parse(field.value).filter((id) => titles.has(id));

    const make = (tag, className, text) => {
      const element = document.createElement(tag);
      element.className = className;
      if (text !== undefined) element.textContent = text;
      return element;
    };
    const action = (label, symbol, className, run) => {
      const button = make('button', `p-1 ${className}`, symbol);
      button.type = 'button';
      button.setAttribute('aria-label', label);
      button.onclick = () => { run(); render(); changed(field); };
      return button;
    };
    const swap = (a, b) => {
      if (b < 0 || b >= ids.length) return;
      [ids[a], ids[b]] = [ids[b], ids[a]];
    };
    const render = () => {
      field.value = JSON.stringify(ids);
      series.querySelector('[data-chosen]').replaceChildren(...ids.map((id, i) => {
        const item = make('li', 'flex items-center gap-2 rounded-lg bg-surface-2 px-3 py-2');
        item.append(
          make('span', 'w-6 text-sm text-haze', (i + 1).toLocaleString('fa-IR')),
          make('span', 'flex-1 truncate', titles.get(id)),
          action('بالا', '↑', 'text-muted', () => swap(i, i - 1)),
          action('پایین', '↓', 'text-muted', () => swap(i, i + 1)),
          action('حذف', '✕', 'text-red-300', () => ids.splice(i, 1)),
        );
        return item;
      }));
      series.querySelector('[data-available]').replaceChildren(...videos.filter((v) => !ids.includes(v.id)).map((v) => {
        const button = action('افزودن', `+ ${v.title}`, 'rounded-xl border border-steel/50 px-4 py-2 text-sm', () => ids.push(v.id));
        return button;
      }));
    };
    render();
  }

  // --- extra qualities of a video ---
  const qualities = document.querySelector('[data-qualities]');
  if (qualities) {
    const field = qualities.querySelector('[name="qualities"]');
    const rows = qualities.querySelector('[data-rows]');
    const template = qualities.querySelector('template');
    const save = () => {
      field.value = JSON.stringify(Array.from(rows.children, (row) => ({
        label: row.querySelector('[data-label]').value,
        url: row.querySelector('[data-url]').value.trim(),
      })).filter((q) => q.url));
    };
    const add = (quality) => {
      const row = template.content.firstElementChild.cloneNode(true);
      row.querySelector('[data-label]').value = quality.label;
      row.querySelector('[data-url]').value = quality.url;
      row.querySelector('[data-remove]').onclick = () => { row.remove(); save(); changed(field); };
      rows.append(row);
    };
    let initial = [];
    try { initial = JSON.parse(field.value) || []; } catch { /* keep empty */ }
    initial.forEach(add);
    rows.addEventListener('input', save);
    qualities.querySelector('[data-add]').onclick = () => {
      if (rows.children.length < 6) add({ label: '720p', url: '' });
    };
  }

  // --- hero preview: click the face to aim the light (site.js draws it) ---
  const heroForm = document.querySelector('[data-hero-form]');
  if (heroForm && window.PortraitStage) {
    const preview = heroForm.querySelector('[data-hero-preview]');
    const value = (name) => heroForm.elements[name].value;
    const settings = () => ({
      photo: value('photo').trim(),
      focusX: Number(value('focusX')),
      focusY: Number(value('focusY')),
      zoom: Number(value('zoom')),
      lightX: Number(value('lightX')),
      lightY: Number(value('lightY')),
      spread: Number(value('spread')),
      side: value('side'),
    });
    const stage = window.PortraitStage(preview, settings(), { still: true });
    heroForm.addEventListener('input', () => stage.update(settings()));
    heroForm.addEventListener('change', () => stage.update(settings()));
    preview.addEventListener('pointerdown', (e) => {
      const point = stage.pick(e.clientX, e.clientY);
      if (!point) return;
      heroForm.elements.lightX.value = point.x;
      heroForm.elements.lightY.value = point.y;
      stage.update(settings());
    });
    heroForm.querySelectorAll('[data-view]').forEach((button) => {
      button.addEventListener('click', () => {
        const phone = button.dataset.view === 'phone';
        ['aspect-[4/5]', 'max-w-xs'].forEach((name) => preview.classList.toggle(name, phone));
        ['aspect-[11/8]', 'max-w-xl'].forEach((name) => preview.classList.toggle(name, !phone));
        heroForm.querySelectorAll('[data-view]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
      });
    });
  }
})();
