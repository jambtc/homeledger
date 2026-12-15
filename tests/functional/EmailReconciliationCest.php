<?php

declare(strict_types=1);

use app\components\EmailImportService;
use app\models\BudgetCategories;
use app\models\Households;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Roles;
use app\models\Transactions;
use app\models\Users;

final class EmailReconciliationCest
{
    private int $householdId;
    private int $userId;
    private int $categoryId;
    private int $movementId;
    private int $draftId;
    private int $emailId;
    private string $assetPath;

    public function _before(FunctionalTester $I): void
    {
        $this->assetPath = sys_get_temp_dir() . '/homeledger-reconciliation-' . bin2hex(random_bytes(6));
        \yii\helpers\FileHelper::createDirectory($this->assetPath);
        $I->grabComponent('assetManager')->basePath = $this->assetPath;
        $suffix = bin2hex(random_bytes(6));
        $this->householdId = (int)$I->haveRecord(Households::class, ['name' => 'Reconciliation ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $roleId = $I->haveRecord(Roles::class, ['description' => 'Reconciliation user ' . $suffix, 'level' => 10]);
        $this->userId = (int)$I->haveRecord(Users::class, [
            'username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only',
            'first_name' => 'Test', 'last_name' => 'Reconciliation', 'role_id' => $roleId, 'household_id' => $this->householdId, 'is_active' => 1,
            'created_at' => time(),
        ]);
        $this->categoryId = (int)$I->haveRecord(BudgetCategories::class, [
            'household_id' => $this->householdId, 'name' => 'Bills', 'slug' => 'bills-' . $suffix,
            'type' => BudgetCategories::TYPE_EXPENSE, 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 1,
        ]);
        $this->movementId = $this->movement($I, 'Vodafone invoice', '2026-10-05', '46.00');
        $this->emailId = (int)$I->haveRecord(ImportedEmails::class, [
            'household_id' => $this->householdId, 'message_id' => $suffix,
            'from_email' => 'bank@example.test', 'subject' => 'Payment confirmation',
            'received_at' => strtotime('2026-10-05'), 'status' => ImportedEmails::STATUS_PARSED,
        ]);
        $this->draftId = (int)$I->haveRecord(ImportedTransactions::class, [
            'household_id' => $this->householdId, 'imported_email_id' => $this->emailId,
            'transaction_type' => Transactions::TYPE_EXPENSE, 'transaction_date' => '2026-10-05',
            'amount' => '46.00', 'currency' => 'EUR', 'merchant' => 'Vodafone',
            'description' => 'Vodafone payment', 'status' => ImportedTransactions::STATUS_DUPLICATE,
        ]);
        $I->amLoggedInAs($this->userId);
    }

    public function _after(): void
    {
        \yii\helpers\FileHelper::removeDirectory($this->assetPath);
    }

    public function associateAndUndoWithoutChangingTotals(FunctionalTester $I): void
    {
        $invoiceEmail = $I->haveRecord(ImportedEmails::class, [
            'household_id' => $this->householdId, 'message_id' => 'invoice-' . $this->emailId,
            'from_email' => 'invoices@example.test', 'subject' => 'Vodafone September invoice',
            'received_at' => strtotime('2026-09-20'), 'status' => ImportedEmails::STATUS_PARSED,
        ]);
        $I->haveRecord(ImportedTransactions::class, [
            'household_id' => $this->householdId, 'imported_email_id' => $invoiceEmail,
            'transaction_type' => 'expense', 'transaction_date' => '2026-10-05', 'amount' => '46.00',
            'currency' => 'EUR', 'status' => ImportedTransactions::STATUS_CONFIRMED, 'transaction_id' => $this->movementId,
        ]);
        // Only a movement created from an email can still be due (SIP-051).
        Transactions::updateAll(['source' => Transactions::SOURCE_EMAIL_IMPORT], ['id' => $this->movementId]);
        $this->enableCsrf();
        $staleDraft = ImportedTransactions::findOne($this->draftId);
        $I->amOnRoute('/transactions/index');
        $I->see('Da pagare', '[data-payment-status="due"]');
        $I->dontSeeElement('[data-payment-status="paid"]');
        $I->amOnRoute('/email-imports/index');
        $I->see('Pagato', '[data-payment-status="paid"]');
        $I->seeElement('a[href*="associate"]');
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->see('Vodafone invoice');
        $I->submitForm('.reconciliation-link-form', []);
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'status' => ImportedTransactions::STATUS_LINKED, 'transaction_id' => $this->movementId, 'confirmed_by' => $this->userId]);
        $I->amOnRoute('/transactions/index');
        $I->see('Pagato', '[data-payment-status="paid"]');
        $I->dontSeeElement('[data-payment-status="due"]');
        $I->amOnRoute('/transactions/update', ['id' => $this->movementId]);
        $I->see('Vodafone September invoice');
        $I->see('Payment confirmation');
        $this->assertOnlyOriginalMovement($I);

        // A replay and a stale create request must not create a second transaction.
        $I->assertFalse((new EmailImportService())->linkTransaction($staleDraft, Transactions::findOne($this->movementId), $this->userId));
        $I->assertFalse((new EmailImportService())->confirmTransaction($staleDraft, ['category_id' => $this->categoryId], $this->userId));
        $I->submitForm('.reconciliation-unlink-form', []);
        $I->amOnRoute('/transactions/index');
        $I->see('Da pagare', '[data-payment-status="due"]');
        $I->dontSeeElement('[data-payment-status="paid"]');
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'status' => ImportedTransactions::STATUS_TO_REVIEW, 'transaction_id' => null]);
        $this->assertOnlyOriginalMovement($I);
        $I->assertFalse((new EmailImportService())->unlinkTransaction(ImportedTransactions::findOne(['transaction_id' => $this->movementId]), $this->userId));
    }

    public function candidatesAreFilteredRankedPaginatedAndEscaped(FunctionalTester $I): void
    {
        $this->movement($I, 'Another merchant', '2026-10-05', '46.00');
        $this->movement($I, 'Wrong amount', '2026-10-05', '47.00');
        $older = $this->movement($I, 'Vodafone older invoice', '2026-01-01', '46.00');
        for ($index = 0; $index < 21; $index++) {
            $this->movement($I, 'Other bill ' . $index, '2026-10-06', '46.00');
        }
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->see('Vodafone invoice');
        $I->dontSee('Vodafone older invoice');
        $I->dontSee('Wrong amount');
        $I->seeElement('.pagination');
        $I->assertSame((string)$this->movementId, $I->grabAttributeFrom('.reconciliation-candidate', 'data-transaction-id'));
        $I->submitForm('#reconciliation-filters', [
            'EmailReconciliationSearch[q]' => 'older',
            'EmailReconciliationSearch[from]' => '2026-01-01',
            'EmailReconciliationSearch[to]' => '2026-10-05',
        ]);
        $I->seeElement('[data-transaction-id="' . $older . '"]');
        $I->dontSee('Vodafone invoice');
        $malicious = $this->movement($I, '<script>alert(1)</script>', '2026-10-05', '46.00');
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId, 'EmailReconciliationSearch' => ['q' => '<script>']]);
        $I->seeElement('[data-transaction-id="' . $malicious . '"]');
        $I->dontSeeElement('.reconciliation-candidate script');
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId, 'EmailReconciliationSearch' => ['from' => 'invalid']]);
        $I->dontSeeElement('.reconciliation-candidate');
    }

    public function rejectCrossTenantAndIncompatibleMovements(FunctionalTester $I): void
    {
        $foreignHousehold = $I->haveRecord(Households::class, ['name' => 'Foreign', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $foreignId = $this->movement($I, 'Foreign secret', '2026-10-05', '46.00', (int)$foreignHousehold);
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->dontSee('Foreign secret');
        $I->sendAjaxPostRequest('/email-imports/link', ['id' => $this->draftId, 'transaction_id' => $foreignId]);
        $I->seeResponseCodeIs(404);
        $foreignDraft = $I->haveRecord(ImportedTransactions::class, [
            'household_id' => $foreignHousehold, 'imported_email_id' => $this->emailId, 'transaction_type' => 'expense',
            'amount' => '46.00', 'status' => ImportedTransactions::STATUS_DUPLICATE,
        ]);
        $I->amOnRoute('/email-imports/associate', ['id' => $foreignDraft]);
        $I->seeResponseCodeIs(404);
        $I->sendAjaxPostRequest('/email-imports/unlink', ['id' => $foreignDraft]);
        $I->seeResponseCodeIs(404);
        $movement = Transactions::findOne($this->movementId);
        $movement->amount = '47.00';
        $I->assertTrue($movement->save(false));
        $I->assertFalse((new EmailImportService())->linkTransaction(ImportedTransactions::findOne($this->draftId), $movement, $this->userId));
        $movement->amount = '46.00';
        $movement->save(false);
        $draft = ImportedTransactions::findOne($this->draftId);
        $draft->currency = 'USD';
        $draft->save(false);
        $I->assertFalse((new EmailImportService())->linkTransaction($draft, Transactions::findOne($this->movementId), $this->userId));
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->dontSeeElement('.reconciliation-candidate');
        $this->assertOnlyOriginalMovement($I);
    }

    public function linkMovementOfTheOtherTypeWhenTheAmountMatches(FunctionalTester $I): void
    {
        // Detection read the email as income, the user recorded the payment as an expense.
        ImportedTransactions::updateAll(['transaction_type' => Transactions::TYPE_INCOME], ['id' => $this->draftId]);
        $other = $this->movement($I, 'Other amount', '2026-10-05', '45.99');
        $this->enableCsrf();
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->seeElement('.reconciliation-candidate[data-transaction-id="' . $this->movementId . '"]');
        $I->see('Uscita', '.reconciliation-candidate');
        $I->dontSeeElement('.reconciliation-candidate[data-transaction-id="' . $other . '"]');
        $I->submitForm('.reconciliation-link-form', []);
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'status' => ImportedTransactions::STATUS_LINKED, 'transaction_id' => $this->movementId, 'transaction_type' => Transactions::TYPE_EXPENSE]);
        $I->seeRecord(Transactions::class, ['id' => $this->movementId, 'type' => Transactions::TYPE_EXPENSE, 'amount' => '46.00']);
        $I->assertSame(2, (int)Transactions::find()->where(['household_id' => $this->householdId])->count());
    }

    public function requirePostValidIdsAndCsrf(FunctionalTester $I): void
    {
        foreach (['link', 'unlink'] as $action) {
            $I->amOnRoute('/email-imports/' . $action, ['id' => $this->draftId, 'transaction_id' => $this->movementId]);
            $I->seeResponseCodeIs(405);
        }
        foreach ([[], ['id' => -1], ['id' => ['bad']], ['id' => $this->draftId, 'transaction_id' => '1abc']] as $params) {
            $I->sendAjaxPostRequest('/email-imports/link', $params);
            $I->seeResponseCodeIs(400);
        }
        $this->enableCsrf();
        $I->sendAjaxPostRequest('/email-imports/link', ['id' => $this->draftId, 'transaction_id' => $this->movementId]);
        $I->seeResponseCodeIs(400);
        $I->sendAjaxPostRequest('/email-imports/unlink', ['id' => $this->draftId]);
        $I->seeResponseCodeIs(400);
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'transaction_id' => null]);
    }

    public function guestCannotAccessReconciliation(FunctionalTester $I): void
    {
        $I->grabComponent('user')->logout(false);
        $I->amOnRoute('/email-imports/associate', ['id' => $this->draftId]);
        $I->dontSeeElement('#email-reconciliation-page');
        $I->sendAjaxPostRequest('/email-imports/link', ['id' => $this->draftId, 'transaction_id' => $this->movementId]);
        $I->seeResponseCodeIs(302);
        $I->sendAjaxPostRequest('/email-imports/unlink', ['id' => $this->draftId]);
        $I->seeResponseCodeIs(302);
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'transaction_id' => null]);
    }

    public function manualMovementTriggersPossibleDuplicate(FunctionalTester $I): void
    {
        $draft = ImportedTransactions::findOne($this->draftId);
        $draft->status = ImportedTransactions::STATUS_TO_REVIEW;
        $draft->save(false);
        $I->assertTrue((new EmailImportService())->detectDuplicate($draft));
        $I->seeRecord(ImportedTransactions::class, ['id' => $this->draftId, 'status' => ImportedTransactions::STATUS_DUPLICATE]);
        $this->assertOnlyOriginalMovement($I);
    }

    public function transferReceiptWithoutInvoiceIsPaid(FunctionalTester $I): void
    {
        ImportedEmails::updateAll(['subject' => 'Ricevuta di bonifico'], ['id' => $this->emailId]);
        $draft = ImportedTransactions::findOne($this->draftId);
        $I->assertTrue((new EmailImportService())->confirmTransaction($draft, ['category_id' => $this->categoryId], $this->userId));
        $I->amOnRoute('/transactions/index');
        $I->see('Pagato', '[data-payment-status="paid"]');
        $I->dontSeeElement('[data-payment-status="due"]');
    }

    public function distinctExpenseCanStillBeConfirmedAndRejectedDraftCannotBeLinked(FunctionalTester $I): void
    {
        $draft = ImportedTransactions::findOne($this->draftId);
        $service = new EmailImportService();
        $I->assertFalse($service->confirmTransaction($draft, ['category_id' => ['bad']], $this->userId));
        $I->assertFalse($service->linkTransaction($draft, Transactions::findOne($this->movementId), 0));
        $I->assertTrue($service->confirmTransaction($draft, ['category_id' => $this->categoryId], $this->userId));
        $I->assertSame(2, (int)Transactions::find()->where(['household_id' => $this->householdId])->count());
        $I->assertSame('92.00', (string)Transactions::find()->where(['household_id' => $this->householdId])->sum('amount'));
        $I->assertFalse($service->rejectTransaction($draft));
        $I->assertFalse($service->detectDuplicate($draft));
        $I->assertFalse($service->linkTransaction($draft, Transactions::findOne($this->movementId), $this->userId));
        $draft->status = ImportedTransactions::STATUS_REJECTED;
        $draft->transaction_id = null;
        $draft->save(false);
        $I->assertFalse($service->linkTransaction($draft, Transactions::findOne($this->movementId), $this->userId));
        $I->assertFalse($service->confirmTransaction($draft, ['category_id' => $this->categoryId], $this->userId));
    }

    private function movement(FunctionalTester $I, string $description, string $date, string $amount, ?int $household = null): int
    {
        return (int)$I->haveRecord(Transactions::class, [
            'household_id' => $household ?? $this->householdId, 'type' => Transactions::TYPE_EXPENSE,
            'transaction_date' => $date, 'amount' => $amount, 'category_id' => $this->categoryId,
            'description' => $description, 'source' => Transactions::SOURCE_MANUAL, 'created_by' => $this->userId,
        ]);
    }

    public function incomingImportKeepsDirectionAndOnlyReusesIncomeHistory(FunctionalTester $I): void
    {
        $previous = getenv('HL_LLM_ENABLED');
        putenv('HL_LLM_ENABLED=0');
        try {
            $service = new EmailImportService();
            $incomeCategory = $I->haveRecord(BudgetCategories::class, [
                'household_id' => $this->householdId, 'name' => 'Income', 'slug' => 'income-test',
                'type' => BudgetCategories::TYPE_INCOME, 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 2,
            ]);
            $historicalDraft = ImportedTransactions::findOne($this->draftId);
            $historicalDraft->merchant = 'Bank';
            $historicalDraft->status = ImportedTransactions::STATUS_CONFIRMED;
            $historicalDraft->category_id = $this->categoryId;
            $historicalDraft->transaction_id = $this->movementId;
            $I->assertTrue($historicalDraft->save(false));
            foreach ([125, 126] as $amount) {
                $emailId = $I->haveRecord(ImportedEmails::class, [
                    'household_id' => $this->householdId, 'message_id' => 'income-' . $this->householdId . '-' . $amount,
                    'from_email' => 'alerts@bank.example', 'from_name' => 'Bank', 'subject' => 'Accredito bonifico',
                    'body_text' => 'Importo ' . $amount . ',00 EUR in data 08/10/2026.',
                    'received_at' => strtotime('2026-10-08'), 'status' => ImportedEmails::STATUS_NEW,
                ]);
                $I->assertSame(1, $service->processPending($this->householdId));
                $draft = ImportedTransactions::findOne(['imported_email_id' => $emailId]);
                $I->assertSame(Transactions::TYPE_INCOME, $draft->transaction_type);
                $I->assertSame(ImportedTransactions::STATUS_TO_REVIEW, $draft->status);
                $I->assertSame('Bank', $draft->merchant);
                if ($amount === 125) {
                    $I->assertNull($draft->category_id);
                    $draft->status = ImportedTransactions::STATUS_CONFIRMED;
                    $draft->category_id = $incomeCategory;
                    $I->assertTrue($draft->save(false));
                } else {
                    $I->assertSame((int)$incomeCategory, (int)$draft->category_id);
                }
            }
            $this->assertOnlyOriginalMovement($I);
            $I->amOnRoute('/email-imports/index');
            $I->see('Incassato', '[data-payment-status="collected"]');
            $I->assertTrue($service->confirmTransaction($draft, [], $this->userId));
            $I->amOnRoute('/transactions/index', ['type' => 'income']);
            $I->see('Incassato', '[data-payment-status="collected"]');
            $I->seeRecord(Transactions::class, [
                'id' => $draft->transaction_id, 'household_id' => $this->householdId,
                'type' => Transactions::TYPE_INCOME, 'amount' => '126.00', 'category_id' => $incomeCategory,
            ]);
        } finally {
            $previous === false ? putenv('HL_LLM_ENABLED') : putenv('HL_LLM_ENABLED=' . $previous);
        }
    }

    private function assertOnlyOriginalMovement(FunctionalTester $I): void
    {
        $query = Transactions::find()->where(['household_id' => $this->householdId]);
        $I->assertSame(1, (int)$query->count());
        $I->assertSame('46.00', (string)$query->sum('amount'));
        $I->seeRecord(Transactions::class, ['id' => $this->movementId, 'transaction_date' => '2026-10-05', 'category_id' => $this->categoryId]);
    }

    private function enableCsrf(): void
    {
        $config = Yii::$app->getComponents()['request'];
        $config['enableCsrfValidation'] = true;
        Yii::$app->set('request', $config);
    }
}
