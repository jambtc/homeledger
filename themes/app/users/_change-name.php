<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var $form yii\bootstrap5\ActiveForm */

?>

<div class="users-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'first_name')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'last_name')->textInput(['maxlength' => true]) ?>
        </div>
    </div>

    <div class="col text-end">
        <div class="form-group">
            <?= Html::a('<i class="fas fa-times"></i> ' . Yii::t('app', 'Cancel'), (int)$user->id === (int)Yii::$app->user->id ? ['me', '#' => 'tab-settings'] : ['view', 'id' => $user->id, '#' => 'tab-edit'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>
            <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>
