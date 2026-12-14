<?php

declare(strict_types=1);

final class PublicLandingCest
{
    public function guestRootShowsIndexableLanding(FunctionalTester $I): void
    {
        $I->amOnRoute('site/index');
        $I->seeResponseCodeIs(200);
        $I->seeElement('.how-it-works');
        $I->seeElement('meta[name="description"]');
        $I->seeElement('link[rel="canonical"]');
        $I->dontSeeElement('meta[name="robots"]');
    }

    public function loginIsNotIndexed(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');
        $I->seeElement('meta[name="robots"][content="noindex, nofollow"]');
        $I->dontSeeElement('meta[name="description"][content=""]');
    }

    public function registerIsNotIndexed(FunctionalTester $I): void
    {
        $I->amOnRoute('site/register');
        $I->seeElement('meta[name="robots"][content="noindex, nofollow"]');
    }

    public function forgotPasswordIsNotIndexed(FunctionalTester $I): void
    {
        $I->amOnRoute('site/forgot-password');
        $I->seeElement('meta[name="robots"][content="noindex, nofollow"]');
    }
    public function policyRedirectsToSharedPrivacyNotice(FunctionalTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->amOnRoute('site/policy');
        $I->seeResponseCodeIs(302);
        $I->assertSame(\app\controllers\SiteController::PRIVACY_URL, \Yii::$app->response->headers->get('Location'));
    }
}
