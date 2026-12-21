(function () {
    'use strict';

    var messages = {};

    function t(key, params) {
        var text = messages[key] || key;
        Object.keys(params || {}).forEach(function (name) {
            text = text.split('{' + name + '}').join(params[name]);
        });
        return text;
    }

    function post(btn, extra, done, fail) {
        var body = new URLSearchParams();
        body.append(btn.dataset.csrfParam, btn.dataset.csrfToken);
        Object.keys(extra || {}).forEach(function (key) { body.append(key, extra[key]); });
        btn.disabled = true;
        fetch(btn.dataset.url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(done)
            .catch(fail)
            .finally(function () { btn.disabled = false; });
    }

    function showResult(el, message, level) {
        el.className = 'mt-3 alert alert-' + (level || 'info');
        el.textContent = message;
        el.style.display = '';
    }

    // Configured card: test message and toggle of the edit form
    function initStatusCard() {
        var btnTest = document.getElementById('btn-tg-test');
        var btnEdit = document.getElementById('btn-tg-edit');
        var editCard = document.getElementById('tg-edit-card');
        var resultDiv = document.getElementById('tg-test-result');

        if (btnEdit && editCard) {
            btnEdit.addEventListener('click', function () {
                editCard.style.display = editCard.style.display === 'none' ? '' : 'none';
            });
        }

        if (btnTest && resultDiv) {
            btnTest.addEventListener('click', function () {
                resultDiv.style.display = 'none';
                post(btnTest, {}, function (data) {
                    showResult(resultDiv, data.message, data.ok ? 'success' : 'danger');
                }, function () {
                    showResult(resultDiv, t('request-failed'), 'danger');
                });
            });
        }
    }

    // Setup form: verify bot, Telegram link, /start confirmation, test
    function initForm() {
        var verifyBtn = document.getElementById('btn-tg-verify');
        if (!verifyBtn) return;

        var form = verifyBtn.closest('form');
        // A token is already saved: an empty field means "use the saved one", the server reads it
        var hasToken = form.dataset.hasToken === '1';
        var result = document.getElementById('tg-inline-test-result');
        var tokenHash = '';

        function show(message, level) { showResult(result, message, level); }
        function failed() { show(t('request-failed'), 'danger'); }
        function token() { return form.querySelector('[name="telegram_bot_token"]').value.trim(); }
        function tokenParams() { return token() !== '' ? { telegram_bot_token: token() } : {}; }

        verifyBtn.addEventListener('click', function () {
            if (!token() && !hasToken) { show(t('token-required'), 'warning'); return; }
            show(t('verifying'), 'info');
            post(verifyBtn, tokenParams(), function (data) {
                show(data.ok ? t('verified', { username: data.username || '' }) : (data.error || t('bot-invalid')), data.ok ? 'success' : 'danger');
            }, failed);
        });

        var linkBtn = document.getElementById('btn-tg-link-start');
        if (linkBtn) linkBtn.addEventListener('click', function () {
            if (!token() && !hasToken) { show(t('verify-first'), 'warning'); return; }
            show(t('linking'), 'info');
            post(linkBtn, tokenParams(), function (data) {
                if (!data.ok) { show(data.error || t('link-failed'), 'danger'); return; }
                tokenHash = data.token_hash || '';
                document.getElementById('tg-deep-link').value = data.deep_link || '';
                document.getElementById('tg-deep-link-open').href = data.deep_link || '#';
                document.getElementById('tg-link-wrap').style.display = '';
                show(t('link-ready'), 'info');
            }, failed);
        });

        var confirmBtn = document.getElementById('btn-tg-link-confirm');
        if (confirmBtn) confirmBtn.addEventListener('click', function () {
            if (!tokenHash) { show(t('link-first'), 'warning'); return; }
            show(t('confirming'), 'info');
            post(confirmBtn, { token_hash: tokenHash }, function (data) {
                if (data.found) {
                    form.querySelector('[name="telegram_chat_id"]').value = data.chat_id || '';
                    show(t('connected', { chatId: data.chat_id || '' }), 'success');
                    return;
                }
                show(data.error || t('chat-not-found'), 'warning');
            }, failed);
        });

        var testBtn = document.getElementById('btn-test-inline');
        if (testBtn) testBtn.addEventListener('click', function () {
            var chatId = form.querySelector('[name="telegram_chat_id"]').value.trim();
            if ((!token() && !hasToken) || !chatId) { show(t('connect-first'), 'warning'); return; }
            var params = tokenParams();
            params.telegram_chat_id = chatId;
            post(testBtn, params, function (data) {
                show(data.message || (data.ok ? t('sent') : t('send-failed')), data.ok ? 'success' : 'danger');
            }, failed);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('tg-settings');
        if (!root) return;
        try { messages = JSON.parse(root.dataset.messages || '{}'); } catch (e) { messages = {}; }
        initStatusCard();
        initForm();
    });
}());
