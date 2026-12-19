const CACHE_NAME = 'rayfood-pos-v6';
const PRECACHE = [
  '/themes/default/css/custom.css',
  '/themes/default/fonts/fontawesome/fontawesome.css',
  '/themes/default/fonts/lab/lab.css'
];

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).catch(() => {})
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((names) =>
      Promise.all(names.filter((n) => n !== CACHE_NAME).map((n) => caches.delete(n)))
    ).then(() => self.clients.claim())
  );
});

function isApiRequest(url) {
  return url.pathname.startsWith('/api/');
}

function isHashedAsset(url) {
  return url.pathname.startsWith('/build/assets/');
}

function isHtmlNavigation(request) {
  return request.mode === 'navigate' ||
    (request.headers.get('accept') || '').includes('text/html');
}

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Always network for API + HTML so deploys and live data stay fresh
  if (isApiRequest(url) || isHtmlNavigation(request)) {
    event.respondWith(fetch(request));
    return;
  }

  // Hashed Vite assets: cache-first (filenames change on every build)
  if (isHashedAsset(url)) {
    event.respondWith(
      caches.open(CACHE_NAME).then(async (cache) => {
        const cached = await cache.match(request);
        if (cached) return cached;
        const response = await fetch(request);
        if (response && response.ok) {
          cache.put(request, response.clone());
        }
        return response;
      }).catch(() => fetch(request))
    );
    return;
  }

  // Other static files: stale-while-revalidate
  event.respondWith(
    caches.open(CACHE_NAME).then(async (cache) => {
      const cached = await cache.match(request);
      const networkPromise = fetch(request).then((response) => {
        if (response && response.ok) {
          cache.put(request, response.clone());
        }
        return response;
      }).catch(() => cached);
      return cached || networkPromise;
    })
  );
});

// FCM / Web Push — must live on the controlling PWA SW (especially iOS)
self.addEventListener('push', (event) => {
  if (!event.data) return;

  let payload;
  try {
    payload = event.data.json();
  } catch (e) {
    payload = { notification: { title: 'New Notification', body: event.data.text() } };
  }

  const notificationTitle = payload.notification?.title || payload.data?.title || 'Notification';
  const notificationBody = payload.notification?.body || payload.data?.body || '';
  const topicName = payload.data?.topicName || payload.data?.topicname || '';
  const targetUrl = payload.data?.url || payload.fcmOptions?.link || payload.notification?.click_action || '/online';

  // Admin new-order alerts stay on the admin panel. Customer PWAs show only
  // notifications sent from Promo → Push Notifications.
  if (topicName === 'new-order-found' || topicName === 'order-polling' || String(targetUrl).indexOf('/admin') === 0) {
    return;
  }

  const notificationOptions = {
    body: notificationBody,
    icon: '/images/default/firebase-logo.png',
    badge: '/images/default/firebase-logo.png',
    silent: false,
    vibrate: [200, 100, 200],
    renotify: true,
    timestamp: Date.now(),
    requireInteraction: true,
    tag: 'customer-push-' + Date.now(),
    data: {
      url: targetUrl,
      topicName: payload.data?.topicName || payload.data?.topicname || ''
    }
  };

  event.waitUntil(
    self.registration.showNotification(notificationTitle, notificationOptions)
  );
});

self.addEventListener('message', (event) => {
  if (event.data?.type === 'SHOW_NOTIFICATION' && event.data.title) {
    const options = event.data.options || {};
    if (typeof options.silent === 'undefined') options.silent = false;
    if (typeof options.requireInteraction === 'undefined') options.requireInteraction = true;
    self.registration.showNotification(event.data.title, options).catch(() => {});
  }
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  let urlToOpen = event.notification.data?.url || '/online';
  if (String(urlToOpen).indexOf('/admin') === 0) {
    urlToOpen = '/online';
  }
  const fullUrl = new URL(urlToOpen, self.location.origin).href;
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        if (new URL(client.url).origin === self.location.origin) {
          return client.focus().then(() => {
            if (typeof client.navigate === 'function') {
              return client.navigate(fullUrl);
            }
            client.postMessage({ type: 'NAVIGATE', url: urlToOpen });
            return client;
          }).catch(() => clients.openWindow(fullUrl));
        }
      }
      return clients.openWindow(fullUrl);
    })
  );
});
