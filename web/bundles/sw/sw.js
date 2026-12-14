'use strict';

importScripts('/workbox-sw.prod.v2.1.3.js');

const workbox = new WorkboxSW({skipWaiting: false, clientsClaim: true});
self.addEventListener('message', function (event) {
    if (event.data && event.data.action === 'skipWaiting') self.skipWaiting();
});
self.addEventListener('activate', function (event) {
    const previous = ['hl-static-v1', 'hl-pages-v1', 'hl-static-v2', 'hl-pages-v2'];
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (key) { return previous.includes(key); })
            .map(function (key) { return caches.delete(key); }));
    }));
});
workbox.router.registerRoute(
    /\/bundles\/.+\.(css|js|woff2?|svg|png|jpg|ico)(\?.*)?$/,
    workbox.strategies.staleWhileRevalidate({
        cacheName: 'hl-static-v3-tabler',
        cacheExpiration: {maxEntries: 80, maxAgeSeconds: 60 * 60 * 24 * 30},
    })
);
workbox.router.registerRoute(/^\//, workbox.strategies.networkFirst({
    cacheName: 'hl-pages-v3-tabler',
    cacheExpiration: {maxEntries: 30, maxAgeSeconds: 60 * 60 * 24},
}));
