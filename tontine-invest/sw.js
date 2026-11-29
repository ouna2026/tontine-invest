const CACHE = 'tontine-invest-v1';
const BASE = 'http://localhost:8080/tontine-invest/';
const FILES = [
  BASE + 'index.php',
  BASE + 'manifest.json',
  BASE + 'logo.png',
  BASE + 'adherent/dashboard.php',
  BASE + 'adherent/projets.php',
  BASE + 'adherent/paiements.php',
  BASE + 'adherent/profil.php',
  BASE + 'adherent/assets/style.css'
];

self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES)).catch(()=>{}));
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
    .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  if(e.request.method !== 'GET') return;
  e.respondWith(
    fetch(e.request).then(res => {
      const copy = res.clone();
      caches.open(CACHE).then(cache => cache.put(e.request, copy));
      return res;
    }).catch(() => caches.match(e.request).then(c => c || caches.match(BASE + 'index.php')))
  );
});