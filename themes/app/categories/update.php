<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\models\BudgetCategories */
/* @var $parentOptions array<int,string> */
/* @var $typeOptions array<string,string> */
/* @var $parentTypeMap array<string,string> */

$this->title = Yii::t('app', 'Edit Category') . ': ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Categories'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="categories-update">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-pen me-2"></i><?= Html::encode($this->title) ?></h3>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'parentOptions' => $parentOptions,
                'typeOptions' => $typeOptions,
                'parentTypeMap' => $parentTypeMap,
            ]) ?>
        </div>
    </div>
</div>
