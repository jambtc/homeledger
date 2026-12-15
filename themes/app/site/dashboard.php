<?php

use app\assets\SiteDashboardAsset;
use app\components\PaymentEvidence;
use app\models\Transactions;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households|null */
/* @var $currency string */
/* @var $selectedYear int */
/* @var $availableYears int[] */
/* @var $monthlySummary array<int, array<string, mixed>> */
/* @var $totalIncome float */
/* @var $totalExpense float */
/* @var $netBalance float */
/* @var $recentTransactions app\models\Transactions[] */
/* @var $expenseByCategory array<int, array<string, mixed>> */

$this->title = Yii::t('app', 'Dashboard');
$this->params['breadcrumbs'][] = $this->title;

SiteDashboardAsset::register($this);

$dashboardConfig = [
    'monthlyLabels' => array_map(static fn(array $row): string => (string)$row['label'], $monthlySummary),
    'monthlyIncome' => array_map(static fn(array $row): float => (float)$row['income'], $monthlySummary),
    'monthlyExpense' => array_map(static fn(array $row): float => (float)$row['expense'], $monthlySummary),
    'categoryLabels' => array_map(static fn(array $row): string => (string)$row['label'], $expenseByCategory),
    'categoryValues' => array_map(static fn(array $row): float => (float)$row['total'], $expenseByCategory),
    'currency' => $currency,
    'labels' => [
        'income' => Yii::t('app', 'Income'),
        'expense' => Yii::t('app', 'Expense'),
    ],
];
?>


<div class="container-fluid" id="dashboard-page" data-config='<?= Json::htmlEncode($dashboardConfig) ?>'>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-md-between mb-3">
        <div>
            <h1 class="h4 mb-1"><i class="fas fa-tachometer-alt me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <form method="get" action="<?= Url::to(['site/dashboard']) ?>" class="mt-2 mt-md-0">
            <label for="year-filter" class="visually-hidden"><?= Yii::t('app', 'Year') ?></label>
            <div class="input-group input-group-sm">
                <select id="year-filter" name="year" class="form-select">
                    <?php foreach ($availableYears as $year): ?>
                        <option value="<?= (int)$year ?>" <?= (int)$year === $selectedYear ? 'selected' : '' ?>>
                            <?= (int)$year ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit"><?= Yii::t('app', 'Apply') ?></button>
            </div>
        </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New income'), ['/transactions/create', 'type' => Transactions::TYPE_INCOME], ['class' => 'btn btn-success btn-sm']) ?>
        <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New expense'), ['/transactions/create', 'type' => Transactions::TYPE_EXPENSE], ['class' => 'btn btn-danger btn-sm']) ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card hl-summary-card bg-success">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency($totalIncome, $currency) ?></div>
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
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency($totalExpense, $currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Expense') ?></div>
                    </div>
                    <i class="fas fa-arrow-up fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card hl-summary-card <?= $netBalance >= 0 ? 'bg-info' : 'bg-warning' ?>">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= Yii::$app->formatter->asCurrency($netBalance, $currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Net balance') ?></div>
                    </div>
                    <i class="fas fa-wallet fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <?php
            $canSetBalance = Yii::$app->privilegeRole->can('householder');
            $balanceTag = $canSetBalance ? 'a' : 'div';
            $balanceOptions = [
                'id' => 'account-balance-card',
                'class' => 'card hl-summary-card text-decoration-none ' . ($accountBalance['amount'] === null ? 'bg-secondary' : 'bg-blue'),
                'title' => $accountBalance['reference'] === null ? null : Yii::t('app', 'Last update: {date}', ['date' => $accountBalance['reference']->observedLabel]),
            ];
            if ($canSetBalance) $balanceOptions['href'] = Url::to(['/balances/update']);
            ?>
            <?= Html::beginTag($balanceTag, $balanceOptions) ?>
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="h4 mb-0"><?= $accountBalance['amount'] === null
                            ? Html::encode($canSetBalance ? Yii::t('app', 'Set balance') : Yii::t('app', 'Not set'))
                            : Yii::$app->formatter->asCurrency($accountBalance['amount'], $currency) ?></div>
                        <div class="small opacity-75"><?= Yii::t('app', 'Account balance') ?></div>
                        <?php if ((float)$accountBalance['due'] > 0): ?>
                            <div class="small" id="account-balance-due"><?= Html::encode(Yii::t('app', 'To pay: {amount}', ['amount' => Yii::$app->formatter->asCurrency($accountBalance['due'], $currency)])) ?></div>
                        <?php endif; ?>
                    </div>
                    <i class="fas fa-university fa-2x opacity-50"></i>
                </div>
            <?= Html::endTag($balanceTag) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 col-12">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i><?= Yii::t('app', 'Monthly trend') ?></h3>
                </div>
                <div class="card-body">
                    <?php if ($household): ?>
                        <div style="height:260px;">
                            <canvas id="chartMonthlyTrend"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="mb-0 text-muted"><?= Yii::t('app', 'No data available') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5 col-12 mt-3 mt-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i><?= Yii::t('app', 'Expense by macro area') ?></h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($expenseByCategory)): ?>
                        <div style="height:260px;">
                            <canvas id="chartExpenseByCategory"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="mb-0 text-muted"><?= Yii::t('app', 'No data available') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-table me-2"></i><?= Yii::t('app', 'Monthly summary') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Month') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Income') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Expense') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Net') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlySummary as $row): ?>
                            <tr>
                                <td><?= Html::encode((string)$row['label']) ?></td>
                                <td class="text-end text-success"><?= Yii::$app->formatter->asCurrency((float)$row['income'], $currency) ?></td>
                                <td class="text-end text-danger"><?= Yii::$app->formatter->asCurrency((float)$row['expense'], $currency) ?></td>
                                <td class="text-end <?= ((float)$row['net'] >= 0 ? 'text-success' : 'text-danger') ?>">
                                    <?= Yii::$app->formatter->asCurrency((float)$row['net'], $currency) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-md-none">
                <?php foreach ($monthlySummary as $row): ?>
                    <div class="dashboard-mobile-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong><?= Html::encode((string)$row['label']) ?></strong>
                            <span class="<?= ((float)$row['net'] >= 0 ? 'text-success' : 'text-danger') ?>">
                                <?= Yii::$app->formatter->asCurrency((float)$row['net'], $currency) ?>
                            </span>
                        </div>
                        <div class="small d-flex justify-content-between">
                            <span class="text-muted"><?= Yii::t('app', 'Income') ?></span>
                            <span class="text-success"><?= Yii::$app->formatter->asCurrency((float)$row['income'], $currency) ?></span>
                        </div>
                        <div class="small d-flex justify-content-between">
                            <span class="text-muted"><?= Yii::t('app', 'Expense') ?></span>
                            <span class="text-danger"><?= Yii::$app->formatter->asCurrency((float)$row['expense'], $currency) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-list me-2"></i><?= Yii::t('app', 'Recent movements') ?></h3>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Date') ?></th>
                            <th><?= Yii::t('app', 'Type') ?></th>
                            <th><?= Yii::t('app', 'Category') ?></th>
                            <th><?= Yii::t('app', 'Description') ?></th>
                            <th><?= Yii::t('app', 'Status') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Amount') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $transaction): ?>
                                <?php
                                $isExpense = $transaction->type === Transactions::TYPE_EXPENSE;
                                $signedAmount = $isExpense ? (0 - (float)$transaction->amount) : (float)$transaction->amount;
                                $categoryLabel = trim(
                                    (string)($transaction->category->name ?? '') .
                                    (($transaction->subcategory && $transaction->subcategory->name !== '') ? ' / ' . (string)$transaction->subcategory->name : '')
                                );
                                ?>
                                <tr>
                                    <td><?= Yii::$app->formatter->asDate($transaction->transaction_date) ?></td>
                                    <td>
                                        <span class="badge <?= $isExpense ? 'bg-danger' : 'bg-success' ?>">
                                            <?= Html::encode(Transactions::getTypeOptions()[$transaction->type] ?? $transaction->type) ?>
                                        </span>
                                    </td>
                                    <td><?= Html::encode($categoryLabel) ?></td>
                                    <td><?= Html::encode((string)$transaction->description) ?></td>
                                    <td class="text-nowrap"><?= $this->render('../transactions/_paymentStatus', ['status' => PaymentEvidence::movement($transaction)]) ?></td>
                                    <td class="text-end text-nowrap <?= $signedAmount >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= Yii::$app->formatter->asCurrency($signedAmount, $currency) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-md-none">
                <?php if (empty($recentTransactions)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($recentTransactions as $transaction): ?>
                        <?php
                        $isExpense = $transaction->type === Transactions::TYPE_EXPENSE;
                        $signedAmount = $isExpense ? (0 - (float)$transaction->amount) : (float)$transaction->amount;
                        $categoryLabel = trim(
                            (string)($transaction->category->name ?? '') .
                            (($transaction->subcategory && $transaction->subcategory->name !== '') ? ' / ' . (string)$transaction->subcategory->name : '')
                        );
                        ?>
                        <div class="dashboard-mobile-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-muted"><?= Yii::$app->formatter->asDate($transaction->transaction_date) ?></span>
                                <span class="<?= $signedAmount >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= Yii::$app->formatter->asCurrency($signedAmount, $currency) ?>
                                </span>
                            </div>
                            <div class="small mb-1">
                                <span class="badge <?= $isExpense ? 'bg-danger' : 'bg-success' ?>">
                                    <?= Html::encode(Transactions::getTypeOptions()[$transaction->type] ?? $transaction->type) ?>
                                </span>
                                <?= $this->render('../transactions/_paymentStatus', ['status' => PaymentEvidence::movement($transaction)]) ?>
                            </div>
                            <div class="small text-muted"><?= Html::encode($categoryLabel) ?></div>
                            <div><?= Html::encode((string)$transaction->description) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
