<?php

use app\assets\EmailImportsAsset;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Transactions;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\search\ImportedTransactionsSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var int $pendingCount */
/** @var array $categoryByType */
/** @var array $subcategoryByParent */

EmailImportsAsset::register($this);

$this->title = Yii::t('app', 'Email Import');
$this->params['breadcrumbs'][] = $this->title;

$statusColors = [
    ImportedTransactions::STATUS_TO_REVIEW => 'warning',
    ImportedTransactions::STATUS_CONFIRMED => 'success',
    ImportedTransactions::STATUS_REJECTED  => 'secondary',
    ImportedTransactions::STATUS_DUPLICATE => 'info',
];

$emailStatusColors = [
    ImportedEmails::STATUS_NEW        => 'primary',
    ImportedEmails::STATUS_PROCESSING => 'info',
    ImportedEmails::STATUS_PARSED     => 'success',
    ImportedEmails::STATUS_IGNORED    => 'secondary',
    ImportedEmails::STATUS_ERROR      => 'danger',
    ImportedEmails::STATUS_DUPLICATE  => 'warning',
];

$typeOptions    = Transactions::getTypeOptions();
$confirmUrl     = Url::to(['confirm']);
$rejectUrl      = Url::to(['reject']);
$csrfToken      = Yii::$app->request->csrfToken;
$csrfParam      = Yii::$app->request->csrfParam;
$categoryAjaxUrl = Url::to(['/categories/create-ajax']);
?>

<div class="container-fluid" 
     id="email-imports-root"
     data-category-by-type="<?= Html::encode(json_encode($categoryByType)) ?>"
     data-subcategory-by-parent="<?= Html::encode(json_encode($subcategoryByParent)) ?>">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-nowrap gap-2">
        <h4 class="mb-0 text-nowrap text-truncate">
            <i class="fas fa-envelope-open-text me-2"></i><?= Html::encode($this->title) ?>
            <?php if ($pendingCount > 0): ?>
                <span class="badge bg-warning text-dark ms-1"><?= $pendingCount ?></span>
            <?php endif; ?>
        </h4>
        <?= Html::a('<i class="fas fa-history"></i><span class="d-none d-md-inline"> ' . Yii::t('app', 'Email history') . '</span>', ['history'], [
            'class' => 'btn btn-outline-secondary btn-sm flex-shrink-0',
            'aria-label' => Yii::t('app', 'Email history'),
            'title' => Yii::t('app', 'Email history'),
        ]) ?>
    </div>

    <?php $drafts = $dataProvider->getModels(); ?>

    <?php if (empty($drafts)): ?>
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-envelope-open-text fa-3x mb-3"></i>
                <p><?= Yii::t('app', 'No pending drafts.') ?></p>
                <small><?= Yii::t('app', 'Email import runs every 5 minutes when enabled.') ?></small>
            </div>
        </div>
    <?php else: ?>

        <?php foreach ($drafts as $draft): ?>
            <?php $color = $statusColors[$draft->status] ?? 'secondary'; ?>
            <?php $viewEmailUrl = $draft->importedEmail ? Url::to(['view-email', 'id' => $draft->importedEmail->id, 'ref' => 'index']) : ''; ?>
            <div class="card mb-3 border-start border-<?= $color ?> border-3 draft-card"
                data-id="<?= $draft->id ?>"
                data-view-url="<?= Html::encode($viewEmailUrl) ?>"
                data-type="<?= Html::encode($draft->transaction_type) ?>"
                data-date="<?= Html::encode($draft->transaction_date ?? '') ?>"
                data-amount="<?= Html::encode($draft->amount ?? '') ?>"
                data-description="<?= Html::encode($draft->description ?? '') ?>"
                data-merchant="<?= Html::encode($draft->merchant ?? '') ?>"
                data-category="<?= (int)$draft->category_id ?>"
                data-subcategory="<?= (int)$draft->subcategory_id ?>"
                role="<?= $viewEmailUrl !== '' ? 'link' : 'group' ?>"
                <?= $viewEmailUrl !== '' ? 'tabindex="0"' : '' ?>>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-12 col-md-5">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-<?= $color ?>"><?= Html::encode($draft->getStatusLabel()) ?></span>
                                <span class="badge bg-<?= $draft->transaction_type === 'expense' ? 'danger' : 'success' ?>">
                                    <?= Html::encode($typeOptions[$draft->transaction_type] ?? $draft->transaction_type) ?>
                                </span>
                            </div>
                            <div class="fw-bold"><?= Html::encode($draft->description ?? $draft->merchant ?? '—') ?></div>
                            <?php if ($draft->merchant && $draft->merchant !== $draft->description): ?>
                                <small class="text-muted"><?= Html::encode($draft->merchant) ?></small>
                            <?php endif; ?>
                            <div class="text-muted small mt-1">
                                <?php if ($draft->importedEmail): ?>
                                    <?php $emailStatus = (string)$draft->importedEmail->status; ?>
                                    <span class="badge bg-<?= $emailStatusColors[$emailStatus] ?? 'secondary' ?> me-1">
                                        <?= Html::encode($draft->importedEmail->getStatusLabel()) ?>
                                    </span>
                                    <?= Html::encode($draft->importedEmail->from_email) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block"><?= Yii::t('app', 'Amount') ?></small>
                            <span class="fw-bold fs-5 <?= $draft->transaction_type === 'expense' ? 'text-danger' : 'text-success' ?>">
                                <?= $draft->amount ? Yii::$app->formatter->asCurrency($draft->amount, $draft->currency) : '<span class="text-warning">—</span>' ?>
                            </span>
                            <?= $this->render('../transactions/_paymentStatus', ['status' => \app\components\PaymentEvidence::draft($draft)]) ?>
                            <div class="text-muted small">
                                <?= $draft->transaction_date ? Yii::$app->formatter->asDate($draft->transaction_date) : Yii::t('app', 'No date') ?>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mt-2 mt-md-0">
                            <?php if (in_array($draft->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)): ?>
                                <?php $emailReady = $draft->importedEmail && $draft->importedEmail->status === ImportedEmails::STATUS_PARSED; ?>
                                <div class="d-flex justify-content-end align-items-center gap-1">
                                    <?= Html::a('<i class="fas fa-link me-1"></i>' . Yii::t('app', 'Associate'), ['associate', 'id' => $draft->id], [
                                        'class' => 'btn btn-outline-primary btn-sm',
                                        'title' => Yii::t('app', 'Link to existing movement'),
                                    ]) ?>
                                    <button type="button" class="btn btn-success btn-sm btn-confirm-draft"
                                            data-draft-id="<?= $draft->id ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmDraftModal"
                                            <?= $emailReady ? '' : 'disabled title="' . Html::encode(Yii::t('app', 'Email not yet processed')) . '"' ?>>
                                        <i class="fas fa-check"></i> <?= Yii::t('app', 'Confirm') ?>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-reject-draft"
                                            data-draft-id="<?= $draft->id ?>"
                                            data-confirm-message="<?= Html::encode(Yii::t('app', 'Reject this draft?')) ?>"
                                            aria-label="<?= Html::encode(Yii::t('app', 'Reject')) ?>"
                                            title="<?= Html::encode(Yii::t('app', 'Reject')) ?>"
                                            <?= $emailReady ? '' : 'disabled' ?>>
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small text-end">
                                    <?php if ($draft->category): ?>
                                        <i class="fas fa-tag me-1"></i><?= Html::encode($draft->category->name) ?>
                                        <?php if ($draft->subcategory): ?>/ <?= Html::encode($draft->subcategory->name) ?><?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<!-- Confirm modal -->
<div class="modal fade" id="confirmDraftModal" tabindex="-1" aria-labelledby="confirmDraftModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="confirmDraftForm" method="post" action="<?= Html::encode($confirmUrl) ?>">
                <?= Html::hiddenInput($csrfParam, $csrfToken, ['id' => 'confirm-csrf']) ?>
                <?= Html::hiddenInput('id', '', ['id' => 'confirm-draft-id']) ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDraftModalLabel">
                        <i class="fas fa-check-circle me-2 text-success"></i><?= Yii::t('app', 'Confirm movement') ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3" id="modal-email-info"></div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-bold"><?= Yii::t('app', 'Type') ?></label>
                            <?= Html::dropDownList('ImportedTransactions[transaction_type]', null,
                                $typeOptions,
                                ['class' => 'form-select', 'id' => 'modal-type']
                            ) ?>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">
                                <?= Yii::t('app', 'Date') ?>
                                <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ImportedTransactions[transaction_date]"
                                   id="modal-date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">
                                <?= Yii::t('app', 'Amount') ?> (€)
                                <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="ImportedTransactions[amount]"
                                   id="modal-amount" class="form-control" step="0.01" min="0.01" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold"><?= Yii::t('app', 'Description') ?></label>
                            <input type="text" name="ImportedTransactions[description]"
                                   id="modal-description" class="form-control" maxlength="255">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">
                                <?= Yii::t('app', 'Macro area') ?>
                                <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <select name="ImportedTransactions[category_id]"
                                        id="modal-category" class="form-select" required>
                                    <option value=""><?= Yii::t('app', '— Select —') ?></option>
                                </select>
                                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                                        data-qac-mode="category"
                                        data-qac-category-sel="#modal-category"
                                        data-qac-subcategory-sel="#modal-subcategory"
                                        data-qac-type-sel="#modal-type"
                                        data-qac-inline="#qac-inline-modal-category"
                                        data-ajax-url="<?= Html::encode($categoryAjaxUrl) ?>"
                                        data-csrf-param="<?= Html::encode($csrfParam) ?>"
                                        data-csrf-token="<?= Html::encode($csrfToken) ?>"
                                        title="<?= Yii::t('app', 'New category') ?>">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div id="qac-inline-modal-category" class="mt-1" style="display:none;">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control qac-name-input"
                                           placeholder="<?= Html::encode(Yii::t('app', 'Category name')) ?>" maxlength="120" autocomplete="off">
                                    <button type="button" class="btn btn-primary qac-confirm-btn"><?= Yii::t('app', 'Create') ?></button>
                                    <button type="button" class="btn btn-outline-secondary qac-cancel-btn">✕</button>
                                </div>
                                <div class="qac-error text-danger small mt-1" style="display:none;"></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold"><?= Yii::t('app', 'Subcategory') ?></label>
                            <div class="input-group">
                                <select name="ImportedTransactions[subcategory_id]"
                                        id="modal-subcategory" class="form-select" disabled>
                                    <option value=""><?= Yii::t('app', '— Optional —') ?></option>
                                </select>
                                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                                        data-qac-mode="subcategory"
                                        data-qac-category-sel="#modal-category"
                                        data-qac-subcategory-sel="#modal-subcategory"
                                        data-qac-inline="#qac-inline-modal-subcategory"
                                        data-ajax-url="<?= Html::encode($categoryAjaxUrl) ?>"
                                        data-csrf-param="<?= Html::encode($csrfParam) ?>"
                                        data-csrf-token="<?= Html::encode($csrfToken) ?>"
                                        title="<?= Yii::t('app', 'New subcategory') ?>">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div id="qac-inline-modal-subcategory" class="mt-1" style="display:none;">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control qac-name-input"
                                           placeholder="<?= Html::encode(Yii::t('app', 'Subcategory name')) ?>" maxlength="120" autocomplete="off">
                                    <button type="button" class="btn btn-primary qac-confirm-btn"><?= Yii::t('app', 'Create') ?></button>
                                    <button type="button" class="btn btn-outline-secondary qac-cancel-btn">✕</button>
                                </div>
                                <div class="qac-error text-danger small mt-1" style="display:none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= Yii::t('app', 'Cancel') ?>
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-1"></i><?= Yii::t('app', 'Save movement') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject hidden form -->
<form id="rejectDraftForm" method="post" action="<?= Html::encode($rejectUrl) ?>" style="display:none">
    <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
    <?= Html::hiddenInput('id', '', ['id' => 'reject-draft-id']) ?>
</form>
