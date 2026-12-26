/* Customer Flutter web FCM worker.
   Reuses the same Firebase project as the website PWA. Config is supplied by
   the Flutter app from /api/frontend/setting (admin Notification settings). */

importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

const CONFIG_CACHE = 'rayyan-flutter-fcm-config';
const CONFIG_URL = '/fcm-config.json';

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

function isStaffAlert(payload) {
  const topicName = payload?.data?.topicName || payload?.data?.topicname || '';
  const targetUrl = payload?.data?.url || payload?.fcmOptions?.link || '';
  return topicName === 'new-order-found' || topicName === 'order-polling' || String(targetUrl).indexOf('/admin') === 0;
}

function showPromoNotification(payload) {
  if (!payload || isStaffAlert(payload)) return Promise.resolve();
  const title = payload.notification?.title || payload.data?.title || 'Notification';
  const body = payload.notification?.body || payload.data?.body || '';
  return self.registration.showNotification(title, {
    body,
    icon: 'icons/Icon-192.png',
    badge: 'icons/Icon-192.png',
    silent: false,
    vibrate: [200, 100, 200],
    renotify: true,
    requireInteraction: true,
    tag: 'customer-push-' + Date.now(),
    data: { url: payload.data?.url || '/' },
  });
}

async function readCachedConfig() {
  try {
    const cache = await caches.open(CONFIG_CACHE);
    const cached = await cache.match(CONFIG_URL);
    if (!cached) return null;
    return cached.json();
  } catch (e) {
    return null;
  }
}

async function saveConfig(config) {
  const cache = await caches.open(CONFIG_CACHE);
  await cache.put(CONFIG_URL, new Response(JSON.stringify(config), {
    headers: { 'Content-Type': 'application/json' },
  }));
}

function initFirebase(config) {
  if (!config || !config.apiKey || !config.projectId || !config.appId) return;
  if (!firebase.apps.length) {
    firebase.initializeApp(config);
  }
  const messaging = firebase.messaging();
  messaging.onBackgroundMessage((payload) => showPromoNotification(payload));
}

self.addEventListener('message', (event) => {
  if (event.data?.type === 'FIREBASE_CONFIG' && event.data.config) {
    event.waitUntil(saveConfig(event.data.config).then(() => initFirebase(event.data.config)));
  }
});

self.addEventListener('push', (event) => {
  if (!event.data) return;
  let payload;
  try {
    payload = event.data.json();
  } catch (e) {
    payload = { notification: { title: 'Notification', body: event.data.text() } };
  }
  event.waitUntil(showPromoNotification(payload));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        client.postMessage({ type: 'OPEN_NOTIFICATIONS' });
        return client.focus();
      }
      return clients.openWindow('./');
    })
  );
});

readCachedConfig().then((config) => {
  if (config) initFirebase(config);
});
