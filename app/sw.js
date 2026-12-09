/* Service worker do app 28 Dias em Casa — V1 simples.
 *
 * Só guarda em cache os ficheiros estáticos (CSS, JS, ícones, imagens,
 * manifest). Páginas PHP e chamadas à API passam sempre pela rede, para
 * nunca servir uma sessão ou um progresso desatualizado.
 */
const CACHE_NAME = 'app28-v1';
const STATIC_ASSETS = [
  '/app/style.css',
  '/app/app.js',
  '/app/treino.js',
  '/app/manifest.json',
  '/app/icons/icon-192.png',
  '/app/icons/icon-512.png',
  '/app/icons/apple-touch-icon.png',
  '/app/img/agachamento.webp',
  '/app/img/flexao-inclinada.webp',
  '/app/img/ponte-gluteos.webp',
  '/app/img/bird-dog.webp',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .then(() => self.skipWaiting())
      .catch(() => undefined)
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);
  const isStatic = url.origin === self.location.origin
    && (url.pathname.startsWith('/app/icons/')
      || url.pathname.startsWith('/app/img/')
      || STATIC_ASSETS.includes(url.pathname));
  if (event.request.method !== 'GET' || !isStatic) {
    return; // rede, sem cache (PHP, API, páginas)
  }
  event.respondWith(
    caches.match(event.request).then((cached) => {
      if (cached) {
        return cached;
      }
      return fetch(event.request).then((response) => {
        if (response && response.ok) {
          const copy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
        }
        return response;
      });
    })
  );
});
