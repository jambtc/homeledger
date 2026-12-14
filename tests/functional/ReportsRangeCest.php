<?php

declare(strict_types=1);

use app\models\BudgetCategories;
use app\models\Households;
use app\models\Roles;
use app\models\Transactions;
use app\models\Users;

final class ReportsRangeCest
{
    public function seeRangeReportTotalsAndFilters(FunctionalTester $I): void
    {
        $suffix = (string)microtime(true);
        $householdId = $I->haveRecord(Households::class, [
            'name' => 'Test Household ' . $suffix,
            'currency' => 'EUR',
            'fiscal_year_start_month' => 1,
        ]);
        $roleId = $I->haveRecord(Roles::class, [
            'description' => 'Tenant Admin',
            'level' => 20,
        ]);
        $userId = $I->haveRecord(Users::class, [
            'username' => 'user+' . str_replace('.', '', $suffix) . '@example.test',
            'password' => 'secret',
            'email' => 'user+' . str_replace('.', '', $suffix) . '@example.test',
            'first_name' => 'Range',
            'last_name' => 'Tester',
            'role_id' => $roleId,
            'household_id' => $householdId,
            'is_active' => 1,
            'created_at' => time(),
        ]);

        $salaryCategoryId = $I->haveRecord(BudgetCategories::class, [
            'household_id' => $householdId,
            'parent_id' => null,
            'type' => BudgetCategories::TYPE_INCOME,
            'name' => 'Salary',
            'slug' => 'salary-' . str_replace('.', '-', $suffix),
            'sort_order' => 10,
            'is_active' => 1,
            'grid_visible' => 1,
        ]);
        $carCategoryId = $I->haveRecord(BudgetCategories::class, [
            'household_id' => $householdId,
            'parent_id' => null,
            'type' => BudgetCategories::TYPE_EXPENSE,
            'name' => 'Auto',
            'slug' => 'auto-' . str_replace('.', '-', $suffix),
            'sort_order' => 20,
            'is_active' => 1,
            'grid_visible' => 1,
        ]);
        $telepassCategoryId = $I->haveRecord(BudgetCategories::class, [
            'household_id' => $householdId,
            'parent_id' => $carCategoryId,
            'type' => BudgetCategories::TYPE_EXPENSE,
            'name' => 'Telepass',
            'slug' => 'telepass-' . str_replace('.', '-', $suffix),
            'sort_order' => 10,
            'is_active' => 1,
            'grid_visible' => 1,
        ]);
        $hiddenCategoryId = $I->haveRecord(BudgetCategories::class, [
            'household_id' => $householdId,
            'parent_id' => null,
            'type' => BudgetCategories::TYPE_EXPENSE,
            'name' => 'Ignored expense',
            'slug' => 'ignored-expense-' . str_replace('.', '-', $suffix),
            'sort_order' => 30,
            'is_active' => 0,
            'grid_visible' => 0,
        ]);

        $I->haveRecord(Transactions::class, [
            'household_id' => $householdId,
            'type' => Transactions::TYPE_INCOME,
            'transaction_date' => '2024-01-10',
            'amount' => 3000,
            'category_id' => $salaryCategoryId,
            'description' => 'Salary 2024',
            'source' => Transactions::SOURCE_MANUAL,
            'created_by' => $userId,
        ]);
        $I->haveRecord(Transactions::class, [
            'household_id' => $householdId,
            'type' => Transactions::TYPE_EXPENSE,
            'transaction_date' => '2024-02-11',
            'amount' => 1000,
            'category_id' => $carCategoryId,
            'subcategory_id' => $telepassCategoryId,
            'description' => 'Telepass 2024',
            'source' => Transactions::SOURCE_MANUAL,
            'created_by' => $userId,
        ]);
        $I->haveRecord(Transactions::class, [
            'household_id' => $householdId,
            'type' => Transactions::TYPE_INCOME,
            'transaction_date' => '2025-01-10',
            'amount' => 3200,
            'category_id' => $salaryCategoryId,
            'description' => 'Salary 2025',
            'source' => Transactions::SOURCE_MANUAL,
            'created_by' => $userId,
        ]);
        $I->haveRecord(Transactions::class, [
            'household_id' => $householdId,
            'type' => Transactions::TYPE_EXPENSE,
            'transaction_date' => '2025-03-12',
            'amount' => 1200,
            'category_id' => $carCategoryId,
            'subcategory_id' => $telepassCategoryId,
            'description' => 'Telepass 2025',
            'source' => Transactions::SOURCE_MANUAL,
            'created_by' => $userId,
        ]);
        $I->haveRecord(Transactions::class, [
            'household_id' => $householdId,
            'type' => Transactions::TYPE_EXPENSE,
            'transaction_date' => '2025-04-12',
            'amount' => 999,
            'category_id' => $hiddenCategoryId,
            'description' => 'Hidden',
            'source' => Transactions::SOURCE_MANUAL,
            'created_by' => $userId,
        ]);

        $I->amLoggedInAs($userId);
        $I->amOnRoute('/reports/range', ['fromYear' => 2024, 'toYear' => 2025]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('#range-report-page');
        $I->seeElement('#chartRangeLine');
        $I->seeElement('#chartRangeBars');
        $I->seeElement('#chartRangeExpenseCategories');
        $I->see('2024');
        $I->see('2025');
        $I->see(\Yii::$app->formatter->asCurrency(6200, 'EUR'));
        $I->see(\Yii::$app->formatter->asCurrency(2200, 'EUR'));
        $I->see(\Yii::$app->formatter->asCurrency(4000, 'EUR'));
        $I->see('Auto');
        $I->dontSee('Ignored expense');

        $I->submitForm('form', [
            'fromYear' => '2025',
            'toYear' => '2025',
        ]);
        $I->seeInCurrentUrl('fromYear=2025');
        $I->seeInCurrentUrl('toYear=2025');
        $I->see(\Yii::$app->formatter->asCurrency(3200, 'EUR'));
        $I->see(\Yii::$app->formatter->asCurrency(1200, 'EUR'));
        $I->see(\Yii::$app->formatter->asCurrency(2000, 'EUR'));
    }
}
