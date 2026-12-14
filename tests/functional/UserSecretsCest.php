<?php

declare(strict_types=1);

use app\models\{Households, Roles, Users};
use app\models\search\UsersSearch;

final class UserSecretsCest
{
    private int $household;
    private int $user;

    public function _before(FunctionalTester $I): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->household = (int)$I->haveRecord(Households::class, ['name' => 'Secrets ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Secrets role ' . $suffix, 'level' => 30]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only', 'first_name' => 'Secrets', 'last_name' => 'Test', 'household_id' => $this->household, 'role_id' => $role, 'is_active' => 1, 'created_at' => time(), 'authKey' => 'known-auth-key-' . $suffix, 'accessToken' => 'legacy-token-' . $suffix]);
        $I->amLoggedInAs($this->user);
    }

    public function accessTokensNeverAuthenticate(FunctionalTester $I): void
    {
        $token = Users::findOne($this->user)->accessToken;
        $I->assertNotEmpty($token);
        $I->assertNull(Users::findIdentityByAccessToken($token));
        $I->assertNull(Users::findIdentityByAccessToken(''));
    }

    public function loadingUserDoesNotRegenerateToken(FunctionalTester $I): void
    {
        $user = Users::findOne($this->user);
        $I->assertStringStartsWith('legacy-token-', $user->accessToken);
        $user->load(['Users' => ['accessToken' => 'chosen-token']]);
        $I->assertStringStartsWith('legacy-token-', $user->accessToken);
    }

    public function searchIgnoresSecretFilters(FunctionalTester $I): void
    {
        foreach (['password', 'authKey', 'accessToken', 'activationCode'] as $attribute) {
            $search = new UsersSearch();
            $ids = array_map(fn(Users $user): int => (int)$user->id, $search->search(['UsersSearch' => [$attribute => 'no-such-prefix']])->getModels());
            $I->assertContains($this->user, $ids, $attribute . ' must not filter users');
        }
    }
}
