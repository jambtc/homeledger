<?php

declare(strict_types=1);

use app\components\FinanceReportService;
use app\models\{BudgetCategories, Households, Roles, Transactions, Users};
use app\models\forms\ReportCategoryFilter;

final class CategoryCostHistoryCest
{
    private int $household;
    private int $user;
    private int $car;
    private int $insurance;
    private int $fuel;
    private int $inactive;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->household = (int)$I->haveRecord(Households::class, ['name' => 'Cost history ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'History member ' . $suffix, 'level' => 10]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test',
            'password' => 'test-only', 'first_name' => 'History', 'last_name' => 'Member', 'role_id' => $role, 'household_id' => $this->household, 'is_active' => 1, 'created_at' => time()]);
        $this->car = $this->category($I, 'Car <script>alert(1)</script>', null, 1, 0);
        $this->insurance = $this->category($I, 'Insurance', $this->car, 1, 0);
        $this->fuel = $this->category($I, 'Fuel', $this->car);
        $this->inactive = $this->category($I, 'Inactive private child', $this->car, 0);
        foreach ([2022 => '450.00', 2023 => '495.00', 2025 => '600.00'] as $year => $amount) {
            $this->movement($I, $year, $amount, $this->insurance);
        }
        $this->movement($I, 2022, '50.00', null);
        $this->movement($I, 2022, '100.00', $this->fuel);
        $this->movement($I, 2023, '30.00', $this->insurance, 'income');
        $this->movement($I, 2023, '999.00', $this->inactive);
        $I->amLoggedInAs($this->user);
    }

    public function exactSelectionHasZeroYearsAndExpenseChanges(FunctionalTester $I): void
    {
        $data = $this->report();
        $I->assertSame([2022, 2023, 2024, 2025], array_column($data['yearlySummary'], 'year'));
        $I->assertSame([450.0, 495.0, 0.0, 600.0], array_column($data['yearlySummary'], 'expense'));
        $I->assertSame([null, 45.0, -495.0, 600.0], array_column($data['yearlySummary'], 'expense_change'));
        $I->assertSame([null, 10.0, -100.0, null], array_column($data['yearlySummary'], 'expense_change_percent'));
        $I->assertSame(1545.0, $data['totalExpense']);
        $I->assertSame(30.0, $data['totalIncome']);
        $I->assertSame(1545.0, (float)$data['expenseCategoryTotals'][0]['total']);
        $I->assertSame(30.0, (float)$data['incomeCategoryTotals'][0]['total']);
        $macro = (new FinanceReportService())->buildRangeData($this->household, 2025, 2022, new ReportCategoryFilter(['category_id' => $this->car]));
        $I->assertSame(1695.0, $macro['totalExpense']);
        $I->assertSame(2022, $macro['fromYear']);
        $I->assertSame(2025, $macro['toYear']);
    }

    public function disabledAndMergedRowsStayExcludedAndDecimalsRound(FunctionalTester $I): void
    {
        $duplicate = $this->movement($I, 2022, '450.00', $this->insurance);
        $primary = (int)Transactions::find()->where(['household_id' => $this->household, 'subcategory_id' => $this->insurance, 'transaction_date' => '2022-06-01'])->min('id');
        Transactions::updateAll(['merged_into_id' => $primary], ['id' => $duplicate]);
        $this->movement($I, 2022, '0.10', $this->insurance);
        $this->movement($I, 2022, '0.20', $this->insurance);
        $I->assertEqualsWithDelta(1545.30, $this->report()['totalExpense'], 0.00001);
        BudgetCategories::updateAll(['is_active' => 0], ['id' => $this->fuel]);
        $I->assertEqualsWithDelta(1595.30, (new FinanceReportService())->buildRangeData($this->household, 2022, 2025)['totalExpense'], 0.00001);
    }

    public function httpFiltersPersistAndNamesAreEscaped(FunctionalTester $I): void
    {
        $I->amOnRoute('/reports/range', ['fromYear' => 2022, 'toYear' => 2025, 'category_id' => $this->car, 'subcategory_id' => $this->insurance]);
        $I->seeResponseCodeIs(200);
        $I->seeInField('#report-category', (string)$this->car);
        $I->seeInField('#report-subcategory', (string)$this->insurance);
        $I->see('Insurance', '#report-category-selection');
        $I->seeElement('[data-report-year="2024"]');
        $I->dontSeeElement('#range-report-page script');
        $I->dontSee('Inactive private child');
        $I->see(Yii::$app->formatter->asCurrency(1545, 'EUR'));
        $I->submitForm('#range-report-filters', ['fromYear' => '2023', 'toYear' => '2025', 'category_id' => (string)$this->car, 'subcategory_id' => (string)$this->insurance]);
        $I->seeInCurrentUrl('category_id=' . $this->car);
        $I->seeInCurrentUrl('subcategory_id=' . $this->insurance);
        $I->see(Yii::$app->formatter->asCurrency(1095, 'EUR'));
        $I->amOnRoute('/reports/range', ['fromYear' => 2024, 'toYear' => 2024, 'category_id' => $this->car, 'subcategory_id' => $this->insurance]);
        $I->seeResponseCodeIs(200);
        $I->see(Yii::$app->formatter->asCurrency(0, 'EUR'));
    }

    public function invalidSelectionsNeverBroadenScope(FunctionalTester $I): void
    {
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Private foreign household', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $foreignCategory = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $foreign, 'name' => 'Private foreign insurance', 'slug' => 'foreign-history', 'type' => 'expense', 'is_active' => 1]);
        foreach ([$foreign, $this->household] as $household) {
            $I->haveRecord(Transactions::class, ['household_id' => $household, 'category_id' => $foreignCategory, 'type' => 'expense',
                'amount' => '9999.00', 'transaction_date' => '2023-06-01', 'source' => 'manual']);
        }
        $I->assertSame(1695.0, (new FinanceReportService())->buildRangeData($this->household, 2022, 2025)['totalExpense']);
        $otherMacro = $this->category($I, 'Other macro', null);
        $otherChild = $this->category($I, 'Other child', $otherMacro);
        foreach ([
            ['category_id' => $foreignCategory], ['category_id' => $this->insurance],
            ['category_id' => $this->car, 'subcategory_id' => $this->inactive],
            ['subcategory_id' => $this->insurance], ['category_id' => $this->car, 'subcategory_id' => $foreignCategory],
            ['category_id' => $this->car, 'subcategory_id' => $otherChild],
            ['category_id' => [$this->car]], ['subcategory_id' => ['1']], ['category_id' => '1 OR 1=1'], ['category_id' => 0],
        ] as $selection) {
            // The custom route builder rewrites array parameters; exercise the actual HTTP query instead.
            $I->amOnPage('/reports/range?' . http_build_query(array_merge(['fromYear' => 2022, 'toYear' => 2025], $selection)));
            $I->seeResponseCodeIs(400);
            $I->dontSee('Private foreign insurance');
            $I->dontSeeElement('#range-report-page');
        }
        $I->expectThrowable(\yii\web\BadRequestHttpException::class, fn() => (new FinanceReportService())->buildRangeData($this->household, 1, 99999));
        $I->grabComponent('user')->logout(false);
        $I->amOnRoute('/reports/range', ['category_id' => $this->car]);
        $I->seeInCurrentUrl('/site/login');
    }

    private function report(): array
    {
        return (new FinanceReportService())->buildRangeData($this->household, 2022, 2025,
            new ReportCategoryFilter(['category_id' => $this->car, 'subcategory_id' => $this->insurance]));
    }

    private function category(FunctionalTester $I, string $name, ?int $parent, int $active = 1, int $visible = 1): int
    {
        return (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $this->household, 'name' => $name, 'slug' => bin2hex(random_bytes(6)),
            'parent_id' => $parent, 'type' => 'both', 'is_active' => $active, 'grid_visible' => $visible]);
    }

    private function movement(FunctionalTester $I, int $year, string $amount, ?int $subcategory, string $type = 'expense'): int
    {
        return (int)$I->haveRecord(Transactions::class, ['household_id' => $this->household, 'category_id' => $this->car, 'subcategory_id' => $subcategory,
            'type' => $type, 'amount' => $amount, 'transaction_date' => $year . '-06-01', 'description' => 'Synthetic history', 'source' => 'manual']);
    }
}
