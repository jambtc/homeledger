<?php

use app\assets\ImapSettingsAsset;
use app\components\Crypt;
use app\models\UserImapSettings;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\models\UserImapSettings */

ImapSettingsAsset::register($this);

$this->title = Yii::t('app', 'Email Import — IMAP Settings');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Profile'), 'url' => ['/users/me']];
$this->params['breadcrumbs'][] = $this->title;

$isNew = $model->isNewRecord;
// The saved password never goes back to the page: an empty field keeps it (SIP-052)
$keepsPassword = !$isNew && $model->getPassword() !== '';
$testUrl = Url::to(['test']);
?>


<div class="row justify-content-center">
    <div class="col-12 col-lg-8">

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="fas fa-envelope-open-text text-primary"></i>
                <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
            </div>
            <div class="card-body">

                <?php if (!Crypt::isAvailable()): ?>
                <div class="alert alert-warning"><?= Html::encode(Crypt::unavailableMessage()) ?></div>
                <?php endif; ?>
                <?php if ($model->hasUnreadablePassword()): ?>
                <div class="alert alert-warning"><?= Html::encode(Yii::t('app', 'The saved password can no longer be read. Enter it again.')) ?></div>
                <?php endif; ?>

                <p class="text-muted small mb-4">
                    <?= Yii::t('app', 'Configure an IMAP mailbox to automatically import expense emails. Use a dedicated Gmail/inbox with an App Password.') ?>
                </p>

                <?php $form = ActiveForm::begin([
                    'id'     => 'imap-settings-form',
                    'action' => ['save'],
                ]); ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <?= $form->field($model, 'imap_host')->textInput([
                            'placeholder' => 'imap.gmail.com',
                            'autocomplete' => 'off',
                        ]) ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'imap_port')->textInput([
                            'type' => 'number',
                            'min'  => 1,
                            'max'  => 65535,
                        ]) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'imap_user')->textInput([
                            'placeholder'  => 'you@gmail.com',
                            'autocomplete' => 'off',
                        ]) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'imap_password')->passwordInput([
                            'autocomplete' => 'new-password',
                            'placeholder'  => $keepsPassword ? Yii::t('app', '(leave blank to keep current)') : '',
                            'value'        => '',
                        ])->hint($keepsPassword
                            ? Yii::t('app', 'Leave blank to keep the current password.')
                            : Yii::t('app', 'For Gmail use an App Password, not your account password.')
                        ) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'imap_encryption')->dropDownList(
                            UserImapSettings::getEncryptionOptions()
                        ) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'imap_mailbox')->textInput([
                            'placeholder' => 'INBOX',
                        ]) ?>
                    </div>
                    <div class="col-12">
                        <?= $form->field($model, 'is_enabled')->checkbox() ?>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <?= Html::submitButton(
                        '<i class="fas fa-save me-1"></i>' . Yii::t('app', 'Save'),
                        ['class' => 'btn btn-primary']
                    ) ?>
                    <button type="button" id="btn-imap-test" class="btn btn-outline-secondary"
                            data-url="<?= Html::encode($testUrl) ?>"
                            data-request-failed="<?= Html::encode(Yii::t('app', 'Request failed.')) ?>">
                        <i class="fas fa-plug me-1"></i><?= Yii::t('app', 'Test connection') ?>
                    </button>
                </div>

                <div id="imap-test-result" class="mt-3" style="display:none"></div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>

        <?php if (!$isNew && $model->is_enabled): ?>
        <div class="card border-success">
            <div class="card-body py-2 d-flex align-items-center gap-2 small text-success">
                <i class="fas fa-check-circle"></i>
                <?= Yii::t('app', 'Automatic import is active. Emails are polled every 5 minutes by the cron job.') ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
