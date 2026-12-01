/* Brothers Electronics PWA service worker.
   Exists so browsers offer "Install app". It caches nothing on purpose: prices and stock must always be live,
   so every request goes straight to the network as if there were no service worker. */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (event) { event.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function () { /* network only: let the browser handle the request */ });
