<?php

use yii\helpers\Html;

$this->registerJs(<<<'JS'
(() => {
    const form = document.getElementById('merge-selection');
    if (!form) return;
    const button = form.querySelector('button[type="submit"]');
    const hasSelection = () => Boolean(form.querySelector('input[type="checkbox"]:checked'));
    const updateButton = () => { button.disabled = !hasSelection(); };
    form.addEventListener('change', updateButton);
    form.addEventListener('submit', event => {
        if (!hasSelection()) event.preventDefault();
    });
    window.addEventListener('pageshow', updateButton);
    updateButton();
})();
JS);

$this->title = Yii::t('app', 'Merge duplicates');
$currency = $household->currency;
?>
<section class="transaction-merge">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('<i class="fas fa-arrow-left"></i> ' . Yii::t('app', 'Movements'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>
    <dl class="row">
        <dt class="col-sm-3"><?= Yii::t('app', 'Primary movement') ?></dt>
        <dd class="col-sm-9">#<?= (int)$model->id ?> · <?= Html::encode($model->description) ?></dd>
        <dt class="col-sm-3"><?= Yii::t('app', 'Date') ?></dt>
        <dd class="col-sm-9"><?= Yii::$app->formatter->asDate($model->transaction_date) ?></dd>
        <dt class="col-sm-3"><?= Yii::t('app', 'Amount') ?></dt>
        <dd class="col-sm-9"><?= Html::encode($household->currency) ?> <?= Yii::$app->formatter->asDecimal($model->amount, 2) ?> · <?= Html::encode($model->type) ?></dd>
        <dt class="col-sm-3"><?= Yii::t('app', 'Category') ?></dt>
        <dd class="col-sm-9"><?= Html::encode(($model->category->name ?? '') . ' / ' . ($model->subcategory->name ?? '')) ?></dd>
        <dt class="col-sm-3"><?= Yii::t('app', 'Notes') ?></dt>
        <dd class="col-sm-9"><?= nl2br(Html::encode((string)$model->notes)) ?></dd>
    </dl>
    <?php if ($merge !== null): ?>
        <h2 class="h5"><?= Yii::t('app', 'Merged movements') ?></h2>
        <?php $snapshot = $merge->snapshot(); ?>
        <?php foreach ($snapshot['before']['transactions'] as $row): ?>
            <article class="card mb-2 merge-original" data-transaction-id="<?= (int)$row['id'] ?>">
                <div class="card-body">
                    <strong>#<?= (int)$row['id'] ?> · <?= Html::encode((string)$row['description']) ?></strong>
                    <div><?= Yii::$app->formatter->asDate($row['transaction_date']) ?> · <?= Yii::$app->formatter->asCurrency($row['amount'], $currency) ?></div>
                    <div class="small"><?= Html::encode((string)$row['notes']) ?></div>
                </div>
            </article>
        <?php endforeach; ?>
        <p class="small text-muted">#<?= (int)$merge->id ?> · <?= Yii::$app->formatter->asDatetime($merge->created_at) ?> · <?= Yii::t('app', 'Created by') ?> #<?= (int)$merge->created_by ?></p>
        <?= Html::beginForm(['merge-undo', 'id' => $merge->id], 'post', ['class' => 'merge-undo-form']) ?>
        <?= Html::submitButton('<i class="fas fa-undo"></i> ' . Yii::t('app', 'Undo merge'), ['class' => 'btn btn-outline-danger', 'data-confirm' => Yii::t('app', 'Undo this merge?')]) ?>
        <?= Html::endForm() ?>
    <?php else: ?>
        <?= Html::beginForm(['merge', 'id' => $model->id], 'get', ['id' => 'merge-filters', 'class' => 'row g-2 mb-3']) ?>
        <div class="col-md-6">
            <?= Html::activeLabel($searchModel, 'q', ['label' => Yii::t('app', 'Description')]) ?>
            <?= Html::activeTextInput($searchModel, 'q', ['class' => 'form-control']) ?>
        </div>
        <?php foreach (['from' => 'From', 'to' => 'To'] as $attribute => $label): ?>
            <div class="col-6 col-md-2">
                <?= Html::activeLabel($searchModel, $attribute, ['label' => Yii::t('app', $label)]) ?>
                <?= Html::activeInput('date', $searchModel, $attribute, ['class' => 'form-control']) ?>
            </div>
        <?php endforeach; ?>
        <div class="col-md-2 d-flex align-items-end"><?= Html::submitButton('<i class="fas fa-search"></i> ' . Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?></div>
        <?= Html::endForm() ?>
        <?= Html::errorSummary($searchModel, ['class' => 'alert alert-danger']) ?>
        <?= Html::beginForm(['merge-preview', 'id' => $model->id], 'post', ['id' => 'merge-selection']) ?>
        <?php $hasSelection = false; ?>
        <?php foreach ($dataProvider->getModels() as $candidate): ?>
            <?php $checked = in_array((int)$candidate->id, $selectedIds, true); $hasSelection = $hasSelection || $checked; ?>
            <article class="card mb-2 merge-candidate" data-transaction-id="<?= (int)$candidate->id ?>">
                <div class="card-body d-flex gap-3 align-items-start">
                    <?= Html::checkbox('TransactionMergeForm[duplicate_ids][]', $checked, ['value' => $candidate->id, 'class' => 'form-check-input', 'id' => 'merge-duplicate-' . $candidate->id, 'aria-label' => Yii::t('app', 'Select movement') . ' #' . $candidate->id]) ?>
                    <label class="flex-fill mb-0" for="merge-duplicate-<?= (int)$candidate->id ?>">
                        <strong>#<?= (int)$candidate->id ?> · <?= Html::encode((string)$candidate->description) ?></strong>
                        <span class="d-block"><?= Yii::$app->formatter->asDate($candidate->transaction_date) ?> · <?= Yii::$app->formatter->asCurrency($candidate->amount, $currency) ?></span>
                        <span class="small d-block"><?= Html::encode(($candidate->category->name ?? '') . ' / ' . ($candidate->subcategory->name ?? '')) ?></span>
                    </label>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$dataProvider->getCount()): ?><p><?= Yii::t('app', 'No matching movements.') ?></p><?php endif; ?>
        <?= Html::submitButton('<i class="fas fa-object-group"></i> ' . Yii::t('app', 'Preview merge'), ['class' => 'btn btn-primary', 'disabled' => !$hasSelection]) ?>
        <?= Html::endForm() ?>
    <?php endif; ?>
    <?php if ($model->emailEvidence): ?>
        <h2 class="h5 mt-4"><?= Yii::t('app', 'Linked emails') ?></h2>
        <?= $this->render('../email-imports/_evidence', ['drafts' => $model->emailEvidence]) ?>
    <?php endif; ?>
</section>
