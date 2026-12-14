<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\search\SettingsSearch */
/* @var $form yii\bootstrap5\ActiveForm */
?>

<div class="settings-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'title') ?>
    <?= $form->field($model, 'description') ?>
    <?= $form->field($model, 'value') ?>

    <div class="form-group">
        <?= Html::submitButton('<i class="fas fa-search"></i> ' . Yii::t('app', 'Search'), ['class' => 'btn btn-success']) ?>
        <?= Html::resetButton('<i class="fas fa-undo"></i> ' . Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary', 'id' => 'resetButton']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
