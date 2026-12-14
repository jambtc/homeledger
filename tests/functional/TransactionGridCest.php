<?php

declare(strict_types=1);

use app\models\{BudgetCategories, Households, Roles, Transactions, Users};

final class TransactionGridCest
{
    private int $user;
    private int $category;
    private int $child;
    private int $movement;
    private int $foreignCategory;
    private int $foreignMovement;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $role = $I->haveRecord(Roles::class, ['description' => 'Grid member ' . $suffix, 'level' => 10]);
        foreach ([false, true] as $foreign) {
            $household = $I->haveRecord(Households::class, ['name' => 'Grid ' . $suffix . (int)$foreign, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
            $category = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $household, 'name' => 'Grid macro', 'slug' => 'grid-macro', 'type' => 'both', 'is_active' => 1]);
            $child = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $household, 'parent_id' => $category,
                'name' => 'Child <script>alert(1)</script>', 'slug' => 'grid-child', 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1]);
            $movement = (int)$I->haveRecord(Transactions::class, ['household_id' => $household, 'category_id' => $category,
                'subcategory_id' => $child, 'type' => 'expense', 'amount' => '12.00', 'transaction_date' => '2022-01-10', 'source' => 'manual']);
            if ($foreign) {
                $this->foreignCategory = $category;
                $this->foreignMovement = $movement;
            } else {
                $this->category = $category;
                $this->child = $child;
                $this->movement = $movement;
                $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test',
                    'password' => 'test-only', 'first_name' => 'Grid', 'last_name' => 'Member', 'role_id' => $role, 'household_id' => $household, 'is_active' => 1, 'created_at' => time()]);
            }
        }
        $I->amLoggedInAs($this->user);
    }

    public function editReturnsToOriginalGridAndCancelPreservesFilters(FunctionalTester $I): void
    {
        $I->amOnRoute('/transactions/update', $this->context());
        $I->seeResponseCodeIs(200);
        $I->seeElement('.transactions-update a[href*="/transactions/grid"]');
        $I->submitForm('.transactions-update form', ['Transactions[amount]' => '19.25', 'Transactions[transaction_date]' => '2022-02-18',
            'Transactions[subcategory_id]' => (string)$this->child]);
        $I->seeInCurrentUrl('/transactions/grid');
        $I->seeInField('select[name="year"]', '2022');
        $I->seeInField('select[name="macro_category_id"]', (string)$this->category);
        $I->seeInField('input[name="show_all"]', '1');
        $I->see(Yii::$app->formatter->asCurrency(19.25, 'EUR'), '#grid-grand-total');
        $I->see(Yii::$app->formatter->asCurrency(19.25, 'EUR'), '[data-grid-column-total="2"]');
        $I->dontSeeElement('#transactions-grid-table script');
        $I->seeElement('.grid-cell-btn-td[role="button"][tabindex="0"]');
        $I->dontSeeElement('.grid-cell-btn-td button');
        $I->amOnRoute('/transactions/update', $this->context());
        $I->click('.transactions-update a[href*="/transactions/grid"]');
        $I->seeInField('select[name="year"]', '2022');
        $I->seeInField('select[name="macro_category_id"]', (string)$this->category);
        $I->seeInField('input[name="show_all"]', '1');
    }

    public function invalidContextAndForeignRecordsAreRejected(FunctionalTester $I): void
    {
        foreach ([['return_to' => 'https://example.test'], ['grid_year' => ['2022']], ['grid_year' => '2101'],
            ['grid_type' => ['expense']], ['grid_show_all' => '2'], ['grid_category_id' => $this->foreignCategory],
            ['grid_category_id' => $this->child], ['grid_category_id' => '1 OR 1=1']] as $override) {
            $I->amOnPage('/transactions/update?' . http_build_query(array_replace($this->context(), $override)));
            $I->seeResponseCodeIs(400);
            $I->dontSeeElement('.transactions-update');
        }
        $I->amOnRoute('/transactions/update', array_replace($this->context(), ['id' => $this->foreignMovement]));
        $I->seeResponseCodeIs(404);
        $I->assertSame('12.00', Transactions::findOne($this->movement)->amount);
        $I->grabComponent('user')->logout(false);
        $I->amOnRoute('/transactions/update', $this->context());
        $I->seeInCurrentUrl('/site/login');
    }

    public function listOriginStillReturnsToList(FunctionalTester $I): void
    {
        $I->amOnRoute('/transactions/update', ['id' => $this->movement]);
        $I->submitForm('.transactions-update form', ['Transactions[amount]' => '13.00']);
        $I->seeInCurrentUrl('/transactions/index');
        $I->assertSame('expense', Transactions::findOne($this->movement)->type);
    }

    private function context(): array
    {
        return ['id' => $this->movement, 'return_to' => 'grid', 'grid_year' => '2022', 'grid_type' => 'expense',
            'grid_category_id' => (string)$this->category, 'grid_show_all' => '1'];
    }
}
