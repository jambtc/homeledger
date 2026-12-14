<?php

declare(strict_types=1);

use app\components\AccountBalanceService;
use app\models\{BalanceReferences, BudgetCategories, Households, Roles, Transactions, Users};
use app\models\forms\BalanceReferenceForm;

final class AccountBalanceCest
{
    private int $household;
    private int $user;
    private int $category;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->household = (int)$I->haveRecord(Households::class, ['name' => 'Balance ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Balance role ' . $suffix, 'level' => 30]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only', 'first_name' => 'Balance', 'last_name' => 'Test', 'household_id' => $this->household, 'role_id' => $role, 'is_active' => 1, 'created_at' => time()]);
        $this->category = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $this->household, 'name' => 'Balance bills', 'slug' => $suffix, 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 1]);
        $I->amLoggedInAs($this->user);
    }

    public function unsetBalanceIsNotZeroAndCardOpensTheForm(FunctionalTester $I): void
    {
        $this->movement('expense', '2020-01-02', '46.00', '2020-01-02 10:00');
        $I->assertNull((new AccountBalanceService())->summary($this->household)['amount']);
        $I->amOnRoute('/site/dashboard');
        $I->see('Imposta saldo', '#account-balance-card');
        $I->seeElement('a#account-balance-card[href$="/balances/update"]');
    }

    public function onlyMovementsAfterTheReferenceMomentChangeTheBalance(FunctionalTester $I): void
    {
        $this->reference('1000.00', '2020-01-02 12:00:00');
        $this->movement('expense', '2020-01-01', '500.00', '2020-01-03 09:00');
        $this->movement('expense', '2020-01-02', '30.00', '2020-01-02 11:59');
        $this->movement('expense', '2020-01-02', '20.00', '2020-01-02 12:30');
        $this->movement('expense', '2020-01-05', '46.00', '2020-01-01 08:00');
        $this->movement('income', '2020-01-06', '100.50', '2020-01-06 08:00');
        $this->movement('expense', '2021-01-05', '300.00', '2020-01-03 08:00');
        $primary = $this->movement('expense', '2020-01-07', '10.00', '2020-01-07 08:00');
        $duplicate = $this->movement('expense', '2020-01-07', '10.00', '2020-01-07 08:01');
        Transactions::updateAll(['merged_into_id' => $primary], ['id' => $duplicate]);
        $I->assertSame('1024.50', (new AccountBalanceService())->summary($this->household, '2020-12-31')['amount']);
        $I->assertSame('724.50', (new AccountBalanceService())->summary($this->household, '2021-01-05')['amount']);
    }

    public function negativeBalanceAndLatestReferenceWins(FunctionalTester $I): void
    {
        $this->reference('-50.00', '2020-01-02 12:00:00');
        $this->movement('expense', '2020-01-03', '25.00', '2020-01-03 08:00');
        $I->assertSame('-75.00', (new AccountBalanceService())->summary($this->household, '2020-12-31')['amount']);
        $saved = (new AccountBalanceService())->saveReference($this->household, $this->user, new BalanceReferenceForm(['amount' => '200,10']));
        $I->assertSame('200.10', (string)$saved->amount);
        $I->assertSame('200.10', (new AccountBalanceService())->summary($this->household)['amount']);
        $I->assertSame('2', (string)BalanceReferences::find()->where(['household_id' => $this->household])->count());
    }

    public function currencyChangeRequiresANewBalance(FunctionalTester $I): void
    {
        $this->reference('1000.00', '2020-01-02 12:00:00');
        Households::updateAll(['currency' => 'USD'], ['id' => $this->household]);
        $I->assertNull((new AccountBalanceService())->summary($this->household)['amount']);
    }

    public function httpFlowSavesWithCsrfAndRejectsInvalidInput(FunctionalTester $I): void
    {
        $config = Yii::$app->getComponents()['request'];
        $config['enableCsrfValidation'] = true;
        Yii::$app->set('request', $config);
        $I->amOnRoute('/balances/update');
        $I->submitForm('#balance-reference-form', ['BalanceReferenceForm[amount]' => 'abc']);
        $I->seeElement('#balance-reference-form .is-invalid');
        $I->assertSame('0', (string)BalanceReferences::find()->where(['household_id' => $this->household])->count());
        $I->submitForm('#balance-reference-form', ['BalanceReferenceForm[amount]' => '1234,56']);
        $I->seeInCurrentUrl('/site/dashboard');
        $I->see('1.234,56', '#account-balance-card');
        $I->assertSame('1234.56', (string)BalanceReferences::find()->where(['household_id' => $this->household])->one()->amount);
        $I->sendAjaxPostRequest('/balances/update', ['BalanceReferenceForm' => ['amount' => '1']]);
        $I->seeResponseCodeIs(400);
        $I->assertSame('1', (string)BalanceReferences::find()->where(['household_id' => $this->household])->count());
    }

    public function ordinaryUserSeesTheBalanceButCannotChangeIt(FunctionalTester $I): void
    {
        $role = $I->haveRecord(Roles::class, ['description' => 'Balance ordinary ' . $this->user, 'level' => 10]);
        Users::updateAll(['role_id' => $role], ['id' => $this->user]);
        $I->grabComponent('user')->identity->refresh();
        $I->expectThrowable(\yii\web\ForbiddenHttpException::class, fn() => (new AccountBalanceService())->saveReference($this->household, $this->user, new BalanceReferenceForm(['amount' => '1'])));
        $I->amOnRoute('/balances/update');
        $I->seeResponseCodeIs(403);
        $I->amOnRoute('/site/dashboard');
        $I->see('Non impostato', '#account-balance-card');
        $I->dontSeeElement('a#account-balance-card');
    }

    public function foreignHouseholdAndAnonymousAreRejected(FunctionalTester $I): void
    {
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Foreign balance', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $I->expectThrowable(\yii\web\ForbiddenHttpException::class, fn() => (new AccountBalanceService())->saveReference($foreign, $this->user, new BalanceReferenceForm(['amount' => '1'])));
        $I->assertSame('0', (string)BalanceReferences::find()->where(['household_id' => $foreign])->count());
        $I->grabComponent('user')->logout(false);
        $I->amOnRoute('/balances/update');
        $I->seeInCurrentUrl('/site/login');
    }

    private function reference(string $amount, string $observedAt): void
    {
        (new BalanceReferences(['household_id' => $this->household, 'amount' => $amount, 'currency' => 'EUR', 'observed_at' => $observedAt, 'created_by' => $this->user, 'created_at' => time()]))->save(false);
    }

    private function movement(string $type, string $date, string $amount, string $createdAt): int
    {
        $movement = new Transactions(['household_id' => $this->household, 'category_id' => $this->category, 'type' => $type, 'amount' => $amount, 'transaction_date' => $date, 'description' => 'Balance fixture', 'source' => 'manual']);
        $movement->save(false);
        $created = (new \DateTimeImmutable($createdAt, new \DateTimeZone(BalanceReferences::TIME_ZONE)))->getTimestamp();
        Transactions::updateAll(['created_at' => $created], ['id' => $movement->id]);
        return (int)$movement->id;
    }
}
