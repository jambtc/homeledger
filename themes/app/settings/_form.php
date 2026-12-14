<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\Settings */
/* @var $form yii\bootstrap5\ActiveForm */
?>

<div class="settings-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'description')->textInput(['maxlength' => true,  'disabled' => !$model->isNewRecord,]) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'value')->textInput(['maxlength' => true]) ?>
        </div>

        <div class="form-group text-end col-md-12 d-flex justify-content-end gap-2">
            <?= Html::a('<i class="fas fa-times me-1"></i>' . Yii::t('app', 'Cancel'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i>' . Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>
