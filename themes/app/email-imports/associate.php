<?php

use app\models\Transactions;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var app\models\ImportedTransactions $draft */
/** @var app\models\search\EmailReconciliationSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Link to existing movement');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Email Import'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div id="email-reconciliation-page" class="container-fluid px-3 px-lg-4">
    <div class="d-flex align-items-center gap-2 mb-3">
        <?= Html::a('<i class="fas fa-arrow-left"></i>', ['index'], ['class' => 'btn btn-outline-secondary', 'title' => Yii::t('app', 'Back'), 'aria-label' => Yii::t('app', 'Back')]) ?>
        <h4 class="mb-0"><?= Html::encode($this->title) ?></h4>
    </div>
    <div class="mb-3">
        <div class="fw-bold text-break"><?= Html::encode($draft->description ?: $draft->merchant ?: $draft->importedEmail->subject) ?></div>
        <span><?= $draft->amount !== null ? Yii::$app->formatter->asCurrency($draft->amount, $draft->currency) : '' ?></span>
        <span class="ms-2 text-muted"><?= $draft->transaction_date ? Yii::$app->formatter->asDate($draft->transaction_date) : '' ?></span>
    </div>
    <?php $form = ActiveForm::begin(['id' => 'reconciliation-filters', 'method' => 'get', 'action' => ['associate']]); ?>
        <?= Html::hiddenInput('id', $draft->id) ?>
        <div class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-5"><?= $form->field($searchModel, 'q')->textInput(['maxlength' => 255])->label(Yii::t('app', 'Description')) ?></div>
            <div class="col-6 col-md-3"><?= $form->field($searchModel, 'from')->input('date')->label(Yii::t('app', 'From date')) ?></div>
            <div class="col-6 col-md-3"><?= $form->field($searchModel, 'to')->input('date')->label(Yii::t('app', 'To date')) ?></div>
            <div class="col-12 col-md-1 mb-3"><?= Html::submitButton('<i class="fas fa-search"></i>', ['class' => 'btn btn-primary w-100', 'title' => Yii::t('app', 'Search'), 'aria-label' => Yii::t('app', 'Search')]) ?></div>
        </div>
    <?php ActiveForm::end(); ?>
    <div class="list-group mb-3">
        <?php foreach ($dataProvider->getModels() as $movement): ?>
            <div class="list-group-item d-flex flex-wrap align-items-center gap-2 reconciliation-candidate" data-transaction-id="<?= (int)$movement->id ?>">
                <div class="flex-grow-1" style="min-width:0">
                    <div class="fw-bold text-break"><?= Html::encode($movement->description ?: $movement->category->name) ?></div>
                    <div class="small text-muted text-break">
                        <?= Yii::$app->formatter->asDate($movement->transaction_date) ?>
                        &middot; <span class="<?= $movement->type === 'expense' ? 'text-danger' : 'text-success' ?>"><?= Html::encode(Transactions::getTypeOptions()[$movement->type] ?? $movement->type) ?></span>
                        &middot; <?= Html::encode($movement->category->name) ?>
                        <?php if ($movement->subcategory): ?>/ <?= Html::encode($movement->subcategory->name) ?><?php endif; ?>
                    </div>
                </div>
                <strong><?= Yii::$app->formatter->asCurrency($movement->amount, $draft->currency) ?></strong>
                <?= Html::beginForm(['link'], 'post', ['class' => 'reconciliation-link-form']) ?>
                    <?= Html::hiddenInput('id', $draft->id) ?>
                    <?= Html::hiddenInput('transaction_id', $movement->id) ?>
                    <?= Html::submitButton('<i class="fas fa-link me-1"></i>' . Yii::t('app', 'Associate'), ['class' => 'btn btn-outline-primary']) ?>
                <?= Html::endForm() ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($dataProvider->getTotalCount() === 0): ?>
        <p class="text-muted"><?= Yii::t('app', 'No matching movements. Confirm the invoice first or change the dates.') ?></p>
    <?php endif; ?>
</div>
