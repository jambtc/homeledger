<?php

use app\assets\ReportsAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $selectedYear int */
/* @var $availableYears int[] */
/* @var $data array */
/* @var $accountBalance array */

$this->title = Yii::t('app', 'Annual Report');
$this->params['breadcrumbs'][] = $this->title;
ReportsAsset::register($this);

$monthlySummary = $data['monthlySummary'] ?? [];
$monthLabels = array_map(static fn(array $row): string => (string)$row['label'], $monthlySummary);
$monthIncome = array_map(static fn(array $row): float => (float)$row['income'], $monthlySummary);
$monthExpense = array_map(static fn(array $row): float => (float)$row['expense'], $monthlySummary);
$monthNet = array_map(static fn(array $row): float => (float)$row['net'], $monthlySummary);

$expenseCategoryTotals = $data['expenseCategoryTotals'] ?? [];
$incomeCategoryTotals = $data['incomeCategoryTotals'] ?? [];
$expenseSubcategoryTotals = $data['expenseSubcategoryTotals'] ?? [];
$incomeSubcategoryTotals = $data['incomeSubcategoryTotals'] ?? [];
$expenseMonthlyMatrix = $data['expenseMonthlyMatrix'] ?? [];
$incomeMonthlyMatrix = $data['incomeMonthlyMatrix'] ?? [];
$rangeFromYear = empty($availableYears) ? $selectedYear : (int)min($availableYears);
$rangeToYear = empty($availableYears) ? $selectedYear : (int)max($availableYears);

$subcategoryMap = [];
foreach ($expenseSubcategoryTotals as $group) {
    $categoryId = (int)($group['category_id'] ?? 0);
    $subcategoryMap[(string)$categoryId] = [
        'categoryName' => (string)($group['category_name'] ?? ''),
        'labels' => array_map(static fn(array $row): string => (string)$row['subcategory_name'], $group['items'] ?? []),
        'values' => array_map(static fn(array $row): float => (float)$row['total'], $group['items'] ?? []),
    ];
}

$config = [
    'currency' => $household->currency,
    'monthLabels' => $monthLabels,
    'monthIncome' => $monthIncome,
    'monthExpense' => $monthExpense,
    'monthNet' => $monthNet,
    'expenseCategoryLabels' => array_map(static fn(array $row): string => (string)$row['category_name'], $expenseCategoryTotals),
    'expenseCategoryValues' => array_map(static fn(array $row): float => (float)$row['total'], $expenseCategoryTotals),
    'expenseSubcategoryMap' => $subcategoryMap,
    'labels' => [
        'income' => Yii::t('app', 'Income'),
        'expense' => Yii::t('app', 'Expense'),
        'net' => Yii::t('app', 'Net balance'),
        'subcategories' => Yii::t('app', 'Subcategories'),
    ],
];
?>


<div class="container-fluid" id="annual-report-page" data-config='<?= Json::htmlEncode($config) ?>'>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-chart-line me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <div class="mt-2 mt-md-0">
            <form method="get" action="<?= Url::to(['annual']) ?>">
                <div class="input-group input-group-sm">
                    <select name="year" class="form-select">
                        <?php foreach ($availableYears as $year): ?>
                            <option value="<?= (int)$year ?>" <?= (int)$year === $selectedYear ? 'selected' : '' ?>><?= (int)$year ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary"><?= Yii::t('app', 'Apply') ?></button>
                </div>
            </form>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?= Html::a('<i class="fas fa-calendar-alt"></i> ' . Yii::t('app', 'Annual'), ['annual', 'year' => $selectedYear], ['class' => 'btn btn-primary btn-sm active']) ?>
        <?= Html::a('<i class="fas fa-calendar"></i> ' . Yii::t('app', 'Range'), ['range', 'fromYear' => $rangeFromYear, 'toYear' => $rangeToYear], ['class' => 'btn btn-outline-primary btn-sm']) ?>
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
                    <h3 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i><?= Yii::t('app', 'Monthly trend') ?></h3>
                </div>
                <div class="card-body">
                    <div style="height: 280px;">
                        <canvas id="chartAnnualLine"></canvas>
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
                        <canvas id="chartExpenseCategories"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <h3 class="card-title mb-2 mb-md-0"><i class="fas fa-list me-2"></i><?= Yii::t('app', 'Expense subcategories') ?></h3>
            <select id="subcategory-chart-select" class="form-select form-select-sm" style="max-width: 320px;">
                <?php foreach ($expenseSubcategoryTotals as $group): ?>
                    <option value="<?= (int)($group['category_id'] ?? 0) ?>"><?= Html::encode((string)($group['category_name'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="card-body">
            <div style="height: 260px;">
                <canvas id="chartSubcategories"></canvas>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-arrow-up me-2 text-danger"></i><?= Yii::t('app', 'Annual expenses by macro area') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Macro area') ?></th>
                            <?php foreach ($monthLabels as $label): ?>
                                <th class="text-end"><?= Html::encode($label) ?></th>
                            <?php endforeach; ?>
                            <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expenseMonthlyMatrix)): ?>
                            <tr>
                                <td colspan="<?= count($monthLabels) + 2 ?>" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($expenseMonthlyMatrix as $row): ?>
                                <tr>
                                    <td><?= Html::encode((string)$row['category_name']) ?></td>
                                    <?php for ($m = 1; $m <= count($monthLabels); $m++): ?>
                                        <td class="text-end"><?= Yii::$app->formatter->asCurrency((float)($row['months'][$m] ?? 0), $household->currency) ?></td>
                                    <?php endfor; ?>
                                    <td class="text-end text-danger"><?= Yii::$app->formatter->asCurrency((float)$row['total'], $household->currency) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                <?php if (empty($expenseMonthlyMatrix)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($expenseMonthlyMatrix as $row): ?>
                        <details class="report-mobile-details">
                            <summary class="report-mobile-row">
                                <span><?= Html::encode((string)$row['category_name']) ?></span>
                                <span class="report-mobile-row__total text-danger"><?= Yii::$app->formatter->asCurrency((float)$row['total'], $household->currency) ?></span>
                            </summary>
                            <div class="report-mobile-details__body">
                                <?php for ($m = 1; $m <= count($monthLabels); $m++): ?>
                                    <?php $val = (float)($row['months'][$m] ?? 0); ?>
                                    <?php if ($val > 0): ?>
                                        <div class="report-mobile-row">
                                            <span class="text-muted"><?= Html::encode($monthLabels[$m - 1]) ?></span>
                                            <span><?= Yii::$app->formatter->asCurrency($val, $household->currency) ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-arrow-down me-2 text-success"></i><?= Yii::t('app', 'Annual income by macro area') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Macro area') ?></th>
                            <?php foreach ($monthLabels as $label): ?>
                                <th class="text-end"><?= Html::encode($label) ?></th>
                            <?php endforeach; ?>
                            <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($incomeMonthlyMatrix)): ?>
                            <tr>
                                <td colspan="<?= count($monthLabels) + 2 ?>" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($incomeMonthlyMatrix as $row): ?>
                                <tr>
                                    <td><?= Html::encode((string)$row['category_name']) ?></td>
                                    <?php for ($m = 1; $m <= count($monthLabels); $m++): ?>
                                        <td class="text-end"><?= Yii::$app->formatter->asCurrency((float)($row['months'][$m] ?? 0), $household->currency) ?></td>
                                    <?php endfor; ?>
                                    <td class="text-end text-success"><?= Yii::$app->formatter->asCurrency((float)$row['total'], $household->currency) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                <?php if (empty($incomeMonthlyMatrix)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($incomeMonthlyMatrix as $row): ?>
                        <details class="report-mobile-details">
                            <summary class="report-mobile-row">
                                <span><?= Html::encode((string)$row['category_name']) ?></span>
                                <span class="report-mobile-row__total text-success"><?= Yii::$app->formatter->asCurrency((float)$row['total'], $household->currency) ?></span>
                            </summary>
                            <div class="report-mobile-details__body">
                                <?php for ($m = 1; $m <= count($monthLabels); $m++): ?>
                                    <?php $val = (float)($row['months'][$m] ?? 0); ?>
                                    <?php if ($val > 0): ?>
                                        <div class="report-mobile-row">
                                            <span class="text-muted"><?= Html::encode($monthLabels[$m - 1]) ?></span>
                                            <span><?= Yii::$app->formatter->asCurrency($val, $household->currency) ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </details>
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
                <div class="card-body">
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><?= Yii::t('app', 'Macro area') ?></th>
                                    <th><?= Yii::t('app', 'Subcategory') ?></th>
                                    <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($expenseSubcategoryTotals)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($expenseSubcategoryTotals as $group): ?>
                                        <?php foreach (($group['items'] ?? []) as $item): ?>
                                            <tr>
                                                <td><?= Html::encode((string)($group['category_name'] ?? '')) ?></td>
                                                <td><?= Html::encode((string)($item['subcategory_name'] ?? '')) ?></td>
                                                <td class="text-end text-danger"><?= Yii::$app->formatter->asCurrency((float)($item['total'] ?? 0), $household->currency) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-md-none">
                        <?php if (empty($expenseSubcategoryTotals)): ?>
                            <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                        <?php else: ?>
                            <?php foreach ($expenseSubcategoryTotals as $group): ?>
                                <div class="report-mobile-group">
                                    <div class="report-mobile-group__title"><?= Html::encode((string)($group['category_name'] ?? '')) ?></div>
                                    <?php foreach (($group['items'] ?? []) as $item): ?>
                                        <div class="report-mobile-row">
                                            <span><?= Html::encode((string)($item['subcategory_name'] ?? '')) ?></span>
                                            <span class="report-mobile-row__total text-danger"><?= Yii::$app->formatter->asCurrency((float)($item['total'] ?? 0), $household->currency) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 col-12 mt-3 mt-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-arrow-down me-2 text-success"></i><?= Yii::t('app', 'Income details') ?></h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><?= Yii::t('app', 'Macro area') ?></th>
                                    <th><?= Yii::t('app', 'Subcategory') ?></th>
                                    <th class="text-end"><?= Yii::t('app', 'Total') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($incomeSubcategoryTotals)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($incomeSubcategoryTotals as $group): ?>
                                        <?php foreach (($group['items'] ?? []) as $item): ?>
                                            <tr>
                                                <td><?= Html::encode((string)($group['category_name'] ?? '')) ?></td>
                                                <td><?= Html::encode((string)($item['subcategory_name'] ?? '')) ?></td>
                                                <td class="text-end text-success"><?= Yii::$app->formatter->asCurrency((float)($item['total'] ?? 0), $household->currency) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-md-none">
                        <?php if (empty($incomeSubcategoryTotals)): ?>
                            <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                        <?php else: ?>
                            <?php foreach ($incomeSubcategoryTotals as $group): ?>
                                <div class="report-mobile-group">
                                    <div class="report-mobile-group__title"><?= Html::encode((string)($group['category_name'] ?? '')) ?></div>
                                    <?php foreach (($group['items'] ?? []) as $item): ?>
                                        <div class="report-mobile-row">
                                            <span><?= Html::encode((string)($item['subcategory_name'] ?? '')) ?></span>
                                            <span class="report-mobile-row__total text-success"><?= Yii::$app->formatter->asCurrency((float)($item['total'] ?? 0), $household->currency) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
