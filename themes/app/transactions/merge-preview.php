<?php

use app\models\BudgetCategories;
use app\models\forms\TransactionMergeForm;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Preview merge');
$rows = $selection['before']['transactions'];
$primary = $rows[(int)$form->primary_id];
$selectedAmount = '0.00';
foreach ($rows as $row) $selectedAmount = bcadd($selectedAmount, (string)$row['amount'], 2);
$labels = ['transaction_date' => 'Date', 'category' => 'Category', 'description' => 'Description', 'notes' => 'Notes'];
$categoryIds = array_merge(array_column($rows, 'category_id'), array_column($rows, 'subcategory_id'));
$categories = BudgetCategories::find()->where(['household_id' => $household->id, 'id' => $categoryIds])->indexBy('id')->all();
$emails = \app\models\ImportedEmails::find()->where([
    'household_id' => $household->id,
    'id' => array_column($selection['before']['evidence'], 'imported_email_id'),
])->indexBy('id')->all();
?>
<section class="transaction-merge-preview">
    <h1 class="h4 mb-3"><?= Html::encode($this->title) ?></h1>
    <?php if ($mergeWarning !== null): ?><div class="alert alert-warning merge-warning" role="alert"><?= Html::encode($mergeWarning) ?></div><?php endif; ?>
    <div class="d-flex flex-wrap gap-3 mb-3">
        <span><?= Yii::t('app', 'Primary movement') ?> #<?= (int)$form->primary_id ?></span>
        <span><?= Yii::t('app', 'Selected amount') ?>: <?= Yii::$app->formatter->asCurrency($selectedAmount, $household->currency) ?></span>
        <?php if ($canMerge): ?><strong><?= Yii::t('app', 'Amount after merge') ?>: <?= Yii::$app->formatter->asCurrency($primary['amount'], $household->currency) ?></strong><?php endif; ?>
    </div>
    <?= Html::beginForm(['merge-commit', 'id' => $form->primary_id], 'post', ['id' => 'merge-confirmation']) ?>
    <?= Html::activeHiddenInput($form, 'request_token') ?>
    <?= Html::activeHiddenInput($form, 'fingerprint') ?>
    <?php foreach ($form->duplicate_ids as $id): ?><?= Html::hiddenInput('TransactionMergeForm[duplicate_ids][]', $id) ?><?php endforeach; ?>
    <div class="row g-3">
        <?php foreach ($rows as $id => $row): ?>
            <div class="col-md-6 col-xl-4">
                <article class="card h-100">
                    <div class="card-header"><h2 class="h5 mb-0">#<?= (int)$id ?> · <?= Html::encode($row['source']) ?></h2></div>
                    <div class="card-body">
                        <div class="small mb-3"><?= Html::encode(\app\models\Transactions::getTypeOptions()[$row['type']] ?? $row['type']) ?> · <?= Yii::$app->formatter->asCurrency($row['amount'], $household->currency) ?></div>
                        <?php foreach (TransactionMergeForm::FIELDS as $field): ?>
                            <?php $value = $field === 'category'
                                ? ($categories[$row['category_id']]->name ?? '') . ' / ' . ($categories[$row['subcategory_id']]->name ?? '')
                                : (string)$row[$field]; ?>
                            <label class="d-flex gap-2 mb-3">
                                <?= Html::radio('TransactionMergeForm[field_sources][' . $field . ']', (int)($form->field_sources[$field] ?? $form->primary_id) === (int)$id, ['value' => $id, 'class' => 'form-check-input', 'aria-label' => Yii::t('app', $labels[$field]) . ' #' . $id]) ?>
                                <span class="min-w-0"><strong class="d-block"><?= Yii::t('app', $labels[$field]) ?></strong><span class="d-block text-break"><?= nl2br(Html::encode($value)) ?></span></span>
                            </label>
                        <?php endforeach; ?>
                        <div class="border-top pt-2 small">
                            <strong><?= Yii::t('app', 'Linked emails') ?></strong>
                            <?php foreach ($selection['before']['evidence'] as $evidence): ?>
                                <?php if ((int)$evidence['transaction_id'] !== (int)$id || !isset($emails[$evidence['imported_email_id']])) continue; ?>
                                <div class="text-break"><?= Html::a(Html::encode($emails[$evidence['imported_email_id']]->subject), ['/email-imports/view-email', 'id' => $evidence['imported_email_id']], ['target' => '_blank', 'rel' => 'noopener noreferrer']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-check my-3">
        <?= Html::activeCheckbox($form, 'confirmed', ['value' => '1', 'uncheck' => '0', 'class' => 'form-check-input', 'disabled' => !$canMerge, 'required' => true, 'label' => Yii::t('app', 'These movements represent the same payment.')]) ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?= Html::a(Yii::t('app', 'Change selection'), ['merge', 'id' => $form->primary_id, 'selected_ids' => \yii\helpers\Json::encode($form->duplicate_ids)], ['class' => 'btn btn-outline-secondary merge-change-selection']) ?>
        <?= Html::submitButton('<i class="fas fa-object-group"></i> ' . Yii::t('app', 'Confirm merge'), ['class' => 'btn btn-primary', 'disabled' => !$canMerge]) ?>
    </div>
    <?= Html::endForm() ?>
</section>
