/* Regista o service worker do app (só ficheiros estáticos em cache). */
(function () {
  if (!('serviceWorker' in navigator)) {
    return;
  }
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('sw.js').catch(function () {
      /* Sem service worker, o app continua a funcionar online. */
    });
  });
})();
