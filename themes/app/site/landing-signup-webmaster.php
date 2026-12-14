<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\forms\SignupWebmasterForm $model */

use app\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Create administrator account');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'First installation setup') ?></span>
            <h1 class="auth-brand-title">Home<span>Ledger</span></h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'Create the first administrator and open the household finance workspace.') ?>
            </p>

            <div class="auth-brand-metrics">
                <div class="auth-metric">
                    <strong><?= Yii::t('app', 'Start') ?></strong>
                    <span><?= Yii::t('app', 'One admin bootstrap') ?></span>
                </div>
                <div class="auth-metric">
                    <strong><?= Yii::t('app', 'Default') ?></strong>
                    <span><?= Yii::t('app', 'General and Generic ready') ?></span>
                </div>
            </div>

            <div class="auth-brand-preview" aria-hidden="true">
                <div class="auth-brand-preview-head"></div>
                <div class="auth-brand-preview-row auth-brand-preview-row-strong"></div>
                <div class="auth-brand-preview-row"></div>
                <div class="auth-brand-preview-row"></div>
                <div class="auth-brand-preview-grid">
                    <span></span><span></span><span></span><span></span>
                </div>
            </div>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Initial admin bootstrap') ?></li>
                <li><?= Yii::t('app', 'PWA-ready mobile workspace') ?></li>
                <li><?= Yii::t('app', 'Minimal default data') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Html::encode($this->title) ?></h2>
                <p><?= Yii::t('app', 'Complete the administrator data to initialize the platform.') ?></p>
            </div>

            <?php $form = ActiveForm::begin([
                'id' => 'signup-form',
                'options' => ['enctype' => 'multipart/form-data'],
                'method' => 'post',
            ]); ?>

            <div class="auth-section-title auth-section-title-spaced"><?= Yii::t('app', 'Administrator Account') ?></div>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'first_name', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'last_name', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-12">
                    <?= $form->field($model, 'email', ['options' => ['class' => 'auth-field']])
                        ->textInput(['maxlength' => true, 'placeholder' => Yii::t('app', 'Administrator Email')]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'password', ['options' => ['class' => 'auth-field']])
                        ->label($model->getAttributeLabel('password'))
                        ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'repeat_password', ['options' => ['class' => 'auth-field']])
                        ->label($model->getAttributeLabel('repeat_password'))
                        ->passwordInput(['placeholder' => $model->getAttributeLabel('repeat_password')]) ?>
                </div>
            </div>

            <?= Html::submitButton('<i class="fa fa-user-shield me-2"></i>' . Yii::t('app', 'Create administrator'), [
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
