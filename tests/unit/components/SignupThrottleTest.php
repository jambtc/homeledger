<?php

declare(strict_types=1);

use app\components\SignupThrottle;
use yii\caching\ArrayCache;

final class SignupThrottleTest extends \Codeception\Test\Unit
{
    public function testActivationMailIsAllowedOncePerAddressInTheInterval(): void
    {
        $cache = new ArrayCache();

        $this->assertTrue(SignupThrottle::allowActivationMail('Someone@Example.test', $cache));
        $this->assertFalse(SignupThrottle::allowActivationMail(' someone@example.test ', $cache));
        $this->assertTrue(SignupThrottle::allowActivationMail('other@example.test', $cache));
    }

    public function testIpAttemptsStopAtTheHourlyLimit(): void
    {
        $cache = new ArrayCache();

        for ($i = 0; $i < SignupThrottle::ATTEMPTS_PER_IP_PER_HOUR; $i++) {
            $this->assertTrue(SignupThrottle::allowIpAttempt('203.0.113.7', $cache));
        }
        $this->assertFalse(SignupThrottle::allowIpAttempt('203.0.113.7', $cache));
        $this->assertTrue(SignupThrottle::allowIpAttempt('203.0.113.8', $cache));
    }
}
