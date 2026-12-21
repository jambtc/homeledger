<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var $prefill bool */

// The saved token never goes back to the page: an empty field keeps it (SIP-052)
$hasToken = $prefill && $model->getTelegramToken() !== '';
?>

<?php echo Html::beginForm(['save'], 'post', ['data-has-token' => $hasToken ? '1' : '0']); ?>

<div class="mb-3">
    <label class="form-label"><?= Yii::t('app', 'Bot Token') ?><?php if (!$hasToken): ?> <span class="text-danger">*</span><?php endif; ?></label>
    <input type="text" name="telegram_bot_token" class="form-control"
           placeholder="<?= $hasToken ? Html::encode(Yii::t('app', '(leave blank to keep current)')) : '1234567890:ABCDefGhIJKlmNOPqrSTUvwXYZ' ?>"
           value=""
           autocomplete="off">
    <div class="form-text"><?= $hasToken
        ? Html::encode(Yii::t('app', 'Leave blank to keep the current token.'))
        : Yii::t('app', 'From @BotFather → /newbot') ?></div>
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
