/* Browser notifications: asking for permission, ringing and the blinking strip inside the app. */
(() => {
  const body = document.body; if (!body.dataset.alerts) return;
  const $ = (s) => document.querySelector(s), key = body.dataset.pushKey, me = body.dataset.user, token = $('meta[name=csrf]').content;
  const can = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && !!key;
  const ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  let last = +body.dataset.last || 0, blink, sound, heard = false;
  const title = () => document.title.replace(/^🔔 .*$/, '') || 'Task Tracker';

  /* ---- ring ---- */
  const audio = () => { try { sound ??= new (window.AudioContext || window.webkitAudioContext)(); if (sound.state === 'suspended') sound.resume(); } catch { /* no sound here */ } };
  addEventListener('pointerdown', () => { if (!heard) { heard = true; audio(); } }, { passive: true }); // browsers allow sound only after a touch
  function ring() {
    audio(); if (navigator.vibrate) try { navigator.vibrate([400, 150, 400, 150, 700]); } catch { /* not allowed */ }
    if (!sound || sound.state !== 'running') return;
    const t0 = sound.currentTime;
    [0, .75, 1.5].forEach((at) => [[880, 0], [1175, .14], [880, .28], [1175, .42]].forEach(([f, d]) => {
      const o = sound.createOscillator(), g = sound.createGain(), t = t0 + at + d; o.frequency.value = f; o.type = 'triangle';
      g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(.35, t + .015); g.gain.exponentialRampToValueAtTime(.001, t + .13); o.connect(g).connect(sound.destination); o.start(t); o.stop(t + .14);
    }));
  }

  /* ---- strip and badge ---- */
  function badge(n) { document.querySelectorAll('.nav .dot').forEach((d) => { d.hidden = !n; d.textContent = n > 9 ? '9+' : n; }); if (!n && navigator.clearAppBadge) navigator.clearAppBadge().catch(() => {}); }
  function stop() { clearInterval(blink); blink = 0; $('.ringer')?.remove(); if (ring.title) document.title = ring.title; ring.title = ''; }
  function show(m) {
    if (!m || !m.id || m.id <= last) return; last = m.id; stop(); ring();
    const a = document.createElement('div'); a.className = 'ringer'; a.setAttribute('role', 'alert');
    a.innerHTML = '<a><b></b><span></span></a><button class="btn icon" aria-label="Close">×</button>';
    a.querySelector('b').textContent = m.title; a.querySelector('span').textContent = m.body; a.querySelector('a').href = m.url;
    a.querySelector('button').onclick = stop; body.append(a);
    ring.title = title(); let on = false; blink = setInterval(() => { on = !on; document.title = on ? '🔔 ' + m.title : ring.title; }, 900);
  }
  async function look() { try { const r = await fetch('/alerts/new', { headers: { Accept: 'application/json' } }); if (!r.ok || r.redirected) return; const d = await r.json(); badge(d.unread); if (d.unread) show(d.last); } catch { /* offline */ } }
  setInterval(() => { if (!document.hidden) look(); }, 30000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) look(); });
  if (location.pathname === '/alerts') badge(0);

  /* ---- permission ---- */
  const bytes = (s) => Uint8Array.from(atob((s + '==='.slice((s.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
  async function connect(force) {
    const reg = await navigator.serviceWorker.register('/sw.js'); await navigator.serviceWorker.ready;
    let sub = await reg.pushManager.getSubscription();
    const same = sub && sub.options.applicationServerKey && String(new Uint8Array(sub.options.applicationServerKey)) === String(bytes(key));
    if (sub && !same) { await sub.unsubscribe(); sub = null; }
    const known = sessionStorage.getItem('device'); if (sub && !force && known === me + sub.endpoint) return;
    sub ??= await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(key) });
    const j = sub.toJSON();
    const r = await fetch('/alerts/device', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth }) });
    if (!r.ok) throw new Error('save'); sessionStorage.setItem('device', me + sub.endpoint);
  }
  const state = () => can ? Notification.permission : (ios && !navigator.standalone ? 'ios' : 'none');
  function paint(problem) {
    document.querySelectorAll('[data-push-state]').forEach((e) => { e.hidden = e.dataset.pushState !== (problem || state()); });
  }
  async function turnOn(btn) {
    btn.disabled = true; audio(); let problem = '';
    try { if (await Notification.requestPermission() === 'granted') await connect(true); } catch { problem = 'failed'; }
    btn.disabled = false; paint(problem); const d = $('#ask-push'); if (d.open && !problem) d.close();
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-push-on]'); if (b) turnOn(b);
    if (e.target.closest('.ringer a')) stop();
    const to = e.target.closest('[data-to]'); if (to) $('#notify [name=to]').value = to.dataset.to;
    const say = e.target.closest('[data-say]'); if (say) { const t = $('#notify [name=body]'); t.value = say.dataset.say; t.focus(); }
  });
  document.addEventListener('swapped', () => paint());
  if (can) {
    navigator.serviceWorker.addEventListener('message', (e) => { if (e.data?.alert) { show(e.data.alert); look(); } });
    if (Notification.permission === 'granted') connect().catch(() => {});
  }
  paint();
  // Asked once per visit after logging in, until the person decides.
  if (['default', 'ios'].includes(state()) && !sessionStorage.getItem('asked')) { sessionStorage.setItem('asked', '1'); setTimeout(() => { if (!$('dialog[open]')) $('#ask-push').showModal(); }, 700); }
})();
