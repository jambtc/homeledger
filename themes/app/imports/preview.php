<?php

declare(strict_types=1);

use app\models\ImportRuns;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $run app\models\ImportRuns */
/* @var $summary array<string, mixed> */
/* @var $previewRows array<int, array<string, mixed>> */
/* @var $pageSize int */
/* @var $allRowsCount int */
/* @var $isTruncated bool */
/* @var $warnings string[] */
/* @var $errors string[] */
/* @var $previewMode string */
/* @var $runDestination string */
/* @var $canManageImports bool */

$this->title = Yii::t('app', 'Import preview #{id}', ['id' => (int)$run->id]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Movement import'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$statusLabel = ImportRuns::getStatusOptions()[$run->status] ?? $run->status;
$isRowTemplate = $previewMode === ImportRuns::FORMAT_ROW_TEMPLATE;
$hasBlockingErrors = !empty($errors);
?>


<div class="import-preview">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-search me-2"></i><?= Html::encode($this->title) ?></h1>
            <small class="text-muted">
                <?= Html::encode((string)$run->source_filename) ?>
                <?php if ($isRowTemplate && $runDestination !== ''): ?>
                    - <?= Html::encode($runDestination) ?>
                <?php endif; ?>
            </small>
        </div>
        <div class="mt-2 mt-md-0 d-flex gap-2">
            <?= Html::a('<i class="fas fa-arrow-left"></i> ' . Yii::t('app', 'Back'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm ml-1']) ?>
            <?php if ($canManageImports): ?>
                <?= Html::beginForm(['import', 'id' => $run->id], 'post', ['class' => 'd-inline']) ?>
                <button
                    type="submit"
                    class="btn btn-primary btn-sm"
                    <?= ($hasBlockingErrors || $run->status === ImportRuns::STATUS_IMPORTED || $allRowsCount === 0) ? 'disabled' : '' ?>
                >
                    <i class="fas fa-file-import"></i> <?= Yii::t('app', 'Confirm import') ?>
                </button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 col-6">
            <div class="card text-white bg-info">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= (int)($summary['rows_total'] ?? 0) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Rows total') ?></div>
                    </div>
                    <i class="fas fa-list fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <?php if ($isRowTemplate): ?>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-success">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Yii::$app->formatter->asCurrency((float)($summary['amount_total'] ?? 0), $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Total amount') ?></div>
                    </div>
                    <i class="fas fa-euro-sign fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-secondary">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Html::encode($runDestination !== '' ? $runDestination : '-') ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Destination') ?></div>
                    </div>
                    <i class="fas fa-tag fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-secondary">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Html::encode((string)$statusLabel) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Status') ?></div>
                    </div>
                    <i class="fas fa-info-circle fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
        <?php else: ?>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-success">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Yii::$app->formatter->asCurrency((float)($summary['income_total'] ?? 0), $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Income') ?></div>
                    </div>
                    <i class="fas fa-arrow-down fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-danger">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Yii::$app->formatter->asCurrency((float)($summary['expense_total'] ?? 0), $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Expense') ?></div>
                    </div>
                    <i class="fas fa-arrow-up fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card text-white bg-secondary">
                <div class="card-body d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="h5 mb-0"><?= Html::encode((string)$statusLabel) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Status') ?></div>
                    </div>
                    <i class="fas fa-info-circle fa-2x opacity-50"></i>
                </div>
            </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong><?= Yii::t('app', 'Blocking errors') ?></strong>
            <ul class="mb-0 mt-2 ps-3">
                <?php foreach ($errors as $error): ?>
                    <li><?= Html::encode((string)$error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($warnings)): ?>
        <div class="alert alert-warning">
            <strong><?= Yii::t('app', 'Warnings') ?></strong>
            <ul class="mb-0 mt-2 ps-3">
                <?php foreach ($warnings as $warning): ?>
                    <li><?= Html::encode((string)$warning) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-list me-2"></i><?= Yii::t('app', 'Preview rows') ?></h3>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small text-muted">
                    <?= Yii::t('app', 'Showing {shown} of {total}', ['shown' => count($previewRows), 'total' => $allRowsCount]) ?>
                </span>
                <?php if ($isRowTemplate && $pageSize > 0): ?>
                    <form method="get" action="<?= Url::to(['preview', 'id' => $run->id]) ?>" class="d-flex align-items-center gap-2 mb-0">
                        <input type="hidden" name="id" value="<?= (int)$run->id ?>">
                        <input type="hidden" name="page" value="1">
                        <label class="small text-muted mb-0" for="preview-per-page"><?= Yii::t('app', 'Rows/page') ?></label>
                        <select id="preview-per-page" name="per-page" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ([25, 50, 100, 200] as $option): ?>
                                <option value="<?= $option ?>" <?= $pageSize === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if ($isRowTemplate): ?>
                                <th><?= Yii::t('app', 'Date') ?></th>
                                <th class="text-end"><?= Yii::t('app', 'Amount') ?></th>
                                <th><?= Yii::t('app', 'Description') ?></th>
                            <?php else: ?>
                                <th><?= Yii::t('app', 'Sheet') ?></th>
                                <th><?= Yii::t('app', 'Date') ?></th>
                                <th><?= Yii::t('app', 'Type') ?></th>
                                <th><?= Yii::t('app', 'Category') ?></th>
                                <th><?= Yii::t('app', 'Subcategory') ?></th>
                                <th><?= Yii::t('app', 'Description') ?></th>
                                <th class="text-end"><?= Yii::t('app', 'Amount') ?></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($previewRows)): ?>
                            <tr>
                                <td colspan="<?= $isRowTemplate ? 3 : 7 ?>" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($previewRows as $row): ?>
                                <?php if ($isRowTemplate): ?>
                                    <tr>
                                        <td><?= Yii::$app->formatter->asDate((string)$row['transaction_date']) ?></td>
                                        <td class="text-end"><?= Yii::$app->formatter->asCurrency((float)$row['amount'], $household->currency) ?></td>
                                        <td><?= Html::encode((string)($row['description'] ?? '')) ?></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td><?= Html::encode((string)$row['sheet']) ?></td>
                                        <td><?= Yii::$app->formatter->asDate((string)$row['transaction_date']) ?></td>
                                        <td><?= Html::encode((string)$row['type']) ?></td>
                                        <td><?= Html::encode((string)$row['macro_label']) ?></td>
                                        <td><?= Html::encode((string)$row['subcategory_label']) ?></td>
                                        <td><?= Html::encode((string)$row['description']) ?></td>
                                        <td class="text-end"><?= Yii::$app->formatter->asCurrency((float)$row['amount'], $household->currency) ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-md-none p-2">
                <?php if (empty($previewRows)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($previewRows as $row): ?>
                        <div class="dashboard-mobile-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong><?= Html::encode($isRowTemplate ? Yii::$app->formatter->asDate((string)$row['transaction_date']) : (string)$row['sheet']) ?></strong>
                                <span><?= Yii::$app->formatter->asCurrency((float)$row['amount'], $household->currency) ?></span>
                            </div>
                            <div class="small text-muted"><?= Yii::$app->formatter->asDate((string)$row['transaction_date']) ?></div>
                            <?php if ($isRowTemplate): ?>
                                <div><?= Html::encode((string)($row['description'] ?? '')) ?></div>
                            <?php else: ?>
                                <div class="small text-muted"><?= Html::encode((string)$row['macro_label']) ?> / <?= Html::encode((string)$row['subcategory_label']) ?></div>
                                <div><?= Html::encode((string)$row['description']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($isTruncated): ?>
            <div class="card-footer small text-muted">
                <?= Yii::t('app', 'Preview truncated for performance. Full dataset will be imported.') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
