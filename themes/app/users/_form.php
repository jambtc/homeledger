<?php

use app\components\UserIdentity;
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use kartik\date\DatePicker;
use kartik\select2\Select2;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var $form yii\bootstrap5\ActiveForm */
/* @var array $role_list */

$showPasswordFields = !($model instanceof \app\models\Users);
$role_list = $role_list ?? [];
$isWebmaster = Yii::$app->privilegeRole->isSysadmin();
$selectedRoleLabel = $role_list[$model->role_id] ?? null;
?>

<div class="users-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-6">
            <?php if ($isWebmaster): ?>
                <?= $form->field($model, 'role_id', [])
                    ->dropDownList(
                        $role_list,
                        [
                            'prompt' => ' ' . Yii::t('app', 'Select role'),
                        ]
                    )
                    ->label($model->getAttributeLabel('role_id')) ?>
            <?php else: ?>
                <?= Html::activeHiddenInput($model, 'role_id') ?>
                <?= $form->field($model, 'role_id')->textInput([
                    'value' => $selectedRoleLabel,
                    'disabled' => true,
                    'id' => 'user-role-id-display',
                ]) ?>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'email')->textInput(['maxlength' => true,]) ?>
        </div>
    </div>
    <div class="row">

        <div class="col-md-6">
            <?= $form->field($model, 'first_name')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'last_name')->textInput(['maxlength' => true]) ?>
        </div>

        <?php if ($showPasswordFields): ?>
            <div class="col-md-6">
                <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]) ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'repeat_password')->passwordInput(['maxlength' => true]) ?>
            </div>
        <?php endif; ?>

        <?php if ($model instanceof \app\models\forms\UserAddAdminForm): ?>
        <div class="col-md-12">
            <p class="small text-muted">
                <?= Yii::t('app', 'The new member will receive an email to choose a password. How their data is handled: {link}.', ['link' => Html::a(Yii::t('app', 'privacy policy'), ['/site/policy'])]) ?>
            </p>
        </div>
        <?php endif; ?>

        <div class="col-md-12">
            <div class="form-group text-end d-flex justify-content-end gap-2">
                <?= Html::a('<i class="fas fa-times me-1"></i>' . Yii::t('app', 'Cancel'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                <?= Html::submitButton('<i class="fas fa-save me-1"></i>' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
