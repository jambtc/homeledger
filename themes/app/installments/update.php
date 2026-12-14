<?php

use yii\helpers\Html;

$this->title = Yii::t('app', 'Update: {name}', ['name' => $model->name]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Installment Plans'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-pen me-2"></i><?= Html::encode($this->title) ?></h3>
            </div>
            <div class="card-body">
                <?= $this->render('_form', [
                    'model' => $model,
                    'categoryOptions' => $categoryOptions,
                    'subcategoryMap' => $subcategoryMap,
                ]) ?>
            </div>
        </div>
    </div>
</div>
