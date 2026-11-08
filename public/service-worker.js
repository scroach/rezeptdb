const CACHE_NAME = 'rezeptdb-static-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [
	OFFLINE_URL,
	'/manifest.json',
	'/css/rezeptdb.css',
	'/css/form.css',
	'/css/login.css',
	'/js/custom.js',
	'/js/form.js',
	'/images/noimage.png'
];

self.addEventListener('install', function (event) {
	event.waitUntil(
		caches.open(CACHE_NAME)
			.then(function (cache) {
				return cache.addAll(PRECACHE_URLS);
			})
			.then(function () {
				return self.skipWaiting();
			})
	);
});

self.addEventListener('activate', function (event) {
	event.waitUntil(
		caches.keys()
			.then(function (keys) {
				return Promise.all(keys.filter(function (key) {
					return key !== CACHE_NAME;
				}).map(function (key) {
					return caches.delete(key);
				}));
			})
			.then(function () {
				return self.clients.claim();
			})
	);
});

self.addEventListener('fetch', function (event) {
	const request = event.request;
	if (request.method !== 'GET') {
		return;
	}

	const url = new URL(request.url);
	if (url.origin !== self.location.origin) {
		return;
	}

	// Never cache authenticated HTML; fall back to the offline page instead.
	if (request.mode === 'navigate') {
		event.respondWith(
			fetch(request).catch(function () {
				return caches.match(OFFLINE_URL);
			})
		);
		return;
	}

	// Cache static assets only. Uploaded images and generated thumbnails are
	// intentionally excluded so user content is not persisted in the cache.
	if (url.pathname.startsWith('/css/')
		|| url.pathname.startsWith('/js/')
		|| url.pathname.startsWith('/images/')
		|| url.pathname.startsWith('/unitegallery/')) {
		event.respondWith(
			fetch(request).then(function (response) {
				if (response.ok) {
					const copy = response.clone();
					caches.open(CACHE_NAME).then(function (cache) {
						cache.put(request, copy);
					});
				}

				return response;
			}).catch(function () {
				return caches.match(request);
			})
		);
	}
});
