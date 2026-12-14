(function(){
    var installBtn = document.getElementById('profile-install-btn');
    var installedMsg = document.getElementById('profile-install-done');
    if (!installBtn || !installedMsg) return;
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone) {
        installBtn.style.display = 'none';
        installedMsg.style.display = '';
        return;
    }
    window.addEventListener('beforeinstallprompt', function(){
        installBtn.style.display = '';
        installedMsg.style.display = 'none';
    });
    window.addEventListener('appinstalled', function(){
        installBtn.style.display = 'none';
        installedMsg.style.display = '';
    });
    if (typeof window.__pwaInstallReady !== 'undefined') {
        installBtn.style.display = '';
        installedMsg.style.display = 'none';
    }
})();
