// service-worker.js
const CACHE_NAME = "controle-viagens-v1";
const urlsToCache = [
  "./",
  "./index.html",
  "./logo.png",
  "./manifest.json"
];

// Instala o service worker e adiciona arquivos ao cache
self.addEventListener("install", event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(urlsToCache))
  );
});

// Busca primeiro no cache, depois tenta pela rede
self.addEventListener("fetch", event => {
  event.respondWith(
    caches.match(event.request).then(response => {
      return (
        response ||
        fetch(event.request).catch(() =>
          new Response("Você está offline.", { status: 503 })
        )
      );
    })
  );
});

// Atualiza o cache quando nova versão é instalada
self.addEventListener("activate", event => {
  event.waitUntil(
    caches.keys().then(cacheNames =>
      Promise.all(
        cacheNames.map(name => {
          if (name !== CACHE_NAME) return caches.delete(name);
        })
      )
    )
  );
});
