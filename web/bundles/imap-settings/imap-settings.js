(function () {
    'use strict';

    // Connection test with the values in the form; the form already carries the CSRF token
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('btn-imap-test');
        var result = document.getElementById('imap-test-result');
        var form = document.getElementById('imap-settings-form');
        if (!btn || !result || !form) return;

        var label = btn.innerHTML;
        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>' + btn.textContent.trim();
            result.style.display = 'none';

            fetch(btn.dataset.url, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    result.className = 'mt-3 alert ' + (json.ok ? 'alert-success' : 'alert-danger');
                    result.textContent = json.message;
                    result.style.display = '';
                })
                .catch(function () {
                    result.className = 'mt-3 alert alert-danger';
                    result.textContent = btn.dataset.requestFailed;
                    result.style.display = '';
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.innerHTML = label;
                });
        });
    });
}());
