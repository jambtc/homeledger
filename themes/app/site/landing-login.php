<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */

/** @var app\models\forms\LoginForm $model */

use app\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Login');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'The household budget for the whole family') ?></span>
            <h1 class="auth-brand-title">Home<span>Ledger</span></h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Income, expenses and balances always under control. A mobile app to manage family finances — shared with <strong>up to 5 people</strong>.') ?>
            </p>

            <div class="auth-feature-grid">
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">👨‍👩‍👧‍👦</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Family') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Up to 5 members share the household budget') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">🤖</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'AI categories') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Automatically classifies expenses into the right category') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📧</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Email import') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Imports expenses directly from your inbox') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📊</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Reports') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'Annual charts and breakdowns by category') ?></span>
                </div>
                <div class="auth-feature-item">
                    <span class="auth-feature-icon">📱</span>
                    <span class="auth-feature-label"><?= Yii::t('app', 'Mobile app') ?></span>
                    <span class="auth-feature-desc"><?= Yii::t('app', 'PWA: install on Android, iOS and desktop') ?></span>
                </div>
            </div>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Car, home, kids and recurring costs: every category at a glance') ?></li>
                <li><?= Yii::t('app', 'Fast entry from your phone in a few seconds') ?></li>
                <li><?= Yii::t('app', 'Import from Excel and bank emails automatically') ?></li>
                <li><?= Yii::t('app', 'AI reads your emails and suggests the right category — you just confirm') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Yii::t('app', 'Sign in to your household') ?></h2>
                <p><?= Yii::t('app', 'Enter your credentials to open the household workspace.') ?></p>
            </div>

            <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>

            <?= $form->field($model, 'username', [
                'options' => ['class' => 'auth-field'],
                'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-user"></span></span>',
                'template' => '{label}{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group auth-input-group'],
                'inputOptions' => ['autocomplete' => 'off'],
            ])
                ->label($model->getAttributeLabel('username'))
                ->textInput(['placeholder' => Yii::t('app', 'Enter your username')]) ?>

            <?= $form->field($model, 'password', [
                'options' => ['class' => 'auth-field'],
                'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-lock"></span></span>',
                'template' => '{label}{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group auth-input-group'],
                'inputOptions' => ['autocomplete' => 'off'],
            ])
                ->label($model->getAttributeLabel('password'))
                ->passwordInput(['placeholder' => Yii::t('app', 'Enter your password')]) ?>

            <?= Html::submitButton('<i class="fa fa-sign-in-alt me-2"></i>' . Yii::t('app', 'Sign In'), [
                'class' => 'btn btn-primary auth-submit w-100',
                'onclick' => 'javascript:saveOnDesktop();'
            ]) ?>

            <?php if ($model->pendingActivation): ?>
                <p class="small text-center mt-3 mb-0">
                    <?= Html::a(Yii::t('app', 'Send the activation email again'), Url::to(['site/resend-activation']), [
                        'class' => 'auth-link',
                    ]) ?>
                </p>
            <?php endif; ?>

            <div class="auth-links-row">
                <?= Html::a(Yii::t('app', 'I forgot my password'), Url::to(['site/forgot-password']), [
                    'class' => 'auth-link auth-link-danger',
                ]) ?>
                <?= Html::a(Yii::t('app', 'Create account'), Url::to(['site/register']), [
                    'class' => 'auth-link',
                ]) ?>
            </div>

            <div class="auth-secondary-action d-flex flex-wrap gap-3 justify-content-center">
                <?= Html::a(
                    '<i class="fas fa-mobile-alt me-2"></i>' . Yii::t('app', 'Install to home screen'),
                    '#',
                    [
                        'class' => 'auth-install-link',
                        'onclick' => 'javascript:saveOnDesktop();'
                    ],
                ) ?>
                <?= Html::a(
                    '<i class="fas fa-info-circle me-2"></i>' . Yii::t('app', 'How it works'),
                    Url::to(['site/how-it-works']),
                    ['class' => 'auth-link']
                ) ?>
                <?= Html::a(
                    '<i class="fas fa-user-shield me-2"></i>' . Yii::t('app', 'Privacy policy'),
                    ['/site/policy'],
                    ['class' => 'auth-link']
                ) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </section>
</div>
