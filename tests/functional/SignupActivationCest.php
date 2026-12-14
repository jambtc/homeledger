<?php

declare(strict_types=1);

use app\commands\UserCleanupController;
use app\models\Households;
use app\models\Roles;
use app\models\Users;
use app\rbac\PrivilegeRole;

/**
 * SIP-050: email verification at sign-up.
 */
final class SignupActivationCest
{
    private const PASSWORD = 'owner-pass-123';
    private const SENT = 'If the address can be activated, we have sent a link to it. Check your inbox (and the spam folder) and open the link within 24 hours.';

    private string $suffix;

    public function _before(FunctionalTester $I): void
    {
        Yii::$app->cache->flush();
        $this->suffix = bin2hex(random_bytes(6));

        if (Roles::find()->where(['level' => PrivilegeRole::HOUSEHOLDER])->exists() === false) {
            $I->haveRecord(Roles::class, ['description' => 'Householder ' . $this->suffix, 'level' => PrivilegeRole::HOUSEHOLDER]);
        }
        // Sign-up is open only once the first account exists.
        $this->haveUser($I, 'existing-' . $this->suffix . '@example.test', Users::STATUS_ACCOUNT_ACTIVE, null, time());
    }

    public function registrationCreatesPendingAccountAndSendsOneActivationEmail(FunctionalTester $I): void
    {
        $email = $this->email('new');
        $this->register($I, $email);

        $this->seeFlash($I, $this->it(self::SENT));
        $user = Users::findOne(['email' => $email]);
        $I->assertNotNull($user);
        $I->assertSame(Users::STATUS_ACCOUNT_INSERTED, (int)$user->is_active);
        $I->assertTrue(Users::isActivationTokenValid($user->activationCode));

        $I->seeEmailIsSent(1);
        $body = (string)$I->grabLastSentEmail()->getSymfonyEmail()->getHtmlBody();
        $I->assertStringContainsString('site/activate?token=' . $user->activationCode, $body);
    }

    public function pendingAccountCannotLogIn(FunctionalTester $I): void
    {
        $email = $this->email('pending');
        $this->register($I, $email);

        $I->amOnRoute('site/login');
        $I->submitForm('#login-form', ['LoginForm[username]' => $email, 'LoginForm[password]' => self::PASSWORD]);
        $I->see($this->it('Your account is not activated yet. Open the link in the email we sent you.'));
        $I->seeElement('a[href="/site/resend-activation"]');
        $I->assertTrue(Yii::$app->user->isGuest);
    }

    public function activationLinkWorksOnlyOnce(FunctionalTester $I): void
    {
        $email = $this->email('activate');
        $this->register($I, $email);
        $token = (string)Users::findOne(['email' => $email])->activationCode;

        $I->amOnRoute('site/activate', ['token' => $token]);
        $this->seeFlash($I, $this->it('You have successfully activated your account.'));
        $user = Users::findOne(['email' => $email]);
        $I->assertSame(Users::STATUS_ACCOUNT_ACTIVE, (int)$user->is_active);
        $I->assertNull($user->activationCode);

        $I->amOnRoute('site/activate', ['token' => $token]);
        $this->seeFlash($I, $this->it('This activation link is not valid or has expired. Ask for a new one below.'));
        $I->seeElement('#resend-activation-form');

        $I->amOnRoute('site/login');
        $I->submitForm('#login-form', ['LoginForm[username]' => $email, 'LoginForm[password]' => self::PASSWORD]);
        $I->assertFalse(Yii::$app->user->isGuest);
    }

    public function expiredTokenDoesNotActivateNorDelete(FunctionalTester $I): void
    {
        $email = $this->email('expired');
        $token = 'expiredtoken' . $this->suffix . '_' . (time() - 25 * 3600);
        $this->haveUser($I, $email, Users::STATUS_ACCOUNT_INSERTED, $token, time() - 25 * 3600);

        $I->amOnRoute('site/activate', ['token' => $token]);
        $this->seeFlash($I, $this->it('This activation link is not valid or has expired. Ask for a new one below.'));
        $user = Users::findOne(['email' => $email]);
        $I->assertNotNull($user);
        $I->assertSame(Users::STATUS_ACCOUNT_INSERTED, (int)$user->is_active);
    }

    public function resendAnswersTheSameAndKeepsTenMinutesBetweenEmails(FunctionalTester $I): void
    {
        $email = $this->email('resend');
        $token = 'expiredtoken' . $this->suffix . '_' . (time() - 25 * 3600);
        $this->haveUser($I, $email, Users::STATUS_ACCOUNT_INSERTED, $token, time() - 25 * 3600);

        $this->resend($I, $this->email('unknown'));
        $this->seeFlash($I, $this->it(self::SENT));
        $I->dontSeeEmailIsSent();

        $this->resend($I, $email);
        $this->seeFlash($I, $this->it(self::SENT));
        $I->seeEmailIsSent(1);
        $fresh = (string)Users::findOne(['email' => $email])->activationCode;
        $I->assertNotSame($token, $fresh);
        $I->assertTrue(Users::isActivationTokenValid($fresh));

        $this->resend($I, $email);
        $this->seeFlash($I, $this->it(self::SENT));
        $I->seeEmailIsSent(1);
    }

    public function honeypotDiscardsTheRegistration(FunctionalTester $I): void
    {
        $email = $this->email('bot');
        $this->register($I, $email, 'https://spam.example');

        $this->seeFlash($I, $this->it(self::SENT));
        $I->assertNull(Users::findOne(['email' => $email]));
        $I->dontSeeEmailIsSent();
    }

    public function usedAddressIsNotRevealed(FunctionalTester $I): void
    {
        $email = 'existing-' . $this->suffix . '@example.test';
        $this->register($I, $email);

        $I->dontSee($this->it('The email entered has already been used.'));
        $I->dontSeeInSource((string)json_encode($this->it('The email entered has already been used.')));
        $this->seeFlash($I, $this->it(self::SENT));
        $I->assertSame(1, (int)Users::find()->where(['email' => $email])->count());
        $I->dontSeeEmailIsSent();
    }

    public function cleanupDeletesOnlyOldUnactivatedAccounts(FunctionalTester $I): void
    {
        $old = time() - 49 * 3600;
        $oldPending = $this->haveUser($I, $this->email('old-pending'), Users::STATUS_ACCOUNT_INSERTED, 'tok' . $this->suffix . '_' . $old, $old);
        $newPending = $this->haveUser($I, $this->email('new-pending'), Users::STATUS_ACCOUNT_INSERTED, 'tok2' . $this->suffix . '_' . time(), time());
        $oldActive = $this->haveUser($I, $this->email('old-active'), Users::STATUS_ACCOUNT_ACTIVE, null, $old);
        $oldBlocked = $this->haveUser($I, $this->email('old-blocked'), Users::STATUS_ACCOUNT_BLOCKED, null, $old);

        ob_start();
        (new UserCleanupController('user-cleanup', Yii::$app))->actionPurgeUnactivated();
        ob_end_clean();

        $I->assertNull(Users::findOne($oldPending['user']));
        $I->assertNull(Households::findOne($oldPending['household']));
        $I->assertNotNull(Users::findOne($newPending['user']));
        $I->assertNotNull(Users::findOne($oldActive['user']));
        $I->assertNotNull(Users::findOne($oldBlocked['user']));
    }

    /** Flash messages are shown by toastr: the text is in the page script, JSON encoded. */
    private function seeFlash(FunctionalTester $I, string $message): void
    {
        $I->seeInSource((string)json_encode($message));
    }

    /** Pages render in the default language, Italian. */
    private function it(string $message): string
    {
        return Yii::$app->i18n->translate('app', $message, [], 'it-IT');
    }

    private function email(string $label): string
    {
        return $label . '-' . $this->suffix . '@example.test';
    }

    private function register(FunctionalTester $I, string $email, string $website = ''): void
    {
        $I->amOnRoute('site/register');
        $I->submitForm('#register-form', [
            'SignupCompanyAdminForm[first_name]' => 'New',
            'SignupCompanyAdminForm[last_name]' => 'Owner',
            'SignupCompanyAdminForm[email]' => $email,
            'SignupCompanyAdminForm[password]' => self::PASSWORD,
            'SignupCompanyAdminForm[repeat_password]' => self::PASSWORD,
            'SignupCompanyAdminForm[website]' => $website,
        ]);
    }

    private function resend(FunctionalTester $I, string $email): void
    {
        $I->amOnRoute('site/resend-activation');
        $I->submitForm('#resend-activation-form', ['ResendActivationForm[email]' => $email]);
    }

    /** @return array{user:int,household:int} */
    private function haveUser(FunctionalTester $I, string $email, int $status, ?string $token, int $createdAt): array
    {
        $household = (int)$I->haveRecord(Households::class, ['name' => 'Signup ' . $email, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = (int)Roles::find()->where(['level' => PrivilegeRole::HOUSEHOLDER])->select('id')->scalar();
        $user = (int)$I->haveRecord(Users::class, [
            'username' => $email,
            'email' => $email,
            'password' => Yii::$app->security->generatePasswordHash(self::PASSWORD, 4),
            'first_name' => 'Signup',
            'last_name' => 'Test',
            'household_id' => $household,
            'role_id' => $role,
            'is_active' => $status,
            'activationCode' => $token,
            'created_at' => $createdAt,
            'authKey' => 'signup-auth-key-' . bin2hex(random_bytes(6)),
        ]);

        return ['user' => $user, 'household' => $household];
    }
}
