<?php

declare(strict_types=1);

use app\components\FinanceReportService;
use app\components\TransactionMergeService;
use app\models\BudgetCategories;
use app\models\forms\TransactionMergeForm;
use app\models\Households;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Roles;
use app\models\TransactionMerges;
use app\models\Transactions;
use app\models\Users;

final class TransactionMergeCest
{
    private int $household;
    private int $user;
    private int $category;
    private int $subcategory;
    private array $ids;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->household = (int)$I->haveRecord(Households::class, ['name' => 'Merge test ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Merge role ' . $suffix, 'level' => 10]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only', 'first_name' => 'Merge', 'last_name' => 'Test', 'role_id' => $role, 'household_id' => $this->household, 'is_active' => 1, 'created_at' => time()]);
        $this->category = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $this->household, 'name' => 'Bills', 'slug' => $suffix, 'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 1]);
        $this->subcategory = (int)$I->haveRecord(BudgetCategories::class, ['household_id' => $this->household, 'parent_id' => $this->category, 'name' => 'Phone', 'slug' => $suffix . '-sub', 'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 1]);
        $this->ids = [];
        foreach (['Invoice', 'PayPal payment', 'Bank payment'] as $label) {
            $this->ids[] = $this->movement($I, $label);
        }
        foreach ($this->ids as $id) $this->evidence($I, $id, 'Evidence ' . $id);
        $I->amLoggedInAs($this->user);
    }

    public function mergeFromListPreviewAndUndoPreserveEvidenceAndTotals(FunctionalTester $I): void
    {
        $this->csrf();
        $I->amOnRoute('/transactions/index');
        $I->seeElement('.merge-movement');
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        foreach (array_slice($this->ids, 1) as $id) $I->checkOption('#merge-duplicate-' . $id);
        $I->click('#merge-selection button[type=submit]');
        $I->see('138');
        $form = $this->form();
        $form->request_token = $I->grabValueFrom('[name="TransactionMergeForm[request_token]"]');
        $form->fingerprint = $I->grabValueFrom('[name="TransactionMergeForm[fingerprint]"]');
        $form->field_sources = ['description' => $this->ids[1]];
        $I->submitForm('#merge-confirmation', [
            'TransactionMergeForm[field_sources][description]' => (string)$this->ids[1],
            'TransactionMergeForm[confirmed]' => '1',
        ]);
        $I->seeElement('.merge-undo-form');
        $I->see('PayPal payment', 'dd');
        $I->assertCount(3, Transactions::findOne($this->ids[0])->emailEvidence);
        $this->assertTotal($I, 46.0);
        $I->assertSame('3', (string)Transactions::find()->withMerged()->where(['household_id' => $this->household])->count());
        $I->assertNull(Transactions::findOne($this->ids[1]));
        $audit = (new TransactionMergeService())->merge($this->household, $this->user, $form);
        $I->assertSame('1', (string)TransactionMerges::find()->where(['household_id' => $this->household])->count());
        $this->assertTotal($I, 46.0);
        $extra = $this->evidence($I, $this->ids[0], 'Later bank evidence');
        $I->submitForm('.merge-undo-form', []);
        $this->assertTotal($I, 138.0);
        foreach ($this->ids as $id) $I->assertNotNull(Transactions::findOne($id));
        $I->assertSame((string)$this->ids[0], (string)ImportedTransactions::findOne($extra)->transaction_id);
        $I->assertCount(2, Transactions::findOne($this->ids[0])->emailEvidence);
        $I->assertCount(1, Transactions::findOne($this->ids[1])->emailEvidence);
        (new TransactionMergeService())->undo($this->household, $this->user, (int)$audit->id);
        $this->assertTotal($I, 138.0);
    }

    public function countsGridDashboardAndReportsExcludeMergedRows(FunctionalTester $I): void
    {
        $form = $this->readyForm();
        (new TransactionMergeService())->merge($this->household, $this->user, $form);
        $this->assertTotal($I, 46.0);
        $query = Transactions::find()->alias('ledger')->where(['ledger.household_id' => $this->household]);
        $I->assertSame('1', (string)$query->count());
        $I->assertSame('3', (string)$query->withMerged()->count());
        $I->amOnRoute('/transactions/update', ['id' => $this->ids[1]]);
        $I->seeInCurrentUrl('/transactions/merge');
        $I->amOnRoute('/transactions/index');
        $I->seeElement('.merge-movement');
        $I->dontSeeElement('a[href*="transactions/delete"]');
        $I->amOnRoute('/transactions/grid-cell-data', ['subcategory_id' => $this->subcategory, 'month' => 10, 'year' => 2026, 'type' => 'expense']);
        $data = json_decode($I->grabPageSource(), true);
        $I->assertSame(1, $data['count']);
        $I->assertSame(46.0, (float)$data['total']);
        $I->assertTrue($data['items'][0]['has_merge']);
        $I->amOnRoute('/site/dashboard', ['year' => 2026]);
        $I->seeResponseCodeIs(200);
        $I->dontSee('PayPal payment');
        $I->amOnRoute('/reports/annual', ['year' => 2026]);
        $I->seeResponseCodeIs(200);
        $I->amOnRoute('/reports/range', ['fromYear' => 2026, 'toYear' => 2026]);
        $I->seeResponseCodeIs(200);
    }

    public function rejectCrossTenantWrongAmountTypeStalePreviewAndChains(FunctionalTester $I): void
    {
        $service = new TransactionMergeService();
        $form = $this->readyForm();
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Foreign merge', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $foreignId = $this->movement($I, 'Foreign secret', $foreign);
        $wrong = $this->form([$foreignId]);
        $I->expectThrowable(\yii\web\NotFoundHttpException::class, fn() => $service->preview($this->household, $this->user, $wrong));
        $I->expectThrowable(\yii\web\ForbiddenHttpException::class, fn() => $service->preview($foreign, $this->user, $form));
        foreach (['amount' => '47.00', 'type' => 'income'] as $field => $value) {
            $old = Transactions::findOne($this->ids[1]);
            $previous = $old->$field;
            $old->$field = $value;
            $old->save(false);
            $I->expectThrowable(\yii\web\ConflictHttpException::class, fn() => $service->preview($this->household, $this->user, $form));
            $old->$field = $previous;
            $old->save(false);
        }
        $I->expectThrowable(\yii\web\ConflictHttpException::class, fn() => $service->merge($this->household, $this->user, $form));
        $form = $this->readyForm();
        $service->merge($this->household, $this->user, $form);
        $another = $this->movement($I, 'Another equal payment');
        $I->expectThrowable(\yii\web\ConflictHttpException::class, fn() => $service->preview($this->household, $this->user, $this->form([$another])));
        $I->amOnRoute('/transactions/merge', ['id' => $foreignId]);
        $I->seeResponseCodeIs(404);
        $I->dontSee('Foreign secret');
    }

    public function freezeMergedRecordsAndDetectUndoConflicts(FunctionalTester $I): void
    {
        $service = new TransactionMergeService();
        $staleMovement = Transactions::findOne($this->ids[1]);
        $audit = $service->merge($this->household, $this->user, $this->readyForm());
        foreach ($this->ids as $id) {
            $row = Transactions::find()->withMerged()->where(['id' => $id])->one();
            $row->notes = 'Cannot silently modify';
            $I->assertFalse($row->save(false));
            $I->assertFalse($row->delete());
        }
        $draftId = $this->evidence($I, $this->ids[0], 'Pending bank receipt');
        ImportedTransactions::updateAll(['transaction_id' => null, 'status' => 'duplicate'], ['id' => $draftId]);
        $I->assertFalse((new \app\components\EmailImportService())->linkTransaction(ImportedTransactions::findOne($draftId), $staleMovement, $this->user));
        Transactions::updateAll(['notes' => 'External later change'], ['id' => $this->ids[0]]);
        $I->expectThrowable(\yii\web\ConflictHttpException::class, fn() => $service->undo($this->household, $this->user, (int)$audit->id));
        $I->assertSame('External later change', Transactions::findOne($this->ids[0])->notes);
        $I->assertNull(TransactionMerges::findOne($audit->id)->undone_at);
        $this->assertTotal($I, 46.0);
    }

    public function enforceHttpCsrfEscapingAndTenantOnAllEndpoints(FunctionalTester $I): void
    {
        foreach (['merge-preview', 'merge-commit', 'merge-undo'] as $action) {
            $I->amOnRoute('/transactions/' . $action, ['id' => $this->ids[0]]);
            $I->seeResponseCodeIs(405);
        }
        foreach ([['duplicate_ids' => 'bad'], ['duplicate_ids' => [['bad']]], ['duplicate_ids' => ['1abc']]] as $payload) {
            $I->sendAjaxPostRequest('/transactions/merge-preview?id=' . $this->ids[0], ['TransactionMergeForm' => $payload]);
            $I->seeResponseCodeIs(400);
        }
        $this->csrf();
        $I->sendAjaxPostRequest('/transactions/merge-commit?id=' . $this->ids[0], ['TransactionMergeForm' => ['duplicate_ids' => [$this->ids[1]]]]);
        $I->seeResponseCodeIs(400);
        Transactions::updateAll(['description' => '<script>alert(1)</script>'], ['id' => $this->ids[1]]);
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        $I->dontSeeElement('.merge-candidate script');
        $I->grabComponent('user')->logout(false);
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        $I->seeInCurrentUrl('/site/login');
    }

    public function installmentLinkSurvivesMergeWithoutRegeneration(FunctionalTester $I): void
    {
        $planId = $I->haveRecord(\app\models\InstallmentPlans::class, [
            'household_id' => $this->household, 'name' => 'Test installment', 'amount' => '46.00',
            'category_id' => $this->category, 'subcategory_id' => $this->subcategory,
            'start_date' => '2026-10-05', 'end_date' => '2026-10-05', 'day_of_month' => 5, 'status' => 'active',
        ]);
        Transactions::updateAll(['installment_plan_id' => $planId, 'source' => 'installment'], ['id' => $this->ids[1]]);
        $audit = (new TransactionMergeService())->merge($this->household, $this->user, $this->readyForm());
        $plan = \app\models\InstallmentPlans::findOne($planId);
        $I->assertSame(1, $plan->getGeneratedCount());
        $I->assertSame((string)$planId, (string)Transactions::findOne($this->ids[0])->installment_plan_id);
        $I->assertSame(0, (new \app\components\InstallmentGeneratorService())->generateForPlan($plan, $this->user, new \DateTimeImmutable('2026-10-31')));
        (new TransactionMergeService())->undo($this->household, $this->user, (int)$audit->id);
        $I->assertNull(Transactions::findOne($this->ids[0])->installment_plan_id);
        $I->assertSame((string)$planId, (string)Transactions::findOne($this->ids[1])->installment_plan_id);
    }

    public function incomingMergeKeepsExplicitDateCategoryAndNotes(FunctionalTester $I): void
    {
        BudgetCategories::updateAll(['type' => 'both'], ['id' => [$this->category, $this->subcategory]]);
        Transactions::updateAll(['type' => 'income'], ['household_id' => $this->household]);
        Transactions::updateAll(['transaction_date' => '2025-12-31', 'notes' => 'Chosen original notes', 'subcategory_id' => null], ['id' => $this->ids[1]]);
        $form = $this->readyForm();
        $form->field_sources = ['transaction_date' => $this->ids[1], 'notes' => $this->ids[1], 'category' => $this->ids[1]];
        $service = new TransactionMergeService();
        $audit = $service->merge($this->household, $this->user, $form);
        $row = Transactions::findOne($this->ids[0]);
        $I->assertSame('income', $row->type);
        $I->assertSame('2025-12-31', $row->transaction_date);
        $I->assertSame('Chosen original notes', $row->notes);
        $I->assertNull($row->subcategory_id);
        $I->assertSame(46.0, (float)(new FinanceReportService())->buildRangeData($this->household, 2025, 2026)['totalIncome']);
        $service->undo($this->household, $this->user, (int)$audit->id);
        $I->assertSame(138.0, (float)(new FinanceReportService())->buildRangeData($this->household, 2025, 2026)['totalIncome']);
    }

    public function staleConfirmationStaysInPreviewAndRequiresNewConfirmation(FunctionalTester $I): void
    {
        $this->openPreview($I);
        $oldFingerprint = $I->grabValueFrom('[name="TransactionMergeForm[fingerprint]"]');
        Transactions::updateAll(['notes' => 'Updated after preview'], ['id' => $this->ids[1]]);
        $I->submitForm('#merge-confirmation', [
            'TransactionMergeForm[field_sources][notes]' => (string)$this->ids[1],
            'TransactionMergeForm[confirmed]' => '1',
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('#merge-confirmation');
        $I->seeElement('.merge-warning');
        $I->see('Updated after preview');
        $I->seeCheckboxIsChecked('input[name="TransactionMergeForm[field_sources][notes]"][value="' . $this->ids[1] . '"]');
        $I->dontSeeCheckboxIsChecked('input[type=checkbox][name="TransactionMergeForm[confirmed]"]');
        $I->assertNotSame($oldFingerprint, $I->grabValueFrom('[name="TransactionMergeForm[fingerprint]"]'));
        $I->assertSame('0', (string)TransactionMerges::find()->where(['household_id' => $this->household])->count());
        $this->assertTotal($I, 138.0);
        $I->submitForm('#merge-confirmation', ['TransactionMergeForm[confirmed]' => '1']);
        $I->seeElement('.merge-undo-form');
        $I->assertSame('Updated after preview', Transactions::findOne($this->ids[0])->notes);
        $this->assertTotal($I, 46.0);
    }

    public function incompatibleConfirmationKeepsSelectionWithoutSaving(FunctionalTester $I): void
    {
        $this->openPreview($I);
        Transactions::updateAll(['amount' => '47.00'], ['id' => $this->ids[1]]);
        $I->submitForm('#merge-confirmation', ['TransactionMergeForm[confirmed]' => '1']);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.merge-warning');
        $I->seeElement('#merge-confirmation button[type=submit][disabled]');
        $I->seeElement('input[name="TransactionMergeForm[duplicate_ids][]"][value="' . $this->ids[1] . '"]');
        $I->assertSame('0', (string)TransactionMerges::find()->where(['household_id' => $this->household])->count());
        $this->assertTotal($I, 139.0);
        $I->click('.merge-change-selection');
        $I->seeCheckboxIsChecked('#merge-duplicate-' . $this->ids[2]);
        $I->dontSeeElement('#merge-duplicate-' . $this->ids[1]);
    }

    public function recoveryViewsDoNotExposeForeignMovements(FunctionalTester $I): void
    {
        $foreign = (int)$I->haveRecord(Households::class, ['name' => 'Foreign recovery', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $id = $this->movement($I, 'Foreign private description', $foreign);
        $form = $this->readyForm();
        $form->duplicate_ids = [$id];
        $I->expectThrowable(\yii\web\NotFoundHttpException::class, fn() => (new TransactionMergeService())->reviewSelection($this->household, $this->user, $form));
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        $I->sendAjaxPostRequest('/transactions/merge-preview?id=' . $this->ids[0], ['TransactionMergeForm' => $form->attributes]);
        $I->seeResponseCodeIs(404);
        $I->dontSee('Foreign private description');
    }

    public function undoConflictReturnsToTheGroup(FunctionalTester $I): void
    {
        (new TransactionMergeService())->merge($this->household, $this->user, $this->readyForm());
        Transactions::updateAll(['notes' => 'Later external change'], ['id' => $this->ids[0]]);
        $this->csrf();
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        $I->submitForm('.merge-undo-form', []);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.merge-undo-form');
        $I->see('Later external change');
        $this->assertTotal($I, 46.0);
    }

    public function emptySelectionStaysOnSelectionPage(FunctionalTester $I): void
    {
        $this->csrf();
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        $I->seeElement('#merge-selection button[type=submit][disabled]');
        $I->submitForm('#merge-selection', []);
        $I->seeResponseCodeIs(200);
        $I->seeElement('#merge-selection');
        $I->dontSeeElement('#merge-confirmation');
        $I->submitForm('#merge-selection', ['TransactionMergeForm[duplicate_ids]' => []]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('#merge-selection button[type=submit][disabled]');
        $I->assertSame('0', (string)TransactionMerges::find()->where(['household_id' => $this->household])->count());
        $this->assertTotal($I, 138.0);
    }

    private function openPreview(FunctionalTester $I): void
    {
        $this->csrf();
        $I->amOnRoute('/transactions/merge', ['id' => $this->ids[0]]);
        foreach (array_slice($this->ids, 1) as $id) $I->checkOption('#merge-duplicate-' . $id);
        $I->click('#merge-selection button[type=submit]');
        $I->seeElement('#merge-confirmation');
    }

    private function movement(FunctionalTester $I, string $description, ?int $household = null): int
    {
        return (int)$I->haveRecord(Transactions::class, ['household_id' => $household ?? $this->household, 'type' => 'expense', 'amount' => '46.00', 'transaction_date' => '2026-10-05', 'category_id' => $this->category, 'subcategory_id' => $this->subcategory, 'description' => $description, 'source' => 'manual', 'created_by' => $this->user]);
    }

    private function evidence(FunctionalTester $I, int $id, string $subject): int
    {
        $email = $I->haveRecord(ImportedEmails::class, ['household_id' => $this->household, 'message_id' => bin2hex(random_bytes(8)), 'from_email' => 'merge@example.test', 'subject' => $subject, 'received_at' => time(), 'status' => 'parsed']);
        return (int)$I->haveRecord(ImportedTransactions::class, ['household_id' => $this->household, 'imported_email_id' => $email, 'transaction_type' => 'expense', 'transaction_date' => '2026-10-05', 'amount' => '46.00', 'currency' => 'EUR', 'status' => 'confirmed', 'transaction_id' => $id]);
    }

    private function form(?array $duplicates = null): TransactionMergeForm
    {
        return new TransactionMergeForm(['primary_id' => $this->ids[0], 'duplicate_ids' => $duplicates ?? array_slice($this->ids, 1), 'confirmed' => '1', 'request_token' => bin2hex(random_bytes(32))]);
    }

    private function readyForm(): TransactionMergeForm
    {
        $form = $this->form();
        $form->fingerprint = (new TransactionMergeService())->preview($this->household, $this->user, $form)['fingerprint'];
        return $form;
    }

    private function assertTotal(FunctionalTester $I, float $amount): void
    {
        $I->assertSame($amount, (float)Transactions::find()->where(['household_id' => $this->household])->sum('amount'));
        $data = (new FinanceReportService())->buildYearlyData($this->household, 2026);
        $I->assertSame($amount, (float)$data['totalExpense']);
        $range = (new FinanceReportService())->buildRangeData($this->household, 2025, 2026);
        $I->assertSame($amount, (float)$range['totalExpense']);
    }

    private function csrf(): void
    {
        $config = Yii::$app->getComponents()['request'];
        $config['enableCsrfValidation'] = true;
        Yii::$app->set('request', $config);
    }
}
