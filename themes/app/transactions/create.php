<?php

use app\assets\TransactionsAsset;
use app\models\Transactions;
use yii\helpers\Html;

TransactionsAsset::register($this);

/* @var $this yii\web\View */
/* @var $model app\models\Transactions */
/* @var $household app\models\Households */
/* @var $categoryOptions array<int,string> */
/* @var $subcategoryMap array<int,array<int,array<string,mixed>>> */

$title = $model->type === Transactions::TYPE_INCOME ? Yii::t('app', 'New income') : Yii::t('app', 'New expense');
$this->title = $title;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Movements'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $title;
?>

<div class="transactions-create">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-plus me-2"></i><?= Html::encode($title) ?></h3>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'household' => $household,
                'categoryOptions' => $categoryOptions,
                'subcategoryMap' => $subcategoryMap,
            ]) ?>
        </div>
    </div>
</div>
