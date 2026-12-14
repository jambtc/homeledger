<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\models\Users */
/* @var array $role_list */

$this->title = Yii::t('app', 'New User');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Users'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="row">
    <div class="col-md-6">
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user me-2"></i>
                    <?= Html::encode($this->title) ?>
                </h3>
            </div>
            <div class="card-body">
                <?= $this->render('_form', [
                    'model' => $model,
                    'role_list' => $role_list,
                ]) ?>

            </div>
        </div>
    </div>
</div>
