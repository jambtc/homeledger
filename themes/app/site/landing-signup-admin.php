<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\forms\SignupCompanyAdminForm $model */
use app\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;
$this->title = Yii::t('app', 'Create user account');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'Start for free — no credit card required') ?></span>
            <h1 class="auth-brand-title">Home<span>Ledger</span></h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Create your digital household. Add up to <strong>5 family members</strong>, import expenses from emails and keep every euro under control.') ?>
            </p>

            <div class="auth-feature-grid">
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">👨‍👩‍👧‍👦</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Up to 5 members') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Invite the whole family and share the budget') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📧</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Email import') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Reads expenses from your inbox automatically') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📊</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Annual reports') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Charts and views by category, year by year') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📱</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Mobile app') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Install as PWA on Android, iOS and desktop') ?></span>
                </div>
            </div>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'No subscription, no ads') ?></li>
                <li><?= Yii::t('app', 'Your data stays yours') ?></li>
                <li><?= Yii::t('app', 'Works on smartphone, tablet and PC') ?></li>
            </ul>

            <div class="auth-badge-row">
                <span class="auth-badge"><?= Yii::t('app', 'Free') ?></span>
                <span class="auth-badge"><?= Yii::t('app', 'No subscription') ?></span>
                <span class="auth-badge"><?= Yii::t('app', 'Open source') ?></span>
            </div>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Yii::t('app', 'Create your account') ?></h2>
                <p><?= Yii::t('app', 'Sign up in 30 seconds. You will be the admin of your household.') ?></p>
            </div>

            <?php $form = ActiveForm::begin([
                'id' => 'register-form',
                'method' => 'post',
            ]); ?>

            <div class="auth-section-title"><?= Yii::t('app', 'User account') ?></div>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'first_name', ['options' => ['class' => 'auth-field']])
                        ->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'last_name', ['options' => ['class' => 'auth-field']])
                        ->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
                </div>
                <div class="col-md-12">
                    <?= $form->field($model, 'email', ['options' => ['class' => 'auth-field']])
                        ->textInput([
                            'maxlength' => true,
                            'autocomplete' => 'off',
                            'placeholder' => Yii::t('app', 'User Email'),
                        ]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'password', ['options' => ['class' => 'auth-field']])
                        ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'repeat_password', ['options' => ['class' => 'auth-field']])
                        ->passwordInput(['placeholder' => $model->getAttributeLabel('repeat_password')]) ?>
                </div>
            </div>

            <?php // Honeypot (SIP-050): off-screen and skipped by keyboard and screen readers; bots fill it. ?>
            <div class="auth-honeypot" aria-hidden="true">
                <?= Html::activeLabel($model, 'website', ['label' => 'Website']) ?>
                <?= Html::activeTextInput($model, 'website', ['tabindex' => '-1', 'autocomplete' => 'off']) ?>
            </div>

            <div class="auth-signup-nav">
                <?= Html::submitButton(
                    '<i class="fa fa-user me-2"></i>' . Yii::t('app', 'Create account'),
                    ['class' => 'btn btn-primary auth-submit']
                ) ?>
            </div>

            <p class="small text-muted text-center mt-2 mb-0">
                <?= Yii::t('app', 'By creating an account you confirm that you have read the {link}.', ['link' => Html::a(Yii::t('app', 'privacy policy'), ['/site/policy'])]) ?>
            </p>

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
