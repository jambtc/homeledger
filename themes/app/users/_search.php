<?php

use app\models\Roles;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\search\UsersSearch */
/* @var $form yii\bootstrap5\ActiveForm */

$privilege_list = ArrayHelper::map(Roles::find()->byLevelLowerThen(Yii::$app->user->identity->privilege->level)->all(), 'id', function ($data) {
    return $data->description;
});
?>

<div class="users-search mx-3 mt-0">

    <?php $form = ActiveForm::begin([
        'method' => 'get',
        'action' => ['index'],
        'options' => ['data-pjax' => 1],
    ]); ?>

    <div class="row align-items-end">
        <div class="col-md-4">
            <?= $form->field($model, 'globalSearch')
                ->textInput([
                    'class' => 'form-control',
                    'placeholder' => Yii::t('app', 'Search'),
                    'onchange' => 'this.form.submit();'
                ])
                ->label(false) ?>
        </div>

        <div class="col-md-3">
            <?= $form->field($model, 'role_id')
                ->dropDownList(
                    $privilege_list,
                    [
                        'prompt' => Yii::t('app', 'Role'),
                        'class' => 'form-select',
                        'onchange' => 'this.form.submit();'
                    ]
                )
                ->label(false) ?>
        </div>

        <div class="col-md-3">
            <?= $form->field($model, 'is_active')
                ->dropDownList(
                    $model->getStatusList(),
                    [
                        'prompt' => Yii::t('app', 'Status'),
                        'class' => 'form-select',
                        'onchange' => 'this.form.submit();'
                    ]
                )
                ->label(false) ?>
        </div>

        <div class="col-md-2 text-md-end">
            <div class="form-group">
                <?= Html::a('<i class="fas fa-sync"></i> ' . Yii::t('app', 'Reset'), ['index'], ['class' => 'btn btn-outline-secondary btn-block']) ?>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>
