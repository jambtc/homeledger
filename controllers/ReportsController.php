<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\AccountBalanceService;
use app\components\FinanceReportService;
use app\models\BudgetCategories;
use app\models\forms\ReportCategoryFilter;
use Yii;
use yii\filters\AccessControl;

class ReportsController extends BaseController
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

    public function actionAnnual(?int $year = null)
    {
        $household = $this->resolveCurrentHousehold();
        $currentYear = (int)date('Y');
        $selectedYear = $this->normalizeYear($year ?? (int)Yii::$app->request->get('year', $currentYear), $currentYear);

        $service = new FinanceReportService();
        $data = $service->buildYearlyData((int)$household->id, $selectedYear);
        $availableYears = $service->availableYears((int)$household->id);
        if (!in_array($selectedYear, $availableYears, true)) {
            $availableYears[] = $selectedYear;
        }
        rsort($availableYears, SORT_NUMERIC);

        return $this->render('annual', [
            'household' => $household,
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'data' => $data,
            'accountBalance' => (new AccountBalanceService())->summary((int)$household->id),
        ]);
    }

    public function actionRange(?int $fromYear = null, ?int $toYear = null)
    {
        $household = $this->resolveCurrentHousehold();
        $currentYear = (int)date('Y');
        $service = new FinanceReportService();
        $availableYears = $service->availableYears((int)$household->id);

        if (empty($availableYears)) {
            $availableYears = [$currentYear];
        }

        rsort($availableYears, SORT_NUMERIC);
        $minAvailableYear = (int)min($availableYears);
        $maxAvailableYear = (int)max($availableYears);

        $selectedFromYear = $this->normalizeYear(
            $fromYear ?? (int)Yii::$app->request->get('fromYear', $minAvailableYear),
            $minAvailableYear
        );
        $selectedToYear = $this->normalizeYear(
            $toYear ?? (int)Yii::$app->request->get('toYear', $maxAvailableYear),
            $maxAvailableYear
        );

        if ($selectedFromYear > $selectedToYear) {
            [$selectedFromYear, $selectedToYear] = [$selectedToYear, $selectedFromYear];
        }

        $filter = new ReportCategoryFilter();
        $filter->setAttributes(array_intersect_key(Yii::$app->request->queryParams, array_flip(['category_id', 'subcategory_id'])));
        $data = $service->buildRangeData((int)$household->id, $selectedFromYear, $selectedToYear, $filter);
        $categories = BudgetCategories::find()->where(['household_id' => $household->id, 'is_active' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])->asArray()->all();
        $categoryByType = ['both' => []];
        $categoryOptions = [];
        foreach ($categories as $category) {
            if ($category['parent_id'] === null) {
                $categoryByType['both'][] = ['id' => (int)$category['id'], 'name' => $category['name']];
                $categoryOptions[$category['id']] = $category['name'];
            }
        }
        $subcategoryByParent = [];
        foreach ($categories as $category) {
            if ($category['parent_id'] !== null && isset($categoryOptions[$category['parent_id']])) {
                $subcategoryByParent[$category['parent_id']][] = ['id' => (int)$category['id'], 'name' => $category['name']];
            }
        }
        $availableYears = array_values(array_unique(array_merge($availableYears, range($selectedFromYear, $selectedToYear))));
        rsort($availableYears, SORT_NUMERIC);

        return $this->render('range', [
            'household' => $household,
            'selectedFromYear' => $selectedFromYear,
            'selectedToYear' => $selectedToYear,
            'filter' => $filter,
            'categoryOptions' => $categoryOptions,
            'categoryByType' => $categoryByType,
            'subcategoryByParent' => $subcategoryByParent,
            'availableYears' => $availableYears,
            'data' => $data,
            'accountBalance' => (new AccountBalanceService())->summary((int)$household->id),
        ]);
    }

    private function normalizeYear(int $year, int $fallback): int
    {
        if ($year < 2000 || $year > ((int)date('Y') + 5)) {
            return $fallback;
        }

        return $year;
    }
}
