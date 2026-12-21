<?php

use app\assets\TelegramSettingsAsset;
use app\components\Crypt;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\models\Users */

TelegramSettingsAsset::register($this);

$this->title = Yii::t('app', 'Telegram Notifications');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Profile'), 'url' => ['/users/me']];
$this->params['breadcrumbs'][] = $this->title;

$testUrl  = Url::to(['test']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
// Texts for telegram-settings.js; {username} and {chatId} are filled in by the script
$messages = [
    'request-failed' => Yii::t('app', 'Request failed.'),
    'token-required' => Yii::t('app', 'Enter the bot token.'),
    'verifying' => Yii::t('app', 'Checking the bot...'),
    'verified' => Yii::t('app', 'Bot verified: @{username}'),
    'bot-invalid' => Yii::t('app', 'Bot is not valid.'),
    'verify-first' => Yii::t('app', 'Verify the bot first.'),
    'linking' => Yii::t('app', 'Generating the Telegram link...'),
    'link-failed' => Yii::t('app', 'Link not generated.'),
    'link-ready' => Yii::t('app', 'Open the Telegram link, press Start, then come back here and confirm.'),
    'link-first' => Yii::t('app', 'Generate the link first.'),
    'confirming' => Yii::t('app', 'Looking for /start on Telegram...'),
    'connected' => Yii::t('app', 'Telegram connected. Chat ID: {chatId}'),
    'chat-not-found' => Yii::t('app', 'Chat ID not found. Open the link and press Start in the bot.'),
    'connect-first' => Yii::t('app', 'Connect Telegram before testing.'),
    'sent' => Yii::t('app', 'Message sent successfully!'),
    'send-failed' => Yii::t('app', 'Send failed — check token and Chat ID.'),
];
?>


<div class="row justify-content-center" id="tg-settings" data-messages="<?= Html::encode(json_encode($messages, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="col-12 col-lg-7">

        <?php if (!Crypt::isAvailable()): ?>
        <div class="alert alert-warning"><?= Html::encode(Crypt::unavailableMessage()) ?></div>
        <?php endif; ?>
        <?php if ($model->hasUnreadableTelegramToken()): ?>
        <div class="alert alert-warning"><?= Html::encode(Yii::t('app', 'The saved bot token can no longer be read. Enter it again.')) ?></div>
        <?php endif; ?>

        <?php if ($model->isTelegramConfigured()): ?>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="fab fa-telegram-plane text-primary"></i>
                <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
                <span class="ms-auto badge <?= $model->telegram_enabled ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $model->telegram_enabled ? Yii::t('app', 'Notifications on') : Yii::t('app', 'Notifications off') ?>
                </span>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= Yii::t('app', 'Bot Token') ?></label>
                    <input type="text" class="form-control form-control-sm" readonly
                           value="<?= Html::encode(Yii::t('app', 'Saved, ending in {last4}', ['last4' => '••••' . $model->getTelegramTokenHint()])) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= Yii::t('app', 'Chat ID') ?></label>
                    <input type="text" class="form-control form-control-sm" value="<?= Html::encode($model->telegram_chat_id) ?>" readonly>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?= Html::a(
                        $model->telegram_enabled
                            ? '<i class="fas fa-bell-slash me-1"></i>' . Yii::t('app', 'Disable notifications')
                            : '<i class="fas fa-bell me-1"></i>' . Yii::t('app', 'Enable notifications'),
                        ['toggle'],
                        ['class' => 'btn btn-sm ' . ($model->telegram_enabled ? 'btn-outline-warning' : 'btn-outline-success'),
                         'data-method' => 'post']
                    ) ?>
                    <button type="button" id="btn-tg-test" class="btn btn-sm btn-outline-info"
                            data-url="<?= $testUrl ?>"
                            data-csrf-param="<?= $csrfParam ?>"
                            data-csrf-token="<?= Html::encode($csrfToken) ?>">
                        <i class="fas fa-paper-plane me-1"></i><?= Yii::t('app', 'Send test message') ?>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-tg-edit">
                        <i class="fas fa-edit me-1"></i><?= Yii::t('app', 'Change credentials') ?>
                    </button>
                    <?= Html::a(
                        '<i class="fas fa-trash me-1"></i>' . Yii::t('app', 'Remove'),
                        ['clear'],
                        ['class' => 'btn btn-sm btn-outline-danger', 'data-method' => 'post']
                    ) ?>
                </div>

                <div id="tg-test-result" class="mt-3" style="display:none"></div>
            </div>
        </div>

        <div id="tg-edit-card" class="card" style="display:none">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-edit me-1"></i><?= Yii::t('app', 'Update credentials') ?></h6>
            </div>
            <div class="card-body">
                <?= $this->render('_form', ['model' => $model, 'prefill' => true]) ?>
            </div>
        </div>

        <?php else: ?>

        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="fab fa-telegram-plane text-primary"></i>
                <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-4">
                    <?= Yii::t('app', 'Receive a Telegram message every time a new draft arrives from email import.') ?><br>
                    <?= Yii::t('app', 'You need to create your own bot — HomeLedger will use it to send messages directly to you.') ?>
                </p>

                <ol class="small mb-4">
                    <li><?= Yii::t('app', 'Open Telegram and write to') ?> <strong>@BotFather</strong> → <code>/newbot</code></li>
                    <li><?= Yii::t('app', 'Follow the instructions and copy the token it gives you.') ?></li>
                    <li><?= Yii::t('app', 'Paste token below and click Verify bot.') ?></li>
                    <li><?= Yii::t('app', 'Generate the Telegram link, open it, and press Start in the bot.') ?></li>
                    <li><?= Yii::t('app', 'Return here and click Confirm /start to save your Chat ID.') ?></li>
                </ol>

                <?= $this->render('_form', ['model' => $model, 'prefill' => false]) ?>
            </div>
        </div>

        <?php endif; ?>

    </div>
</div>

