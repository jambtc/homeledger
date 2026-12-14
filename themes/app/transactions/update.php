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

$prefix = $model->type === Transactions::TYPE_INCOME ? Yii::t('app', 'Income') : Yii::t('app', 'Expense');
$this->title = $prefix . ': ' . Yii::$app->formatter->asDate($model->transaction_date);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Movements'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="transactions-update">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-edit me-2"></i><?= Html::encode($this->title) ?></h3>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'returnRoute' => $returnRoute ?? null,
                'household' => $household,
                'categoryOptions' => $categoryOptions,
                'subcategoryMap' => $subcategoryMap,
            ]) ?>
        </div>
    </div>
</div>

<?php $evidence = $model->emailEvidence; ?>
<?php if ($evidence): ?>
    <section class="mt-3">
        <h5><?= Yii::t('app', 'Linked emails') ?></h5>
        <?= $this->render('../email-imports/_evidence', ['drafts' => $evidence]) ?>
    </section>
<?php endif; ?>
