<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\SignupForm $model */

use app\widgets\Alert;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Register new account');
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

            <span class="auth-brand-kicker"><?= Yii::t('app', 'Legacy public signup') ?></span>
            <h1 class="auth-brand-title">HomeLedger</h1>
            <div class="auth-brand-divider"></div>
            <p class="auth-brand-copy">
                <?= Yii::t('app', 'This legacy template is preserved for future onboarding refactoring, but standard user self-registration is not enabled in the current product flow.') ?>
            </p>

            <ul class="auth-brand-points">
                <li><?= Yii::t('app', 'Standard users are created by administrators') ?></li>
                <li><?= Yii::t('app', 'Legacy fields remain available for future reuse') ?></li>
                <li><?= Yii::t('app', 'Layout aligned with the new auth experience') ?></li>
            </ul>
        </aside>

        <div class="auth-form-panel">

            <div class="auth-form-copy">
                <h2><?= Html::encode($this->title) ?></h2>
                <p><?= Yii::t('app', 'Legacy standard signup view preserved for future refactoring.') ?></p>
            </div>

            <?php $form = ActiveForm::begin([
                'id' => 'signup-form',
                'options' => ['enctype' => 'multipart/form-data'],
                'method' => 'post',
            ]); ?>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'first_name', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'last_name', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'phone', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6 auth-field">
                    <?= $form->field($model, 'birth_date')
                        ->label($model->getAttributeLabel('birth_date'))
                        ->widget(DatePicker::class, [
                            'options' => ['placeholder' => Yii::t('app', 'Select a date')],
                            'type' => DatePicker::TYPE_COMPONENT_APPEND,
                            'pluginOptions' => [
                                'autoclose' => true,
                                'todayHighlight' => true,
                            ],
                        ]) ?>
                </div>
                <div class="col-md-6 auth-field">
                    <?= $form->field($model, 'nationality')->widget(Select2::class, [
                        'data' => $nationality_list,
                        'options' => ['placeholder' => Yii::t('app', 'Select nationality')],
                        'pluginOptions' => ['allowClear' => true],
                    ])->label($model->getAttributeLabel('nationality')) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'email', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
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
                <div class="col-lg-6">
                    <?= $form->field($modelResource, 'document_type_id', ['options' => ['class' => 'auth-field']])
                        ->dropDownList($documentType_list, ['prompt' => ' ' . Yii::t('app', 'Select document type')])
                        ->label($modelResource->getAttributeLabel('document_type_id')) ?>
                </div>
                <div class="col-lg-6">
                    <?= $form->field($modelResource, 'number', ['options' => ['class' => 'auth-field']])->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-lg-6 auth-field">
                    <?= $form->field($modelResource, 'due_date')
                        ->widget(DatePicker::class, [
                            'options' => ['placeholder' => Yii::t('app', 'Select a date')],
                            'type' => DatePicker::TYPE_COMPONENT_APPEND,
                            'pluginOptions' => [
                                'autoclose' => true,
                                'todayHighlight' => true,
                            ],
                        ])->label($modelResource->getAttributeLabel('due_date')) ?>
                </div>
                <div class="col-lg-6">
                    <?= $form->field($modelResource, 'uploadedFile', ['options' => ['class' => 'auth-field']])
                        ->fileInput(['accept' => Yii::$app->params['ext-files-ammessi']])
                        ->label(Yii::t('app', 'Document'))
                        ->hint(Yii::t('app', 'You can only upload files of the following types: {types}', [
                            'types' => Yii::$app->params['ext-files-ammessi'],
                        ])) ?>
                </div>
            </div>

            <?= $form->field($model, 'terms', [
                'options' => ['class' => 'auth-checkbox-field'],
                'inputTemplate' => '{input}',
                'template' => '{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'auth-checkbox-wrap'],
            ])->checkbox()->label(
                '<label for="agreeTerms">'
                . Yii::t('app', 'I have read and accept the')
                . ' <a href="' . Url::to(['/site/policy'])
                . '" target="_blank">' . Yii::t('app', 'privacy policy') . '</a></label>'
            ) ?>

            <?= Html::submitButton('<i class="fa fa-sign-in-alt me-2"></i>' . Yii::t('app', 'Submit'), [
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
