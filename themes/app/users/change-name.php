<?php

/* @var $this yii\web\View */
/* @var $model app\models\Users */

use yii\helpers\Html;

$this->title = Yii::t('app', 'Change name for User: {name}', [
    'name' => $user->username,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Users'), 'url' => ['index']];
$this->params['breadcrumbs'][] = Yii::t('app', 'Change name');
?>
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user"></i>
                    <?= Html::encode($this->title) ?>
                </h3>
            </div>
            <div class="card-body">
                <?= $this->render('_change-name', [
                    'model' => $model,
                    'user' => $user,
                ]) ?>

            </div>
        </div>
    </div>
</div>