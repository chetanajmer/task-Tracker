/* Forms marked data-live are sent in the background and the page refreshes in place.
   Everything also works as ordinary forms if this file does not load. */
(() => {
  const $ = (s, r = document) => r.querySelector(s), live = () => $('#live');
  let busy = false;

  const say = (text) => { const p = document.createElement('p'); p.className = 'toast bad'; p.setAttribute('role', 'alert'); p.textContent = text; live().prepend(p); fade(); };
  const fade = () => document.querySelectorAll('.toast').forEach((t) => setTimeout(() => t.remove(), 4200));

  function show(html, url) {
    const page = new DOMParser().parseFromString(html, 'text/html'), next = page.getElementById('live');
    if (!next || !!$('.nav') !== !!page.querySelector('.nav')) { location.href = url; return false; }
    const open = [...document.querySelectorAll('details[open][id]')].map((d) => d.id);
    live().replaceWith(next); document.title = page.title;
    open.forEach((id) => { const d = document.getElementById(id); if (d && !d.classList.contains('answer')) d.open = true; });
    ready(); document.dispatchEvent(new Event('swapped')); return true;
  }

  // Phone photos are large; shrink them first so they upload quickly on mobile data.
  async function shrink(file) {
    if (!file.type.startsWith('image/') || file.size < 400000) return file;
    try {
      const img = await createImageBitmap(file, { imageOrientation: 'from-image' }), k = Math.min(1, 1600 / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = img.width * k; c.height = img.height * k; c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.82)); return blob ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;
    } catch { return file; }
  }

  document.addEventListener('submit', async (e) => {
    const form = e.target; if (form.dataset.ask && !confirm(form.dataset.ask)) { e.preventDefault(); return; }
    if (!('live' in form.dataset)) return;
    e.preventDefault(); if (busy) return; busy = true;
    const by = e.submitter, quick = form.id === 'quick';
    const data = new FormData(form); if (by && by.name) data.append(by.name, by.value);
    if ('tick' in form.dataset) form.closest('li').classList.toggle('done');
    if (by) { by.disabled = true; by.classList.add('wait'); }
    try {
      const files = data.getAll('photos[]').filter((f) => f.size); data.delete('photos[]');
      for (const f of files) data.append('photos[]', await shrink(f));
      const res = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'text/html' }, credentials: 'same-origin' });
      if (res.status === 419) { location.reload(); return; }
      if (!res.ok) throw new Error(res.status === 413 ? 'Those photos are too big. Try fewer at once.' : 'That didn’t save. Please try again.');
      const html = await res.text(), page = new DOMParser().parseFromString(html, 'text/html'), bad = page.querySelector('.toast.bad');
      if (bad && form.closest('dialog')) { // keep what was typed and say what is wrong
        let p = $('.error', form); if (!p) { p = document.createElement('p'); p.className = 'error'; p.setAttribute('role', 'alert'); $('.grab', form).after(p); } p.textContent = bad.textContent.trim(); p.scrollIntoView({ block: 'nearest' });
        if (by) { by.disabled = false; by.classList.remove('wait'); } return;
      }
      const y = scrollY; if (show(html, res.url)) { if (res.url.split('#')[0] !== location.href.split('#')[0]) { history.pushState(null, '', res.url); scrollTo(0, 0); } else scrollTo(0, y); if (quick) $('#quick-title')?.focus({ preventScroll: true }); }
    } catch (err) {
      const text = err instanceof TypeError ? 'No internet. Nothing was lost, please try again.' : err.message;
      if ('tick' in form.dataset) form.closest('li').classList.toggle('done'); if (by) { by.disabled = false; by.classList.remove('wait'); }
      const box = form.closest('dialog'); box ? alert(text) : say(text);
    } finally { busy = false; }
  });

  document.addEventListener('click', (e) => {
    const t = e.target, open = t.closest('[data-open]'), fill = t.closest('[data-fill]'), pic = t.closest('[data-photo]');
    if (open) { const d = document.getElementById(open.dataset.open); d.showModal(); return; }
    if (t.closest('[data-close]') || t.tagName === 'DIALOG') { t.closest('dialog').close(); return; }
    if (fill) { const i = $('#quick-title'); i.value = fill.dataset.fill + (i.value && !i.value.startsWith(fill.dataset.fill) ? ' ' + i.value : ''); i.focus(); return; }
    if (pic) { e.preventDefault(); const d = document.createElement('dialog'); d.className = 'photo'; d.innerHTML = '<img alt=""><button class="btn icon" data-close aria-label="Close">×</button>'; $('img', d).src = pic.href; d.addEventListener('close', () => d.remove()); document.body.append(d); d.showModal(); return; }
  });

  document.addEventListener('change', (e) => {
    const t = e.target;
    if (t.dataset.goto && t.value) location.href = t.dataset.goto + t.value;
    if (t.dataset.keep) sessionStorage.setItem('keep-' + t.dataset.keep, t.value);
    if (t.type === 'file') { const box = t.closest('.pics'); box.querySelectorAll('.new').forEach((n) => n.remove()); [...t.files].forEach((f) => { const i = new Image(); i.className = 'new'; i.alt = 'New photo'; i.src = URL.createObjectURL(f); box.insertBefore(i, t.closest('.addpic')); }); }
  });

  function ready() {
    fade(); document.querySelectorAll('[data-keep]').forEach((s) => { const v = sessionStorage.getItem('keep-' + s.dataset.keep); if (v && [...s.options].some((o) => o.value === v)) s.value = v; });
  }
  ready();

  // Date fields open their calendar from anywhere on the label
  document.addEventListener('click', (e) => { const l = e.target.closest('.pickday'), i = l && $('input', l); if (i && e.target !== i) { e.preventDefault(); try { i.showPicker(); } catch { i.focus(); } } });

  // New reports appear by themselves while the page is open and nobody is typing
  setInterval(async () => {
    if (!live().dataset.poll || busy || document.hidden || $('dialog[open]') || $('.answer[open]')) return;
    try { const r = await fetch(location.href, { headers: { Accept: 'text/html' } }); if (r.ok && !busy && !$('dialog[open]') && !$('.answer[open]')) { const y = scrollY; if (show(await r.text(), r.url)) scrollTo(0, y); } } catch { /* offline, try again later */ }
  }, 45000);
  addEventListener('popstate', () => location.reload());
})();
