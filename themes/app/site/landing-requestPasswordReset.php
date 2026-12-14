<?php
use yii\helpers\Url;
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use app\widgets\Alert;

$this->title = Yii::t('app','Request password reset');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'Password recovery') ?></span>
            <h1 class="auth-brand-title">HomeLedger</h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Recover access to your workspace and receive a secure password reset link by email.') ?>
            </p>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Single access point for your projects') ?></li>
                <li><?= Yii::t('app', 'Secure reset flow by email') ?></li>
                <li><?= Yii::t('app', 'Fast return to operational dashboard') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Html::encode($this->title) ?></h2>
                <p><?= Yii::t('app','Please fill out your email. A link to reset password will be sent there.') ?></p>
            </div>

            <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>

            <?= $form->field($model,'email', [
                'options' => ['class' => 'auth-field'],
                'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-envelope"></span></span>',
                'template' => '{label}{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group auth-input-group'],
            ])
                ->label($model->getAttributeLabel('email'))
                ->textInput(['placeholder' => $model->getAttributeLabel('email')]) ?>

            <?= Html::submitButton('<i class="fa fa-paper-plane me-2"></i>' . Yii::t('app', 'Submit'), [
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
