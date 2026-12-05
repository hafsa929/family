// عامل الخدمة: يحفظ الملفات الثابتة فقط (التصميم والأيقونات والصور)
// صفحات المنظومة لا تُحفظ أبداً، لأنها تحتوي بيانات مالية ويجب أن تكون محدّثة دائماً.
const VERSION = 'takaful-v11';
const STATIC = [
  '/offline.html',
  '/css/app.css?v=22',
  '/js/app.js?v=18',
  '/icons/icon-192.png',
  '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  // الصفحات: من الشبكة دائماً، وعند انقطاع الإنترنت تظهر صفحة "لا يوجد اتصال"
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }

  // الملفات الثابتة من نفس الموقع: من الحفظ أولاً ثم الشبكة
  if (url.origin === location.origin && /^\/(css|js|icons|images)\//.test(url.pathname)) {
    e.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        if (res.ok) {
          const copy = res.clone();
          caches.open(VERSION).then((c) => c.put(req, copy));
        }
        return res;
      }))
    );
  }
});
