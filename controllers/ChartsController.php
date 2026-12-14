<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\FinanceReportService;
use app\models\Transactions;
use Yii;
use yii\filters\AccessControl;
use yii\web\Response;

class ChartsController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionAnnual(?int $year = null): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $household = $this->resolveCurrentHousehold();
        $currentYear = (int)date('Y');
        $selectedYear = $this->normalizeYear($year ?? (int)Yii::$app->request->get('year', $currentYear), $currentYear);

        $service = new FinanceReportService();
        $data = $service->buildYearlyData((int)$household->id, $selectedYear);

        return [
            'year' => $selectedYear,
            'labels' => array_map(static fn(array $row): string => (string)$row['label'], $data['monthlySummary']),
            'datasets' => [
                [
                    'key' => 'income',
                    'label' => Yii::t('app', 'Income'),
                    'data' => array_map(static fn(array $row): float => (float)$row['income'], $data['monthlySummary']),
                ],
                [
                    'key' => 'expense',
                    'label' => Yii::t('app', 'Expense'),
                    'data' => array_map(static fn(array $row): float => (float)$row['expense'], $data['monthlySummary']),
                ],
                [
                    'key' => 'net',
                    'label' => Yii::t('app', 'Net balance'),
                    'data' => array_map(static fn(array $row): float => (float)$row['net'], $data['monthlySummary']),
                ],
            ],
            'expenseByCategory' => [
                'labels' => array_map(static fn(array $row): string => (string)$row['category_name'], $data['expenseCategoryTotals']),
                'values' => array_map(static fn(array $row): float => (float)$row['total'], $data['expenseCategoryTotals']),
            ],
            'totals' => [
                'income' => (float)$data['totalIncome'],
                'expense' => (float)$data['totalExpense'],
                'net' => (float)$data['netBalance'],
            ],
        ];
    }

    public function actionSubcategories(?int $year = null, ?int $categoryId = null, ?string $type = null): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $household = $this->resolveCurrentHousehold();
        $currentYear = (int)date('Y');
        $selectedYear = $this->normalizeYear($year ?? (int)Yii::$app->request->get('year', $currentYear), $currentYear);
        $selectedType = in_array((string)$type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)
            ? (string)$type
            : Transactions::TYPE_EXPENSE;

        $service = new FinanceReportService();
        $data = $service->buildYearlyData((int)$household->id, $selectedYear);
        $groups = $selectedType === Transactions::TYPE_INCOME
            ? $data['incomeSubcategoryTotals']
            : $data['expenseSubcategoryTotals'];

        if ($categoryId === null || $categoryId <= 0) {
            $first = $groups[0] ?? null;
            if ($first === null) {
                return [
                    'year' => $selectedYear,
                    'type' => $selectedType,
                    'category_id' => 0,
                    'labels' => [],
                    'values' => [],
                ];
            }
            $categoryId = (int)$first['category_id'];
        }

        $selectedGroup = null;
        foreach ($groups as $group) {
            if ((int)($group['category_id'] ?? 0) === (int)$categoryId) {
                $selectedGroup = $group;
                break;
            }
        }

        $items = $selectedGroup['items'] ?? [];

        return [
            'year' => $selectedYear,
            'type' => $selectedType,
            'category_id' => (int)$categoryId,
            'category_name' => (string)($selectedGroup['category_name'] ?? ''),
            'labels' => array_map(static fn(array $row): string => (string)$row['subcategory_name'], $items),
            'values' => array_map(static fn(array $row): float => (float)$row['total'], $items),
        ];
    }

    private function normalizeYear(int $year, int $fallback): int
    {
        if ($year < 2000 || $year > ((int)date('Y') + 5)) {
            return $fallback;
        }

        return $year;
    }
}
