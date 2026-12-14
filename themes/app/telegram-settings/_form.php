<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var $prefill bool */
?>

<?php echo Html::beginForm(['save'], 'post'); ?>

<div class="mb-3">
    <label class="form-label"><?= Yii::t('app', 'Bot Token') ?> <span class="text-danger">*</span></label>
    <input type="text" name="telegram_bot_token" class="form-control"
           placeholder="1234567890:ABCDefGhIJKlmNOPqrSTUvwXYZ"
           value="<?= $prefill ? Html::encode($model->telegram_bot_token) : '' ?>"
           autocomplete="off">
    <div class="form-text"><?= Yii::t('app', 'From @BotFather → /newbot') ?></div>
</div>

<div class="d-flex flex-wrap gap-2">
    <button type="button" id="btn-tg-verify" class="btn btn-outline-primary"
            data-url="<?= Url::to(['verify']) ?>"
            data-csrf-param="<?= Yii::$app->request->csrfParam ?>"
            data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <i class="fas fa-check me-1"></i>1) <?= Yii::t('app', 'Verify bot') ?>
    </button>
    <button type="button" id="btn-tg-link-start" class="btn btn-outline-secondary"
            data-url="<?= Url::to(['link-start']) ?>"
            data-csrf-param="<?= Yii::$app->request->csrfParam ?>"
            data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <i class="fas fa-link me-1"></i>2) <?= Yii::t('app', 'Generate link') ?>
    </button>
    <button type="button" id="btn-tg-link-confirm" class="btn btn-outline-success"
            data-url="<?= Url::to(['link-confirm']) ?>"
            data-csrf-param="<?= Yii::$app->request->csrfParam ?>"
            data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <i class="fas fa-plug me-1"></i>3) <?= Yii::t('app', 'Confirm /start') ?>
    </button>
    <?= Html::submitButton(
        '<i class="fas fa-save me-1"></i>' . Yii::t('app', 'Save'),
        ['class' => 'btn btn-primary']
    ) ?>
    <button type="button" id="btn-test-inline" class="btn btn-outline-info"
            data-url="<?= Url::to(['test']) ?>"
            data-csrf-param="<?= Yii::$app->request->csrfParam ?>"
            data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <i class="fas fa-paper-plane me-1"></i><?= Yii::t('app', 'Test') ?>
    </button>
</div>

<div class="mt-3 mb-3">
    <label class="form-label"><?= Yii::t('app', 'Your Chat ID') ?></label>
    <input type="text" name="telegram_chat_id" class="form-control" readonly
           aria-readonly="true"
           placeholder="123456789"
           value="<?= $prefill ? Html::encode($model->telegram_chat_id) : '' ?>">
    <div class="form-text"><?= Yii::t('app', 'Generated after opening the bot link and sending /start.') ?></div>
</div>

<div id="tg-link-wrap" class="mt-3" style="display:none">
    <label class="form-label small text-muted"><?= Yii::t('app', 'Telegram link') ?></label>
    <div class="input-group">
        <input type="text" id="tg-deep-link" class="form-control" readonly>
        <a id="tg-deep-link-open" class="btn btn-outline-primary" target="_blank" rel="noopener">
            <i class="fab fa-telegram-plane me-1"></i><?= Yii::t('app', 'Open') ?>
        </a>
    </div>
</div>

<div id="tg-inline-test-result" class="mt-3" style="display:none"></div>

<?= Html::endForm() ?>

<?php
$this->registerJs(<<<JS
(function () {
    var tokenHash = '';

    function show(message, level) {
        var result = document.getElementById('tg-inline-test-result');
        result.className = 'mt-3 alert alert-' + (level || 'info');
        result.textContent = message;
        result.style.display = '';
    }

    function currentForm() {
        return document.getElementById('btn-tg-verify').closest('form');
    }

    function post(btn, extra, done) {
        var body = new URLSearchParams();
        body.append(btn.dataset.csrfParam, btn.dataset.csrfToken);
        Object.keys(extra || {}).forEach(function (key) { body.append(key, extra[key]); });
        fetch(btn.dataset.url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(done)
            .catch(function () { show('Request failed.', 'danger'); })
            .finally(function () { btn.disabled = false; });
    }

    var verifyBtn = document.getElementById('btn-tg-verify');
    if (verifyBtn) verifyBtn.addEventListener('click', function () {
        var token = currentForm().querySelector('[name="telegram_bot_token"]').value.trim();
        if (!token) { show('Inserisci token bot.', 'warning'); return; }
        verifyBtn.disabled = true;
        show('Verifica bot...', 'info');
        post(verifyBtn, { telegram_bot_token: token }, function (data) {
            show(data.ok ? ('Bot verificato: @' + (data.username || '')) : (data.error || 'Bot non valido.'), data.ok ? 'success' : 'danger');
        });
    });

    var linkBtn = document.getElementById('btn-tg-link-start');
    if (linkBtn) linkBtn.addEventListener('click', function () {
        var token = currentForm().querySelector('[name="telegram_bot_token"]').value.trim();
        if (!token) { show('Verifica prima il bot.', 'warning'); return; }
        linkBtn.disabled = true;
        show('Genero link Telegram...', 'info');
        post(linkBtn, { telegram_bot_token: token }, function (data) {
            if (!data.ok) { show(data.error || 'Link non generato.', 'danger'); return; }
            tokenHash = data.token_hash || '';
            document.getElementById('tg-deep-link').value = data.deep_link || '';
            document.getElementById('tg-deep-link-open').href = data.deep_link || '#';
            document.getElementById('tg-link-wrap').style.display = '';
            show('Apri link Telegram, premi Start, poi torna qui e conferma.', 'info');
        });
    });

    var confirmBtn = document.getElementById('btn-tg-link-confirm');
    if (confirmBtn) confirmBtn.addEventListener('click', function () {
        if (!tokenHash) { show('Genera prima il link.', 'warning'); return; }
        confirmBtn.disabled = true;
        show('Cerco /start su Telegram...', 'info');
        post(confirmBtn, { token_hash: tokenHash }, function (data) {
            if (data.found) {
                currentForm().querySelector('[name="telegram_chat_id"]').value = data.chat_id || '';
                show('Telegram collegato. Chat ID: ' + (data.chat_id || ''), 'success');
                return;
            }
            show(data.error || 'Chat ID non trovato. Apri il link e premi Start nel bot.', 'warning');
        });
    });

    var btn = document.getElementById('btn-test-inline');
    if (!btn) return;
    btn.addEventListener('click', function () {
        var form = currentForm();
        var token = form.querySelector('[name="telegram_bot_token"]').value.trim();
        var chatId = form.querySelector('[name="telegram_chat_id"]').value.trim();
        if (!token || !chatId) { show('Collega Telegram prima di testare.', 'warning'); return; }
        btn.disabled = true;
        post(btn, { telegram_bot_token: token, telegram_chat_id: chatId }, function (data) {
            show(data.message || (data.ok ? 'Messaggio inviato.' : 'Invio fallito.'), data.ok ? 'success' : 'danger');
        });
    });
}());
JS);
?>
