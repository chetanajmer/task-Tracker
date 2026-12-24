/* Shows notifications while the app is closed. It keeps no copies of pages. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('push', (e) => {
  let m = {}; try { m = e.data.json(); } catch { /* shown with the default text */ }
  e.waitUntil((async () => {
    await self.registration.showNotification(m.title || 'Task Tracker', { body: m.body || 'You have a new message.', icon: '/icon-192.png', badge: '/badge.png', tag: 'alert-' + (m.id || 0), renotify: true, requireInteraction: true, silent: false, vibrate: [400, 150, 400, 150, 700], data: { url: m.url || '/alerts' } });
    if (self.navigator.setAppBadge) self.navigator.setAppBadge().catch(() => {});
    (await self.clients.matchAll({ type: 'window' })).forEach((c) => c.postMessage({ alert: m }));
  })());
});
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const url = new URL(e.notification.data?.url || '/alerts', self.location.origin);
  e.waitUntil((async () => {
    const open = (await self.clients.matchAll({ type: 'window', includeUncontrolled: true }))[0];
    if (open) { await open.focus(); try { await open.navigate(url.href); return; } catch { /* open a new one instead */ } }
    await self.clients.openWindow(url.href);
  })());
});
