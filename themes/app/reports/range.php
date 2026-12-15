<?php

use app\assets\ReportsAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $selectedFromYear int */
/* @var $selectedToYear int */
/* @var $availableYears int[] */
/* @var $data array */
/* @var $accountBalance array */

$this->title = Yii::t('app', 'Range Report');
$this->params['breadcrumbs'][] = $this->title;
ReportsAsset::register($this);

$yearlySummary = $data['yearlySummary'] ?? [];
$subcategoryOptions = [];
foreach ($subcategoryByParent[$filter->category_id] ?? [] as $subcategory) {
    $subcategoryOptions[$subcategory['id']] = $subcategory['name'];
}
$selection = array_filter([$categoryOptions[$filter->category_id] ?? null, $subcategoryOptions[$filter->subcategory_id] ?? null], static fn($name): bool => $name !== null);
$rangeParams = ['range', 'fromYear' => $selectedFromYear, 'toYear' => $selectedToYear];
$changeLabel = static function (array $row) use ($household): string {
    if ($row['expense_change'] === null) return '-';
    return ($row['expense_change'] > 0 ? '+' : '') . Yii::$app->formatter->asCurrency($row['expense_change'], $household->currency);
};
$percentLabel = static function (array $row): string {
    if ($row['expense_change_percent'] === null) return '-';
    return ($row['expense_change_percent'] > 0 ? '+' : '') . Yii::$app->formatter->asPercent($row['expense_change_percent'] / 100, 2);
};
$yearLabels = array_map(static fn(array $row): string => (string)$row['year'], $yearlySummary);
$yearIncome = array_map(static fn(array $row): float => (float)$row['income'], $yearlySummary);
$yearExpense = array_map(static fn(array $row): float => (float)$row['expense'], $yearlySummary);
$yearNet = array_map(static fn(array $row): float => (float)$row['net'], $yearlySummary);
$expenseCategoryTotals = $data['expenseCategoryTotals'] ?? [];
$incomeCategoryTotals = $data['incomeCategoryTotals'] ?? [];
$defaultAnnualYear = $selectedToYear > 0 ? $selectedToYear : ((int)($availableYears[0] ?? date('Y')));

$config = [
    'currency' => $household->currency,
    'locale' => Yii::$app->language,
    'yearLabels' => $yearLabels,
    'yearIncome' => $yearIncome,
    'yearExpense' => $yearExpense,
    'yearNet' => $yearNet,
    'categoryByType' => $categoryByType,
    'subcategoryByParent' => $subcategoryByParent,
    'expenseCategoryLabels' => array_map(static fn(array $row): string => (string)$row['category_name'], $expenseCategoryTotals),
    'expenseCategoryValues' => array_map(static fn(array $row): float => (float)$row['total'], $expenseCategoryTotals),
    'labels' => [
        'income' => Yii::t('app', 'Income'),
        'expense' => Yii::t('app', 'Expense'),
        'net' => Yii::t('app', 'Net balance'),
    ],
];
?>


<div class="container-fluid" id="range-report-page" data-config='<?= Json::htmlEncode($config) ?>'>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-calendar-alt me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
    </div>
            <form id="range-report-filters" method="get" action="<?= Url::to(['range']) ?>" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-2">
                    <label class="form-label" for="report-from-year"><?= Yii::t('app', 'From year') ?></label>
                    <select id="report-from-year" name="fromYear" class="form-select">
                        <?php foreach ($availableYears as $year): ?>
                            <option value="<?= (int)$year ?>" <?= (int)$year === $selectedFromYear ? 'selected' : '' ?>><?= (int)$year ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="report-to-year"><?= Yii::t('app', 'To year') ?></label>
                    <select id="report-to-year" name="toYear" class="form-select">
                        <?php foreach ($availableYears as $year): ?>
                            <option value="<?= (int)$year ?>" <?= (int)$year === $selectedToYear ? 'selected' : '' ?>><?= (int)$year ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="report-category"><?= Yii::t('app', 'Macro area') ?></label>
                    <?= Html::dropDownList('category_id', $filter->category_id, $categoryOptions, ['id' => 'report-category', 'class' => 'form-select', 'prompt' => Yii::t('app', 'All')]) ?>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="report-subcategory"><?= Yii::t('app', 'Subcategory') ?></label>
                    <?= Html::dropDownList('subcategory_id', $filter->subcategory_id, $subcategoryOptions, ['id' => 'report-subcategory', 'class' => 'form-select', 'prompt' => Yii::t('app', 'All'), 'disabled' => !$subcategoryOptions]) ?>
                </div>
                <div class="col-12 col-md-2 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit"><?= Yii::t('app', 'Apply') ?></button>
                    <?= Html::a(Yii::t('app', 'Reset'), $rangeParams, ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            </form>
    <p id="report-category-selection" class="fw-semibold text-break"><?= Html::encode($selection ? implode(' / ', $selection) : Yii::t('app', 'All categories')) ?></p>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <?= Html::a('<i class="fas fa-calendar-alt"></i> ' . Yii::t('app', 'Annual'), ['annual', 'year' => $defaultAnnualYear], ['class' => 'btn btn-outline-primary btn-sm']) ?>
        <?= Html::a('<i class="fas fa-calendar"></i> ' . Yii::t('app', 'Range'), array_merge($rangeParams, ['category_id' => $filter->category_id, 'subcategory_id' => $filter->subcategory_id]), ['class' => 'btn btn-primary btn-sm']) ?>
    </div>



    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card hl-summary-card bg-success">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency((float)($data['totalIncome'] ?? 0), $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Income') ?></div>
                    </div>
                    <i class="fas fa-arrow-down fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card hl-summary-card bg-danger">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency((float)($data['totalExpense'] ?? 0), $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Expense') ?></div>
                    </div>
                    <i class="fas fa-arrow-up fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <?php $net = (float)($data['netBalance'] ?? 0); ?>
            <div class="card hl-summary-card <?= $net >= 0 ? 'bg-info' : 'bg-warning' ?>">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency($net, $household->currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Net balance') ?></div>
                    </div>
                    <i class="fas fa-wallet fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <?= $this->render('../site/_accountBalance', ['accountBalance' => $accountBalance, 'currency' => $household->currency]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 col-12">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i><?= Yii::t('app', 'Yearly trend') ?></h3>
                </div>
                <div class="card-body">
                    <div style="height: 280px;">
                        <canvas id="chartRangeLine"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-12 mt-3 mt-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i><?= Yii::t('app', 'Expenses by macro area') ?></h3>
                </div>
                <div class="card-body">
                    <div style="height: 280px;">
                        <canvas id="chartRangeExpenseCategories"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-balance-scale me-2"></i><?= Yii::t('app', 'Yearly comparison') ?></h3>
        </div>
        <div class="card-body">
            <div style="height: 280px;">
                <canvas id="chartRangeBars"></canvas>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-table me-2"></i><?= Yii::t('app', 'Yearly totals') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Year') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Income') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Expense') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Net balance') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Expense change') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Expense change (%)') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($yearlySummary)): ?>
                            <tr>
                                    <td colspan="6" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($yearlySummary as $row): ?>
                                <?php $rowNet = (float)($row['net'] ?? 0); ?>
                                <tr data-report-year="<?= (int)$row['year'] ?>">
                                    <td><?= (int)($row['year'] ?? 0) ?></td>
                                    <td class="text-end text-success"><?= Yii::$app->formatter->asCurrency((float)($row['income'] ?? 0), $household->currency) ?></td>
                                    <td class="text-end text-danger"><?= Yii::$app->formatter->asCurrency((float)($row['expense'] ?? 0), $household->currency) ?></td>
                                    <td class="text-end <?= $rowNet >= 0 ? 'text-primary' : 'text-warning' ?>"><?= Yii::$app->formatter->asCurrency($rowNet, $household->currency) ?></td>
                                    <td class="text-end report-expense-change"><?= $changeLabel($row) ?></td>
                                    <td class="text-end report-expense-percent" title="<?= Html::encode(Yii::t('app', 'Percentage unavailable without a nonzero previous year.')) ?>"><?= $percentLabel($row) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                <?php if (empty($yearlySummary)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($yearlySummary as $row): ?>
                        <?php $rowNet = (float)($row['net'] ?? 0); ?>
                        <div class="report-mobile-group" data-report-year="<?= (int)$row['year'] ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="report-mobile-group__title mb-0"><?= (int)($row['year'] ?? 0) ?></span>
                                <span class="report-mobile-row__total <?= $rowNet >= 0 ? 'text-primary' : 'text-warning' ?>"><?= Yii::$app->formatter->asCurrency($rowNet, $household->currency) ?></span>
                            </div>
                            <div class="report-mobile-row">
                                <span class="text-muted"><?= Yii::t('app', 'Income') ?></span>
                                <span class="text-success"><?= Yii::$app->formatter->asCurrency((float)($row['income'] ?? 0), $household->currency) ?></span>
                            </div>
                            <div class="report-mobile-row">
                                <span class="text-muted"><?= Yii::t('app', 'Expense') ?></span>
                                <span class="text-danger"><?= Yii::$app->formatter->asCurrency((float)($row['expense'] ?? 0), $household->currency) ?></span>
                            </div>
                            <div class="report-mobile-row flex-wrap gap-1">
                                <span class="text-muted"><?= Yii::t('app', 'Expense change') ?></span>
                                <span class="report-expense-change"><?= $changeLabel($row) ?></span>
                            </div>
                            <div class="report-mobile-row flex-wrap gap-1">
                                <span class="text-muted" title="<?= Html::encode(Yii::t('app', 'Expense change (%)')) ?>"><?= Yii::t('app', 'Change (%)') ?></span>
                                <span class="report-expense-percent"><?= $percentLabel($row) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-lg-6 col-12">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-arrow-up me-2 text-danger"></i><?= Yii::t('app', 'Expense details') ?></h3>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?= Yii::t('app', 'Macro area') ?></th>
                                <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expenseCategoryTotals)): ?>
                                <tr>
                                    <td colspan="2" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($expenseCategoryTotals as $row): ?>
                                    <tr>
                                        <td><?= Html::encode((string)($row['category_name'] ?? '')) ?></td>
                                        <td class="text-end text-danger"><?= Yii::$app->formatter->asCurrency((float)($row['total'] ?? 0), $household->currency) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mt-3 mt-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-arrow-down me-2 text-success"></i><?= Yii::t('app', 'Income details') ?></h3>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?= Yii::t('app', 'Macro area') ?></th>
                                <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($incomeCategoryTotals)): ?>
                                <tr>
                                    <td colspan="2" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($incomeCategoryTotals as $row): ?>
                                    <tr>
                                        <td><?= Html::encode((string)($row['category_name'] ?? '')) ?></td>
                                        <td class="text-end text-success"><?= Yii::$app->formatter->asCurrency((float)($row['total'] ?? 0), $household->currency) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
