(function () {
  'use strict';

  if (!('serviceWorker' in navigator)) return;

  var overlay    = document.getElementById('pwa-update-overlay');
  var reloadBtn  = document.getElementById('pwa-reload-btn');
  var offlineBanner = document.getElementById('pwa-offline-banner');

  var pendingWorker = null;
  var reloading     = false;

  function showUpdateModal(worker) {
    pendingWorker = worker;
    if (!overlay) return;
    overlay.classList.remove('d-none');
    overlay.style.display = 'flex';
  }

  function applyUpdate() {
    if (!pendingWorker || reloading) return;
    reloading = true;
    pendingWorker.postMessage({ action: 'skipWaiting' });
  }

  if (reloadBtn) {
    reloadBtn.addEventListener('click', applyUpdate);
  }

  navigator.serviceWorker.addEventListener('controllerchange', function () {
    if (reloading) window.location.reload();
  });

  navigator.serviceWorker.register('/sw.js').then(function (reg) {
    if (reg.waiting) {
      showUpdateModal(reg.waiting);
    }

    reg.addEventListener('updatefound', function () {
      var newWorker = reg.installing;
      if (!newWorker) return;
      newWorker.addEventListener('statechange', function () {
        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
          showUpdateModal(newWorker);
        }
      });
    });
  }).catch(function () {});

  function setOnline(isOnline) {
    if (!offlineBanner) return;
    offlineBanner.classList.toggle('d-none', isOnline);
  }

  window.addEventListener('online',  function () { setOnline(true); });
  window.addEventListener('offline', function () { setOnline(false); });
  setOnline(navigator.onLine);

  /* PWA install prompt */
  var deferredPrompt = null;

  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    deferredPrompt = event;
    window.__pwaInstallReady = true;
    var btn = document.getElementById('pwa-install-btn');
    if (btn) btn.classList.remove('d-none');
    var profileBtn = document.getElementById('profile-install-btn');
    var profileDone = document.getElementById('profile-install-done');
    if (profileBtn) { profileBtn.style.display = ''; }
    if (profileDone) { profileDone.style.display = 'none'; }
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    var btn = document.getElementById('pwa-install-btn');
    if (btn) btn.classList.add('d-none');
  });

  window.saveOnDesktop = function () {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function () { deferredPrompt = null; });
  };
}());
