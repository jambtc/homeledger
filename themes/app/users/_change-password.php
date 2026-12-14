<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var $form yii\bootstrap5\ActiveForm */

$model->password = '';
?>

<div class="users-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'password', [
        'options' => ['class' => 'form-group has-feedback'],
        'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-lock"></span></span>',
        'template' => '{beginWrapper}{input}{error}{endWrapper}',
        'wrapperOptions' => ['class' => 'input-group mb-3'],
        'inputOptions' => ['autocomplete' => 'off'],
    ])
        ->label(false)
        ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]) ?>

    <?= $form->field($model, 'repeat_password', [
        'options' => ['class' => 'form-group has-feedback'],
        'inputTemplate' => '{input}<span class="input-group-text"><span class="fas fa-lock"></span></span>',
        'template' => '{beginWrapper}{input}{error}{endWrapper}',
        'wrapperOptions' => ['class' => 'input-group mb-3'],
        'inputOptions' => ['autocomplete' => 'off'],
    ])
        ->label(false)
        ->passwordInput(['placeholder' => $model->getAttributeLabel('repeat_password')]) ?>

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
