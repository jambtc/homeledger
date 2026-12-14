<?php

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;
use app\widgets\Alert;

$this->title = Yii::t('app', 'Reset password');
?>
<div class="site-login auth-login-view">
    <section class="auth-split-card">
        <aside class="auth-brand-panel">
            <div class="auth-orbit auth-orbit-one"></div>
            <div class="auth-orbit auth-orbit-two"></div>
            <div class="auth-orbit auth-orbit-three"></div>

            <div class="auth-brand-logo">
                <img src="/bundles/site/images/logo-homeledger.svg" alt="HomeLedger">
            </div>

            <span class="auth-brand-kicker"><?= Yii::t('app', 'Set a new password') ?></span>
            <h1 class="auth-brand-title">HomeLedger</h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Choose a new secure password to restore access to your reporting workspace.') ?>
            </p>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Protected password reset flow') ?></li>
                <li><?= Yii::t('app', 'Immediate access recovery') ?></li>
                <li><?= Yii::t('app', 'Single workspace for projects and costs') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Yii::t('app', 'Choose a new password') ?></h2>
                <p><?= Yii::t('app', 'Enter the new password you want to use for your account.') ?></p>
            </div>

            <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>

            <?= $form->field($model, 'password', [
                'options' => ['class' => 'auth-field'],
                'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-lock"></span></span>',
                'template' => '{label}{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group auth-input-group'],
                'inputOptions' => ['autocomplete' => 'off'],
            ])
                ->label($model->getAttributeLabel('password'))
                ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]) ?>

            <?= $form->field($model, 'repeat_password', [
                'options' => ['class' => 'auth-field'],
                'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-lock"></span></span>',
                'template' => '{label}{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group auth-input-group'],
                'inputOptions' => ['autocomplete' => 'off'],
            ])
                ->label($model->getAttributeLabel('repeat_password'))
                ->passwordInput(['placeholder' => $model->getAttributeLabel('repeat_password')]) ?>

            <?= Html::submitButton('<i class="fa fa-key me-2"></i>' . Yii::t('app', 'Save new password'), [
                'class' => 'btn btn-primary auth-submit w-100',
            ]) ?>

            <div class="auth-links-row">
                <?= Html::a(
                    '<i class="fas fa-arrow-left me-2"></i>' . Yii::t('app', 'Back to login'),
                    Url::to(['site/login']),
                    ['class' => 'auth-link']
                ) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </section>
</div>
