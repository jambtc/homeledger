/* HomeLedger app.js — layout interactions for themes/app */
(function () {
    'use strict';

    // Sidebar overlay toggle on mobile (hamburger button)
    var toggleBtn = document.getElementById('app-sidebar-toggle');
    var sidebar = document.getElementById('app-sidebar');
    var overlay = document.getElementById('app-sidebar-overlay');

    if (toggleBtn && sidebar && overlay) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('app-sidebar--open');
            overlay.classList.toggle('d-none');
        });
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('app-sidebar--open');
            overlay.classList.add('d-none');
        });
    }

    // Dark mode toggle
    var cssmodeSwitch = document.getElementById('cssmodeSwitch');
    if (cssmodeSwitch) {
        cssmodeSwitch.addEventListener('click', function (e) {
            e.preventDefault();
            var url = this.dataset.url || '/users/change-css-mode';
            fetch(url, { credentials: 'same-origin' })
                .then(function () { location.reload(true); })
                .catch(function () { location.reload(true); });
        });
    }

    // Modal backdrop cleanup (same as modal-fixes.js)
    document.addEventListener('DOMContentLoaded', function () {
        var hasOpenModal = document.querySelectorAll('.modal.show').length > 0;
        document.querySelectorAll('.modal-backdrop').forEach(function (el) { el.remove(); });
        if (!hasOpenModal && document.body.classList.contains('modal-open')) {
            document.body.classList.remove('modal-open');
        }
    });

    // SIP-036: prefer portrait orientation in installed PWA.
    // The manifest "orientation": "portrait" is the primary source;
    // this lock is best-effort and silently ignored where unsupported.
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
    if (isStandalone && screen.orientation && typeof screen.orientation.lock === 'function') {
        screen.orientation.lock('portrait').catch(function () {
            // Lock not supported or rejected by the browser — manifest handles it.
        });
    }
})();
