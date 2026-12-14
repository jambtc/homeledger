<?php

use app\assets\EmailImportsAsset;
use app\models\ImportedTransactions;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $draft app\models\ImportedTransactions */
/* @var $email app\models\ImportedEmails */
/* @var $categoryOptions array */
/* @var $subcategoryMap array */

EmailImportsAsset::register($this);

$this->title = Yii::t('app', 'Review draft');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Email Import'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$statusColors = [
    ImportedTransactions::STATUS_TO_REVIEW => 'warning',
    ImportedTransactions::STATUS_CONFIRMED => 'success',
    ImportedTransactions::STATUS_REJECTED  => 'secondary',
    ImportedTransactions::STATUS_DUPLICATE => 'info',
];
$color = $statusColors[$draft->status] ?? 'secondary';
?>

<div class="row">
    <div class="col-md-7">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-file-invoice-dollar me-2"></i><?= Yii::t('app', 'Draft details') ?></h5>
                <span class="badge bg-<?= $color ?>"><?= Html::encode($draft->getStatusLabel()) ?></span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted"><?= Yii::t('app', 'Amount') ?></small>
                        <div class="fw-bold fs-4 <?= $draft->transaction_type === 'expense' ? 'text-danger' : 'text-success' ?>">
                            <?= $draft->amount ? Yii::$app->formatter->asCurrency($draft->amount, $draft->currency) : '—' ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <small class="text-muted"><?= Yii::t('app', 'Date') ?></small>
                        <div class="fw-bold"><?= $draft->transaction_date ? Yii::$app->formatter->asDate($draft->transaction_date) : '—' ?></div>
                    </div>
                </div>
                <div class="mb-2">
                    <small class="text-muted"><?= Yii::t('app', 'Description') ?></small>
                    <div><?= Html::encode($draft->description ?? '—') ?></div>
                </div>
                <div class="mb-2">
                    <small class="text-muted"><?= Yii::t('app', 'Merchant') ?></small>
                    <div><?= Html::encode($draft->merchant ?? '—') ?></div>
                </div>
                <?php if ($draft->raw_extract): ?>
                    <details class="mt-3">
                        <summary class="text-muted small"><?= Yii::t('app', 'Raw extract') ?></summary>
                        <pre class="small mt-1 text-muted"><?= Html::encode($draft->raw_extract) ?></pre>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($draft->status === ImportedTransactions::STATUS_TO_REVIEW): ?>
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title mb-0"><?= Yii::t('app', 'Confirm movement') ?></h5></div>
                <div class="card-body">
                    <?php $form = ActiveForm::begin(['action' => Url::to(['confirm', 'id' => $draft->id]), 'method' => 'post']); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <?= $form->field(new \yii\base\DynamicModel(['transaction_type' => $draft->transaction_type]),
                                'transaction_type'
                            )->dropDownList(\app\models\Transactions::getTypeOptions(), ['name' => 'ImportedTransactions[transaction_type]']) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= Yii::t('app', 'Date') ?></label>
                            <?= Html::input('date', 'ImportedTransactions[transaction_date]', $draft->transaction_date, ['class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= Yii::t('app', 'Amount') ?></label>
                            <?= Html::input('number', 'ImportedTransactions[amount]', $draft->amount, ['class' => 'form-control', 'step' => '0.01', 'min' => '0']) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= Yii::t('app', 'Description') ?></label>
                            <?= Html::input('text', 'ImportedTransactions[description]', $draft->description, ['class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= Yii::t('app', 'Macro area') ?></label>
                            <?= Html::dropDownList('ImportedTransactions[category_id]', $draft->category_id,
                                ['' => '—'] + $categoryOptions,
                                ['class' => 'form-select category-select', 'data-draft' => 'single']
                            ) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= Yii::t('app', 'Subcategory') ?></label>
                            <?= Html::dropDownList('ImportedTransactions[subcategory_id]', $draft->subcategory_id,
                                ['' => '—'],
                                ['class' => 'form-select subcategory-select', 'data-draft' => 'single']
                            ) ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <?= Html::submitButton('<i class="fas fa-check me-1"></i>' . Yii::t('app', 'Confirm'), ['class' => 'btn btn-success']) ?>
                        <?= Html::a('<i class="fas fa-times me-1"></i>' . Yii::t('app', 'Reject'),
                            ['reject', 'id' => $draft->id],
                            ['class' => 'btn btn-outline-secondary', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Reject this draft?')]
                        ) ?>
                        <?= Html::a(Yii::t('app', 'Back'), ['index'], ['class' => 'btn btn-link ms-auto']) ?>
                    </div>
                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        <?php else: ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i>' . Yii::t('app', 'Back'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <?php if ($email): ?>
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><?= Yii::t('app', 'Original email') ?></h5></div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted"><?= Yii::t('app', 'From') ?></small>
                        <div><?= Html::encode($email->from_name ? "{$email->from_name} <{$email->from_email}>" : $email->from_email) ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted"><?= Yii::t('app', 'Subject') ?></small>
                        <div><?= Html::encode($email->subject) ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted"><?= Yii::t('app', 'Received') ?></small>
                        <div><?= Yii::$app->formatter->asDatetime($email->received_at) ?></div>
                    </div>
                    <?= Html::a('<i class="fas fa-eye me-1"></i>' . Yii::t('app', 'View full email'), ['view-email', 'id' => $email->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
