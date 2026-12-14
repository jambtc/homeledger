<?php

declare(strict_types=1);

use app\models\ImportRuns;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $uploadModel app\models\forms\ImportUploadForm */
/* @var $runs app\models\ImportRuns[] */
/* @var $categoryOptions array<int,string> */
/* @var $subcategoryMap array<int,array<int,array<string,mixed>>> */
/* @var $canManageImports bool */

$this->title = Yii::t('app', 'Movement import');
$this->params['breadcrumbs'][] = $this->title;

$selectedCategory = (int)($uploadModel->category_id ?? 0);
$selectedSubcategory = (int)($uploadModel->subcategory_id ?? 0);
$subcategoryJson = yii\helpers\Json::htmlEncode($subcategoryMap);
$subcategoryPrompt = yii\helpers\Json::htmlEncode(Yii::t('app', 'Optional subcategory'));
?>


<div class="container-fluid imports-index">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-file-excel me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-upload me-2"></i><?= Yii::t('app', 'Upload file') ?></h3>
        </div>
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => Url::to(['upload']),
                'options' => ['enctype' => 'multipart/form-data'],
            ]); ?>

            <div class="row g-2">
                <div class="col-12 col-md-6">
                    <?= $form->field($uploadModel, 'category_id')->dropDownList($categoryOptions, [
                        'prompt' => Yii::t('app', 'Select macro area'),
                        'id' => 'import-category',
                    ]) ?>
                </div>
                <div class="col-12 col-md-6">
                    <?= $form->field($uploadModel, 'subcategory_id')->dropDownList([], [
                        'prompt' => Yii::t('app', 'Optional subcategory'),
                        'id' => 'import-subcategory',
                    ]) ?>
                </div>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-8">
                    <?= $form->field($uploadModel, 'file')->fileInput([
                        'class' => 'form-control',
                        'accept' => '.xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv',
                        'required' => true,
                    ])->label(Yii::t('app', 'Import file (.xlsx, .xls, .csv)')) ?>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary w-100" <?= $canManageImports ? '' : 'disabled' ?>>
                        <i class="fas fa-upload"></i> <?= Yii::t('app', 'Upload and preview') ?>
                    </button>
                </div>
            </div>

            <?php ActiveForm::end(); ?>

            <div class="small text-muted">
                <?= Yii::t('app', 'Columns expected: Date, Amount, optional Description. First row may be headers.') ?>
            </div>
            <?php if (!$canManageImports): ?>
                <div class="alert alert-warning mt-3 mb-0 py-2">
                    <?= Yii::t('app', 'Only owner/editor can upload and import files.') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-history me-2"></i><?= Yii::t('app', 'Recent import runs') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th><?= Yii::t('app', 'Date') ?></th>
                            <th><?= Yii::t('app', 'Source file') ?></th>
                            <th><?= Yii::t('app', 'Destination') ?></th>
                            <th><?= Yii::t('app', 'Format') ?></th>
                            <th><?= Yii::t('app', 'Status') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Rows total') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Rows created') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Rows skipped') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($runs)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($runs as $run): ?>
                                <?php
                                $destination = '';
                                $formatLabel = (string)$run->import_format !== ''
                                    ? (ImportRuns::getFormatOptions()[$run->import_format] ?? (string)$run->import_format)
                                    : Yii::t('app', 'Legacy workbook');
                                if ((string)($run->import_format ?? '') === ImportRuns::FORMAT_ROW_TEMPLATE) {
                                    $destination = $run->category !== null ? (string)$run->category->name : '';
                                    if ($run->subcategory !== null) {
                                        $destination .= ' / ' . (string)$run->subcategory->name;
                                    }
                                }
                                ?>
                                <tr>
                                    <td><?= (int)$run->id ?></td>
                                    <td><?= Yii::$app->formatter->asDatetime((int)$run->created_at) ?></td>
                                    <td><?= Html::encode((string)$run->source_filename) ?></td>
                                    <td><?= Html::encode($destination) ?></td>
                                    <td><?= Html::encode($formatLabel) ?></td>
                                    <td><?= Html::encode(ImportRuns::getStatusOptions()[$run->status] ?? $run->status) ?></td>
                                    <td class="text-end"><?= (int)$run->rows_total ?></td>
                                    <td class="text-end"><?= (int)$run->rows_created ?></td>
                                    <td class="text-end"><?= (int)$run->rows_skipped ?></td>
                                    <td class="text-end">
                                        <?= Html::a(Yii::t('app', 'Preview'), ['preview', 'id' => $run->id], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-md-none p-2">
                <?php if (empty($runs)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($runs as $run): ?>
                        <?php
                        $destination = '';
                        if ((string)($run->import_format ?? '') === ImportRuns::FORMAT_ROW_TEMPLATE) {
                            $destination = $run->category !== null ? (string)$run->category->name : '';
                            if ($run->subcategory !== null) {
                                $destination .= ' / ' . (string)$run->subcategory->name;
                            }
                        }
                        ?>
                        <div class="dashboard-mobile-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>#<?= (int)$run->id ?></strong>
                                <span class="small text-muted"><?= Html::encode(ImportRuns::getStatusOptions()[$run->status] ?? $run->status) ?></span>
                            </div>
                            <div class="small text-muted mb-1"><?= Yii::$app->formatter->asDatetime((int)$run->created_at) ?></div>
                            <div class="small mb-1"><?= Html::encode((string)$run->source_filename) ?></div>
                            <div class="small text-muted mb-1"><?= Html::encode($destination) ?></div>
                            <div class="d-flex justify-content-between small">
                                <span><?= Yii::t('app', 'Rows total') ?>: <?= (int)$run->rows_total ?></span>
                                <span><?= Yii::t('app', 'Rows created') ?>: <?= (int)$run->rows_created ?></span>
                            </div>
                            <div class="mt-2 text-end">
                                <?= Html::a(Yii::t('app', 'Preview'), ['preview', 'id' => $run->id], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
    (function () {
        const map = {$subcategoryJson};
        const category = document.getElementById('import-category');
        const subcategory = document.getElementById('import-subcategory');
        const initialCategory = {$selectedCategory};
        const initialSubcategory = {$selectedSubcategory};
        const promptLabel = {$subcategoryPrompt};

        if (!category || !subcategory) {
            return;
        }

        function repopulateSubcategories(categoryId, selectedId) {
            const rows = map[String(categoryId)] || map[categoryId] || [];
            subcategory.innerHTML = '';

            const prompt = document.createElement('option');
            prompt.value = '';
            prompt.textContent = promptLabel;
            subcategory.appendChild(prompt);

            rows.forEach(function (row) {
                const opt = document.createElement('option');
                opt.value = String(row.id);
                opt.textContent = row.name;
                if (selectedId && Number(row.id) === Number(selectedId)) {
                    opt.selected = true;
                }
                subcategory.appendChild(opt);
            });
        }

        category.addEventListener('change', function () {
            repopulateSubcategories(category.value, 0);
        });

        if (initialCategory > 0) {
            repopulateSubcategories(initialCategory, initialSubcategory);
        } else {
            repopulateSubcategories(category.value, initialSubcategory);
        }
    })();
JS);
?>
