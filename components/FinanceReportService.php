<?php

declare(strict_types=1);

namespace app\components;

use app\models\BudgetCategories;
use app\models\Transactions;
use app\models\forms\ReportCategoryFilter;
use Yii;
use yii\db\Expression;
use yii\web\BadRequestHttpException;

class FinanceReportService
{
    public function buildYearlyData(int $householdId, int $year): array
    {
        $currentYear  = (int)date('Y');
        $currentMonth = (int)date('n');
        $maxMonth     = ($year === $currentYear) ? $currentMonth : 12;

        $startDate = sprintf('%04d-01-01', $year);
        $endDate   = sprintf('%04d-%02d-%02d', $year, $maxMonth, (int)date('t', mktime(0, 0, 0, $maxMonth, 1, $year)));

        $monthlySummary = [];
        for ($month = 1; $month <= $maxMonth; $month++) {
            $monthlySummary[$month] = [
                'month' => $month,
                'label' => str_pad((string)$month, 2, '0', STR_PAD_LEFT),
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
        }

        $monthlyRows = $this->buildActiveTransactionsQuery($householdId)
            ->select([
                'month_num' => new Expression('MONTH(t.transaction_date)'),
                't.type',
                'total' => new Expression('SUM(t.amount)'),
            ])
            ->andWhere(['between', 't.transaction_date', $startDate, $endDate])
            ->groupBy([new Expression('MONTH(t.transaction_date)'), 't.type'])
            ->asArray()
            ->all();

        foreach ($monthlyRows as $row) {
            $monthNum = (int)($row['month_num'] ?? 0);
            if (!isset($monthlySummary[$monthNum])) {
                continue;
            }

            $total = (float)($row['total'] ?? 0);
            if (($row['type'] ?? '') === Transactions::TYPE_INCOME) {
                $monthlySummary[$monthNum]['income'] = $total;
                continue;
            }
            if (($row['type'] ?? '') === Transactions::TYPE_EXPENSE) {
                $monthlySummary[$monthNum]['expense'] = $total;
            }
        }

        foreach ($monthlySummary as $monthNum => $values) {
            $monthlySummary[$monthNum]['net'] = round($values['income'] - $values['expense'], 2);
        }

        $incomeCategoryTotals = $this->buildCategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_INCOME);
        $expenseCategoryTotals = $this->buildCategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_EXPENSE);
        $incomeSubcategoryTotals = $this->buildSubcategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_INCOME);
        $expenseSubcategoryTotals = $this->buildSubcategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_EXPENSE);
        $incomeMonthlyMatrix = $this->buildCategoryMonthlyMatrix($householdId, $startDate, $endDate, Transactions::TYPE_INCOME, $maxMonth);
        $expenseMonthlyMatrix = $this->buildCategoryMonthlyMatrix($householdId, $startDate, $endDate, Transactions::TYPE_EXPENSE, $maxMonth);

        $monthlySummaryList = array_values($monthlySummary);
        $totalIncome = (float)array_sum(array_column($monthlySummaryList, 'income'));
        $totalExpense = (float)array_sum(array_column($monthlySummaryList, 'expense'));

        return [
            'year' => $year,
            'maxMonth' => $maxMonth,
            'monthlySummary' => $monthlySummaryList,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => round($totalIncome - $totalExpense, 2),
            'incomeCategoryTotals' => $incomeCategoryTotals,
            'expenseCategoryTotals' => $expenseCategoryTotals,
            'incomeSubcategoryTotals' => $incomeSubcategoryTotals,
            'expenseSubcategoryTotals' => $expenseSubcategoryTotals,
            'incomeMonthlyMatrix' => $incomeMonthlyMatrix,
            'expenseMonthlyMatrix' => $expenseMonthlyMatrix,
        ];
    }

    public function buildRangeData(int $householdId, int $fromYear, int $toYear, ?ReportCategoryFilter $filter = null): array
    {
        $filter ??= new ReportCategoryFilter();
        if (!$filter->validateForHousehold($householdId)) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid report category selection.'));
        }
        if ($fromYear < 2000 || $toYear < 2000 || $fromYear > (int)date('Y') + 5 || $toYear > (int)date('Y') + 5) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid report year range.'));
        }
        if ($fromYear > $toYear) {
            [$fromYear, $toYear] = [$toYear, $fromYear];
        }

        $startDate = sprintf('%04d-01-01', $fromYear);
        $endDate = sprintf('%04d-12-31', $toYear);

        $yearlySummary = [];
        for ($year = $fromYear; $year <= $toYear; $year++) {
            $yearlySummary[$year] = [
                'year' => $year,
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
        }

        $yearlyRows = $this->buildActiveTransactionsQuery($householdId, $filter)
            ->select([
                'year_num' => new Expression('YEAR(t.transaction_date)'),
                't.type',
                'total' => new Expression('SUM(t.amount)'),
            ])
            ->andWhere(['between', 't.transaction_date', $startDate, $endDate])
            ->groupBy([new Expression('YEAR(t.transaction_date)'), 't.type'])
            ->orderBy(['year_num' => SORT_ASC])
            ->asArray()
            ->all();

        foreach ($yearlyRows as $row) {
            $year = (int)($row['year_num'] ?? 0);
            if (!isset($yearlySummary[$year])) {
                continue;
            }

            $total = (float)($row['total'] ?? 0);
            if (($row['type'] ?? '') === Transactions::TYPE_INCOME) {
                $yearlySummary[$year]['income'] = $total;
                continue;
            }
            if (($row['type'] ?? '') === Transactions::TYPE_EXPENSE) {
                $yearlySummary[$year]['expense'] = $total;
            }
        }

        $previousExpense = null;
        foreach ($yearlySummary as $year => $values) {
            $yearlySummary[$year]['net'] = round($values['income'] - $values['expense'], 2);
            $change = $previousExpense === null ? null : round($values['expense'] - $previousExpense, 2);
            $yearlySummary[$year]['expense_change'] = $change;
            $yearlySummary[$year]['expense_change_percent'] = $previousExpense === null || $previousExpense == 0.0
                ? null : round($change / $previousExpense * 100, 2);
            $previousExpense = $values['expense'];
        }

        $expenseCategoryTotals = $this->buildCategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_EXPENSE, $filter);
        $incomeCategoryTotals = $this->buildCategoryTotals($householdId, $startDate, $endDate, Transactions::TYPE_INCOME, $filter);
        $yearlySummaryList = array_values($yearlySummary);
        $totalIncome = (float)array_sum(array_column($yearlySummaryList, 'income'));
        $totalExpense = (float)array_sum(array_column($yearlySummaryList, 'expense'));

        return [
            'fromYear' => $fromYear,
            'toYear' => $toYear,
            'yearlySummary' => $yearlySummaryList,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => round($totalIncome - $totalExpense, 2),
            'incomeCategoryTotals' => $incomeCategoryTotals,
            'expenseCategoryTotals' => $expenseCategoryTotals,
        ];
    }

    public function availableYears(int $householdId): array
    {
        $rows = $this->buildActiveTransactionsQuery($householdId)
            ->select(['year_value' => new Expression('YEAR(t.transaction_date)')])
            ->groupBy([new Expression('YEAR(t.transaction_date)')])
            ->orderBy(['year_value' => SORT_DESC])
            ->asArray()
            ->all();

        $years = array_values(array_unique(array_map(
            static fn(array $row): int => (int)($row['year_value'] ?? 0),
            $rows
        )));

        return array_values(array_filter($years, static fn(int $year): bool => $year > 0));
    }

    private function buildCategoryTotals(int $householdId, string $startDate, string $endDate, string $type, ?ReportCategoryFilter $filter = null): array
    {
        return $this->buildActiveTransactionsQuery($householdId, $filter)
            ->select([
                'category_id' => 't.category_id',
                'category_name' => 'c.name',
                'total' => new Expression('SUM(t.amount)'),
            ])
            ->andWhere(['t.type' => $type])
            ->andWhere(['between', 't.transaction_date', $startDate, $endDate])
            ->groupBy(['t.category_id', 'c.name'])
            ->orderBy(['total' => SORT_DESC])
            ->asArray()
            ->all();
    }

    private function buildSubcategoryTotals(int $householdId, string $startDate, string $endDate, string $type): array
    {
        $rows = $this->buildActiveTransactionsQuery($householdId)
            ->select([
                'category_id' => 't.category_id',
                'category_name' => 'c.name',
                'subcategory_id' => 't.subcategory_id',
                'subcategory_name' => new Expression('COALESCE(sc.name, c.name)'),
                'total' => new Expression('SUM(t.amount)'),
            ])
            ->andWhere(['t.type' => $type])
            ->andWhere(['between', 't.transaction_date', $startDate, $endDate])
            ->groupBy(['t.category_id', 'c.name', 't.subcategory_id', new Expression('COALESCE(sc.name, c.name)')])
            ->orderBy(['c.name' => SORT_ASC, 'total' => SORT_DESC])
            ->asArray()
            ->all();

        $grouped = [];
        foreach ($rows as $row) {
            $categoryId = (int)($row['category_id'] ?? 0);
            if (!isset($grouped[$categoryId])) {
                $grouped[$categoryId] = [
                    'category_id' => $categoryId,
                    'category_name' => (string)($row['category_name'] ?? ''),
                    'items' => [],
                ];
            }
            $grouped[$categoryId]['items'][] = [
                'subcategory_id' => (int)($row['subcategory_id'] ?? 0),
                'subcategory_name' => (string)($row['subcategory_name'] ?? ''),
                'total' => (float)($row['total'] ?? 0),
            ];
        }

        return array_values($grouped);
    }

    private function buildCategoryMonthlyMatrix(int $householdId, string $startDate, string $endDate, string $type, int $maxMonth = 12): array
    {
        $rows = $this->buildActiveTransactionsQuery($householdId)
            ->select([
                'category_id' => 't.category_id',
                'category_name' => 'c.name',
                'month_num' => new Expression('MONTH(t.transaction_date)'),
                'total' => new Expression('SUM(t.amount)'),
            ])
            ->andWhere(['t.type' => $type])
            ->andWhere(['between', 't.transaction_date', $startDate, $endDate])
            ->groupBy(['t.category_id', 'c.name', new Expression('MONTH(t.transaction_date)')])
            ->orderBy(['c.name' => SORT_ASC, 'month_num' => SORT_ASC])
            ->asArray()
            ->all();

        $matrix = [];
        foreach ($rows as $row) {
            $categoryId = (int)($row['category_id'] ?? 0);
            if (!isset($matrix[$categoryId])) {
                $matrix[$categoryId] = [
                    'category_id' => $categoryId,
                    'category_name' => (string)($row['category_name'] ?? ''),
                    'months' => array_fill(1, $maxMonth, 0.0),
                    'total' => 0.0,
                ];
            }

            $monthNum = (int)($row['month_num'] ?? 0);
            if ($monthNum < 1 || $monthNum > 12) {
                continue;
            }
            $amount = (float)($row['total'] ?? 0);
            $matrix[$categoryId]['months'][$monthNum] = $amount;
            $matrix[$categoryId]['total'] += $amount;
        }

        foreach ($matrix as $categoryId => $row) {
            $matrix[$categoryId]['total'] = round((float)$row['total'], 2);
        }

        return array_values($matrix);
    }

    private function buildActiveTransactionsQuery(int $householdId, ?ReportCategoryFilter $filter = null)
    {
        return Transactions::find()
            ->alias('t')
            ->innerJoin(['c' => BudgetCategories::tableName()], 'c.id = t.category_id AND c.household_id = t.household_id')
            ->leftJoin(['sc' => BudgetCategories::tableName()], 'sc.id = t.subcategory_id AND sc.household_id = t.household_id AND sc.parent_id = t.category_id')
            ->where([
                't.household_id' => $householdId,
                'c.is_active' => 1,
            ])
            ->andWhere([
                'or',
                ['t.subcategory_id' => null],
                ['sc.is_active' => 1],
            ])
            ->andFilterWhere(['t.category_id' => $filter?->category_id, 't.subcategory_id' => $filter?->subcategory_id]);
    }
}
