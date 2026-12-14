<?php

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Account activation');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'Account activation') ?></span>
            <h1 class="auth-brand-title">HomeLedger</h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Confirm the registration outcome and return to the login page to access your workspace.') ?>
            </p>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Guided activation outcome') ?></li>
                <li><?= Yii::t('app', 'Clear next-step messaging') ?></li>
                <li><?= Yii::t('app', 'Direct return to authentication flow') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-form-copy">
                <h2><?= Html::encode($this->title) ?></h2>
                <p><?= Yii::t('app', 'Review the activation result and continue with the suggested action.') ?></p>
            </div>

            <?php if (Yii::$app->session->hasFlash('dataOutdated')): ?>
                <div class="alert alert-warning">
                    <?= Yii::t('app', 'The registration time has expired.') ?><br>
                    <?= Yii::t('app', 'Maybe you have to register again.') ?>
                </div>
                <p class="mb-4 text-muted"><?= Yii::t('app', 'Please, repeat the registration.') ?></p>
                <?= Html::a(Yii::t('app', 'Go home'), Url::to(['site/index']), ['class' => 'btn btn-primary auth-submit w-100']) ?>
            <?php endif; ?>

            <?php if (Yii::$app->session->hasFlash('dataNotSigned')): ?>
                <div class="alert alert-warning">
                    <?= Yii::t('app', 'The registration data isn\'t valid.') ?><br>
                    <?= Yii::t('app', 'Maybe you have to register again.') ?>
                </div>
                <p class="mb-4 text-muted"><?= Yii::t('app', 'Please, repeat the registration.') ?></p>
                <?= Html::a(Yii::t('app', 'Go home'), Url::to(['site/index']), ['class' => 'btn btn-primary auth-submit w-100']) ?>
            <?php endif; ?>

            <?php if (Yii::$app->session->hasFlash('userActived')): ?>
                <div class="alert alert-success">
                    <?= Yii::t('app', 'You have registered your account successfully.') ?><br>
                </div>
                <p class="mb-4 text-muted"><?= Yii::t('app', 'You can now login.') ?></p>
                <?= Html::a(Yii::t('app', 'Sign In'), Url::to(['site/login']), ['class' => 'btn btn-primary auth-submit w-100']) ?>
            <?php endif; ?>
        </div>
    </section>
</div>
