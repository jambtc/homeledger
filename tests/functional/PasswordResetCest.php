<?php

declare(strict_types=1);

use app\models\Households;
use app\models\Roles;
use app\models\Users;

final class PasswordResetCest
{
    private string $email;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->email = 'reset-' . $suffix . '@example.test';
        $household = (int)$I->haveRecord(Households::class, ['name' => 'Reset ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Reset role ' . $suffix, 'level' => 30]);
        $I->haveRecord(Users::class, ['username' => $this->email, 'email' => $this->email, 'password' => 'test-only', 'first_name' => 'Reset', 'last_name' => 'Test', 'household_id' => $household, 'role_id' => $role, 'is_active' => 1, 'created_at' => time(), 'authKey' => 'reset-auth-key-' . $suffix]);
    }

    public function activeUserReceivesResetEmail(FunctionalTester $I): void
    {
        $I->amOnRoute('site/forgot-password');
        $I->submitForm('form', ['PasswordResetRequestForm[email]' => $this->email]);
        $I->seeEmailIsSent(1);

        $user = Users::findOne(['email' => $this->email]);
        $I->assertTrue(Users::isPasswordResetTokenValid($user->activationCode));

        $message = $I->grabLastSentEmail();
        $I->assertArrayHasKey($this->email, $message->getTo());
        $I->assertStringContainsString($user->activationCode, (string)$message->getSymfonyEmail()->getHtmlBody());
    }

    public function unknownEmailSendsNothing(FunctionalTester $I): void
    {
        $I->amOnRoute('site/forgot-password');
        $I->submitForm('form', ['PasswordResetRequestForm[email]' => 'nobody-' . bin2hex(random_bytes(4)) . '@example.test']);
        $I->dontSeeEmailIsSent();
    }

    public function householderInviteCarriesAWorkingResetLink(FunctionalTester $I): void
    {
        $owner = Users::findOne(['email' => $this->email]);
        $userRole = Roles::find()->where(['level' => \app\rbac\PrivilegeRole::USER])->one()
            ?? Roles::findOne($I->haveRecord(Roles::class, ['description' => 'Member ' . bin2hex(random_bytes(4)), 'level' => \app\rbac\PrivilegeRole::USER]));
        $I->assertNotNull($userRole);
        $member = 'member-' . bin2hex(random_bytes(6)) . '@example.test';

        $I->amLoggedInAs($owner->id);
        $I->amOnRoute('users/create');
        $I->submitForm('form', [
            'UserAddAdminForm[first_name]' => 'New',
            'UserAddAdminForm[last_name]' => 'Member',
            'UserAddAdminForm[email]' => $member,
            'UserAddAdminForm[password]' => 'member-pass-123',
            'UserAddAdminForm[repeat_password]' => 'member-pass-123',
        ]);

        $created = Users::findOne(['email' => $member]);
        $I->assertNotNull($created);
        $I->assertTrue(Users::isPasswordResetTokenValid($created->activationCode));
        $I->seeEmailIsSent(1);
        $I->assertStringContainsString($created->activationCode, (string)$I->grabLastSentEmail()->getSymfonyEmail()->getHtmlBody());
    }

    public function publicPagesLinkThePrivacyNotice(FunctionalTester $I): void
    {
        // The footer is hidden below 992px, so each page also links the notice in its content.
        foreach (['site/login' => '.auth-secondary-action', 'site/register' => 'form', 'site/index' => '.hiw-bottom-cta'] as $route => $container) {
            $I->amOnRoute($route);
            $I->seeElement($container . ' a[href="/site/policy"]');
            $I->seeElement('footer a[href="/site/policy"]');
        }
    }

    public function memberFormLinksThePrivacyNotice(FunctionalTester $I): void
    {
        $I->amLoggedInAs(Users::findOne(['email' => $this->email])->id);
        $I->amOnRoute('users/create');
        $I->seeElement('form a[href="/site/policy"]');
    }
}
