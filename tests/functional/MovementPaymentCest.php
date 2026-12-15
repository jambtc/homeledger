<?php

declare(strict_types=1);

use app\components\AccountBalanceService;
use app\components\EmailImportService;
use app\components\MovementPaymentService;
use app\components\PaymentEvidence;
use app\components\TransactionMergeService;
use app\models\{BalanceReferences, BudgetCategories, Households, ImportedEmails, ImportedTransactions, Roles, TransactionPayments, Transactions, Users};
use app\models\forms\PaymentStatusForm;
use app\models\forms\TransactionMergeForm;
use app\models\search\TransactionsSearch;

/** SIP-051: one payment status per movement, and an account balance without unpaid bills. */
final class MovementPaymentCest
{
    private int $household;
    private int $user;
    private int $category;
    private int $sequence = 0;
    private FunctionalTester $I;

    public function _before(FunctionalTester $I): void
    {
        $this->I = $I;
        $suffix = bin2hex(random_bytes(6));
        $this->household = (int)$I->haveRecord(Households::class, ['name' => 'Payment ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Payment role ' . $suffix, 'level' => 10]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only', 'first_name' => 'Payment', 'last_name' => 'Test', 'household_id' => $this->household, 'role_id' => $role, 'is_active' => 1, 'created_at' => time()]);
        $this->category = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $this->household, 'name' => 'Bills', 'slug' => $suffix, 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 1]);
        (new BalanceReferences(['household_id' => $this->household, 'amount' => '1000.00', 'currency' => 'EUR', 'observed_at' => $this->day(-20) . ' 12:00:00', 'created_by' => $this->user, 'created_at' => time()]))->save(false);
        $I->amLoggedInAs($this->user);
    }

    public function everyMovementHasAStatus(FunctionalTester $I): void
    {
        $I->assertSame('collected', $this->status($this->movement('income', 'manual', -3)));
        foreach (['manual', 'import', 'installment'] as $source) {
            $I->assertSame('paid', $this->status($this->movement('expense', $source, -3)));
        }
        $I->assertSame('due', $this->status($this->movement('expense', 'installment', 10)));
        $direct = $this->movement('expense', 'import', -3);
        $this->evidence($direct, 'Vodafone invoice');
        $I->assertSame('paid', $this->status($direct));
        $I->assertSame('paid', $this->status($this->movement('expense', 'email_import', -3)));
        $alert = $this->movement('expense', 'email_import', -3);
        $this->evidence($alert, 'Card authorization');
        $I->assertSame('paid', $this->status($alert));
        $bill = $this->movement('expense', 'email_import', -3);
        $this->evidence($bill, 'Vodafone invoice');
        $I->assertSame('due', $this->status($bill));
        $this->evidence($bill, 'Payment confirmation', -2, '9.99');
        $I->assertSame('due', $this->status($bill), 'A receipt for another amount proves nothing.');
        $this->evidence($bill, 'Payment confirmation', -2);
        $I->assertSame('paid', $this->status($bill));
        // The date of a bill is often its deadline: a receipt wins over a future date.
        $early = $this->movement('expense', 'email_import', 10);
        $this->evidence($early, 'Vodafone invoice');
        $I->assertSame('due', $this->status($early));
        $this->evidence($early, 'Payment confirmation', -1);
        $I->assertSame('paid', $this->status($early));
        $this->assertBalance('650.00', '0.00');
    }

    public function unpaidBillsStayOutOfTheBalanceUntilTheirPaymentDay(FunctionalTester $I): void
    {
        $recent = $this->movement('expense', 'email_import', -3);
        $this->evidence($recent, 'Vodafone invoice');
        $old = $this->movement('expense', 'email_import', -30);
        $this->evidence($old, 'Electricity invoice');
        $this->assertBalance('1000.00', '50.00');

        $receipt = $this->evidence($old, 'Payment confirmation', -1, '50.00', 'linked');
        $this->assertBalance('950.00', '50.00');
        $I->assertTrue((new EmailImportService())->unlinkTransaction(ImportedTransactions::findOne($receipt), $this->user));
        $this->assertBalance('1000.00', '50.00');

        // Paid before the balance was read on the account: already in the amount.
        $this->choose($old, 'paid', -25);
        $this->assertBalance('1000.00', '50.00');
        $this->choose($old, 'paid', -25);
        $this->choose($old, 'due');
        $I->assertNull(TransactionPayments::findOne($old), 'Back to the automatic status.');
        $this->choose($recent, 'paid', 0);
        $this->assertBalance('950.00', '0.00');
    }

    public function anExpenseEnteredByHandCanBeMarkedAsStillToPay(FunctionalTester $I): void
    {
        $id = $this->movement('expense', 'manual', -3);
        $this->assertBalance('950.00', '0.00');
        $this->choose($id, 'due');
        $I->assertSame('due', $this->status($id));
        $this->assertBalance('1000.00', '50.00');
        $this->choose($id, 'paid', 0);
        $I->assertNull(TransactionPayments::findOne($id));
        $this->assertBalance('950.00', '0.00');
    }

    public function mergingABillWithTheAccountMovementCountsItOnce(FunctionalTester $I): void
    {
        $bill = $this->movement('expense', 'email_import', -5);
        $this->evidence($bill, 'Vodafone invoice');
        $bank = $this->movement('expense', 'import', -2);
        $this->assertBalance('950.00', '50.00');
        foreach ([[$bill, $bank], [$bank, $bill]] as [$primary, $duplicate]) {
            $form = new TransactionMergeForm(['primary_id' => $primary, 'duplicate_ids' => [$duplicate], 'request_token' => bin2hex(random_bytes(32)), 'confirmed' => 1]);
            $service = new TransactionMergeService();
            $form->fingerprint = $service->preview($this->household, $this->user, $form)['fingerprint'];
            $audit = $service->merge($this->household, $this->user, $form);
            $I->assertSame('paid', $this->status($primary));
            $this->assertBalance('950.00', '0.00');
            // A choice made while merged must not prevent undoing the merge.
            $this->choose($primary, 'due');
            $this->assertBalance('1000.00', '50.00');
            $this->choose($primary, 'paid', 0);
            $service->undo($this->household, $this->user, (int)$audit->id);
            $this->assertBalance('950.00', '50.00');
        }
    }

    public function deletingAnEmailDoesNotChangeStatusOrBalance(FunctionalTester $I): void
    {
        $due = $this->movement('expense', 'email_import', -3);
        $dueDraft = $this->evidence($due, 'Vodafone invoice');
        $paid = $this->movement('expense', 'email_import', -30);
        $this->evidence($paid, 'Electricity invoice');
        $receipt = $this->evidence($paid, 'Payment confirmation', -1);
        $this->assertBalance('950.00', '50.00');
        foreach ([$dueDraft, $receipt] as $draft) {
            $I->sendAjaxPostRequest('/email-imports/delete-email?id=' . ImportedTransactions::findOne($draft)->imported_email_id, []);
            $I->assertNull(ImportedTransactions::findOne($draft));
        }
        $I->assertSame('due', $this->status($due));
        $I->assertSame('paid', $this->status($paid));
        $this->assertBalance('950.00', '50.00');
    }

    public function listAndDashboardShowTheStatusInItsOwnColumn(FunctionalTester $I): void
    {
        $this->movement('income', 'manual', -1);
        $this->movement('expense', 'manual', -1);
        $bill = $this->movement('expense', 'email_import', -1);
        $this->evidence($bill, 'Vodafone invoice');
        foreach (['/transactions/index' => 3, '/site/dashboard' => 3] as $route => $rows) {
            $I->amOnRoute($route, $route === '/site/dashboard' ? ['year' => substr($this->day(-1), 0, 4)] : []);
            $I->see('Stato', 'thead th');
            foreach (['collected', 'paid', 'due'] as $status) {
                $I->seeElement('td:not(.text-end) [data-payment-status="' . $status . '"]');
            }
            $I->dontSeeElement('td.text-end [data-payment-status]');
            $I->seeNumberOfElements('td [data-payment-status]', $rows);
            $I->seeNumberOfElements('.dashboard-mobile-item [data-payment-status]', $rows);
        }
        $I->dontSeeElement('.payment-form');
        $I->see('Da pagare: 50,00', '#account-balance-due');
    }

    public function statusFilterMatchesTheBadges(FunctionalTester $I): void
    {
        $bill = $this->movement('expense', 'email_import', -1);
        $this->evidence($bill, 'Vodafone invoice');
        $settled = $this->movement('expense', 'email_import', -2);
        $this->evidence($settled, 'Vodafone invoice');
        $this->evidence($settled, 'Payment confirmation', -1);
        $byHand = $this->movement('expense', 'manual', -2);
        $this->choose($byHand, 'due');
        $expected = [
            'collected' => [$this->movement('income', 'manual', -1), $this->movement('income', 'manual', 5)],
            'due' => [$bill, $byHand, $this->movement('expense', 'installment', 10)],
            'paid' => [$settled, $this->movement('expense', 'installment', -3), $this->movement('expense', 'email_import', -3)],
        ];
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Foreign filter', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $this->movement('expense', 'manual', 10, $foreign);
        $find = fn($status): array => array_map('intval', (new TransactionsSearch())
            ->search(['TransactionsSearch' => ['payment_status' => $status]], $this->household)->query->select('id')->column());
        $all = [];
        foreach ($expected as $status => $ids) {
            $found = $find($status);
            sort($found);
            sort($ids);
            $I->assertSame($ids, $found, $status);
            foreach ($ids as $id) $I->assertSame($status, $this->status($id));
            $all = [...$all, ...$found];
        }
        $I->assertCount((int)Transactions::find()->where(['household_id' => $this->household])->count(), $all, 'Every movement is in exactly one status.');
        $I->assertCount(8, $find(''));
        foreach (['x', ['due']] as $invalid) {
            $I->assertSame([], $find($invalid));
        }
    }

    public function statusFilterIsKeptInTheList(FunctionalTester $I): void
    {
        $this->movement('expense', 'manual', -1);
        $bill = $this->movement('expense', 'email_import', -1);
        $this->evidence($bill, 'Vodafone invoice');
        $I->amOnRoute('/transactions/index', ['TransactionsSearch' => ['payment_status' => 'due']]);
        $I->seeOptionIsSelected('#tx-filter-status', 'Da pagare');
        $I->seeNumberOfElements('td [data-payment-status]', 1);
        $I->seeElement('td [data-payment-status="due"]');
        $I->submitForm('td .payment-form', ['PaymentStatusForm[paid_on]' => $this->day(-1)]);
        $I->seeInCurrentUrl('payment_status');
        $I->dontSeeElement('td [data-payment-status]');
        $I->amOnRoute('/transactions/index', ['TransactionsSearch' => ['payment_status' => ['due']]]);
        $I->seeResponseCodeIs(200);
    }

    public function reportsShowTodaysAccountBalance(FunctionalTester $I): void
    {
        $bill = $this->movement('expense', 'email_import', -1);
        $this->evidence($bill, 'Vodafone invoice');
        $this->movement('expense', 'manual', -1);
        foreach ([['/reports/annual', ['year' => 2020]], ['/reports/range', ['fromYear' => 2020, 'toYear' => 2021]]] as [$route, $params]) {
            $I->amOnRoute($route, $params);
            $I->seeResponseCodeIs(200);
            $I->see('Saldo conto', '#account-balance-card');
            $I->see('950,00', '#account-balance-card');
            $I->see('Da pagare: 50,00', '#account-balance-due');
            $I->seeNumberOfElements('.hl-summary-card', 4);
        }
    }

    public function changeFromTheListKeepsFiltersAndRequiresCsrf(FunctionalTester $I): void
    {
        $bill = $this->movement('expense', 'email_import', -1);
        $this->evidence($bill, 'Vodafone invoice');
        $config = Yii::$app->getComponents()['request'];
        $config['enableCsrfValidation'] = true;
        Yii::$app->set('request', $config);
        $I->sendAjaxPostRequest('/transactions/payment', $this->post($bill, 'paid', 0));
        $I->seeResponseCodeIs(400);
        $I->assertSame('due', $this->status($bill));
        $I->amOnRoute('/transactions/index', ['type' => 'expense', 'page' => 1]);
        $I->submitForm('td .payment-form', ['PaymentStatusForm[paid_on]' => $this->day(-1)]);
        $I->seeInCurrentUrl('/transactions/index');
        $I->seeInCurrentUrl('type=expense');
        $I->see('Pagato', '[data-payment-status="paid"]');
        $I->assertSame($this->day(-1), TransactionPayments::findOne($bill)->paid_on);
    }

    public function rejectInvalidForeignAndAnonymousRequests(FunctionalTester $I): void
    {
        $expense = $this->movement('expense', 'manual', -1);
        $income = $this->movement('income', 'manual', -1);
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Foreign payment', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $foreignId = $this->movement('expense', 'manual', -1, $foreign);
        $I->amOnRoute('/transactions/payment');
        $I->seeResponseCodeIs(405);
        $cases = [
            [$this->post($foreignId, 'due'), 404], [$this->post($income, 'due'), 400], [$this->post($expense, 'collected'), 400],
            [$this->post($expense, 'paid', 1), 400], [$this->post($expense, 'paid'), 400], [[], 400],
            [['PaymentStatusForm' => 'x'], 400], [['PaymentStatusForm' => ['id' => [$expense], 'status' => 'due']], 400],
        ];
        foreach ($cases as [$data, $code]) {
            $I->sendAjaxPostRequest('/transactions/payment', $data);
            $I->seeResponseCodeIs($code);
        }
        $I->grabComponent('user')->logout(false);
        $I->sendAjaxPostRequest('/transactions/payment', $this->post($expense, 'due'));
        $I->seeResponseCodeIs(302);
        $I->assertSame(0, (int)TransactionPayments::find()->where(['transaction_id' => [$expense, $income, $foreignId]])->count());
    }

    private function day(int $offset): string
    {
        return BalanceReferences::now()->modify(sprintf('%+d days', $offset))->format('Y-m-d');
    }

    private function movement(string $type, string $source, int $offset, ?int $household = null): int
    {
        return (int)$this->I->haveRecord(Transactions::class, ['household_id' => $household ?? $this->household, 'category_id' => $this->category, 'type' => $type, 'amount' => '50.00', 'transaction_date' => $this->day($offset), 'description' => 'Payment fixture', 'source' => $source, 'created_by' => $this->user]);
    }

    private function evidence(int $movement, string $subject, int $offset = -3, string $amount = '50.00', string $status = 'confirmed'): int
    {
        $email = $this->I->haveRecord(ImportedEmails::class, ['household_id' => $this->household, 'message_id' => 'payment-' . $this->household . '-' . ++$this->sequence, 'from_email' => 'bills@example.test', 'subject' => $subject, 'received_at' => time(), 'status' => ImportedEmails::STATUS_PARSED]);
        return (int)$this->I->haveRecord(ImportedTransactions::class, ['household_id' => $this->household, 'imported_email_id' => $email, 'transaction_type' => 'expense', 'transaction_date' => $this->day($offset), 'amount' => $amount, 'currency' => 'EUR', 'status' => $status, 'transaction_id' => $movement, 'confirmed_by' => $this->user, 'confirmed_at' => time()]);
    }

    private function post(int $id, string $status, ?int $offset = null): array
    {
        return ['PaymentStatusForm' => ['id' => $id, 'status' => $status, 'paid_on' => $offset === null ? '' : $this->day($offset)]];
    }

    private function choose(int $id, string $status, ?int $offset = null): void
    {
        $form = new PaymentStatusForm($this->post($id, $status, $offset)['PaymentStatusForm']);
        (new MovementPaymentService())->change($this->household, $this->user, $form);
    }

    private function status(int $id): string
    {
        return PaymentEvidence::movement(Transactions::findOne($id));
    }

    private function assertBalance(string $amount, string $due): void
    {
        $summary = (new AccountBalanceService())->summary($this->household);
        $this->I->assertSame([$amount, $due], [$summary['amount'], $summary['due']]);
    }
}
