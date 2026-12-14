<?php

use app\models\BudgetCategories;
use app\models\ImportRuns;
use app\models\InstallmentPlans;
use app\models\Transactions;

class HomeLedgerCoreModelsTest extends \Codeception\Test\Unit
{
    public function testTransactionTypesAreStable(): void
    {
        $this->assertSame('income', Transactions::TYPE_INCOME);
        $this->assertSame('expense', Transactions::TYPE_EXPENSE);
    }

    public function testCategoryTypesAreStable(): void
    {
        $this->assertArrayHasKey(BudgetCategories::TYPE_INCOME, BudgetCategories::getTypeOptions());
        $this->assertArrayHasKey(BudgetCategories::TYPE_EXPENSE, BudgetCategories::getTypeOptions());
        $this->assertArrayHasKey(BudgetCategories::TYPE_BOTH, BudgetCategories::getTypeOptions());
    }

    public function testOperationalStatusesAreStable(): void
    {
        $this->assertArrayHasKey(InstallmentPlans::STATUS_ACTIVE, InstallmentPlans::getStatusOptions());
        $this->assertArrayHasKey(ImportRuns::STATUS_PENDING, ImportRuns::getStatusOptions());
    }

    public function testCookieNamesAreLoadedFromEnvConfig(): void
    {
        $keys = [
            'APP_CSRF_PARAM',
            'APP_CSRF_COOKIE_NAME',
            'APP_SESSION_NAME',
            'APP_IDENTITY_COOKIE_NAME',
            'APP_LANGUAGE_COOKIE_NAME',
            'APP_DARKMODE_COOKIE_NAME',
            'APP_COLLAPSED_COOKIE_NAME',
        ];

        $original = [];
        foreach ($keys as $key) {
            $value = getenv($key);
            $original[$key] = $value === false ? null : $value;
        }

        try {
            putenv('APP_CSRF_PARAM=_csrf_test_homeledger');
            putenv('APP_CSRF_COOKIE_NAME=_csrf_cookie_test_homeledger');
            putenv('APP_SESSION_NAME=session_test_homeledger');
            putenv('APP_IDENTITY_COOKIE_NAME=_identity_test_homeledger');
            putenv('APP_LANGUAGE_COOKIE_NAME=language_test_homeledger');
            putenv('APP_DARKMODE_COOKIE_NAME=darkmode_test_homeledger');
            putenv('APP_COLLAPSED_COOKIE_NAME=collapsed_test_homeledger');

            $root = dirname(__DIR__, 3);
            $params = require $root . '/config/params.php';
            $config = require $root . '/config/web.php';

            $this->assertSame('_csrf_test_homeledger', $params['csrfParam']);
            $this->assertSame('_csrf_cookie_test_homeledger', $params['csrfCookieName']);
            $this->assertSame('session_test_homeledger', $params['sessionName']);
            $this->assertSame('_identity_test_homeledger', $params['identityCookieName']);
            $this->assertSame('language_test_homeledger', $params['languageCookieName']);
            $this->assertSame('darkmode_test_homeledger', $params['darkmodeCookieName']);
            $this->assertSame('collapsed_test_homeledger', $params['collapsedCookieName']);
            $this->assertSame('_csrf_test_homeledger', $config['components']['request']['csrfParam']);
            $this->assertSame('_csrf_cookie_test_homeledger', $config['components']['request']['csrfCookie']['name']);
            $this->assertSame('session_test_homeledger', $config['components']['session']['name']);
            $this->assertSame('_identity_test_homeledger', $config['components']['user']['identityCookie']['name']);
        } finally {
            foreach ($original as $key => $value) {
                if ($value === null) {
                    putenv($key);
                    unset($_ENV[$key]);
                    continue;
                }

                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }
}
