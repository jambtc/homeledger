<?php

declare(strict_types=1);

namespace app\components;

use Yii;
use yii\caching\CacheInterface;

/**
 * Rate limits for public sign-up and activation emails (SIP-050).
 *
 * They protect the daily sending quota shared by all the apps and keep bots
 * from creating accounts in bulk. Counters live in the application cache:
 * keys hold a hash of the address or IP, never the value itself.
 */
final class SignupThrottle
{
    /** Minimum seconds between two activation emails to the same address. */
    public const ACTIVATION_MAIL_INTERVAL = 600;

    /** Sign-up or resend attempts allowed per IP in one hour. */
    public const ATTEMPTS_PER_IP_PER_HOUR = 5;

    /**
     * Reserves the activation email slot for this address.
     * Returns false when an email was already sent in the last 10 minutes.
     */
    public static function allowActivationMail(string $email, ?CacheInterface $cache = null): bool
    {
        $cache ??= Yii::$app->cache;

        return $cache->add(self::key('activation-mail', mb_strtolower(trim($email))), 1, self::ACTIVATION_MAIL_INTERVAL);
    }

    /**
     * Counts one attempt for this IP. Returns false once the hourly limit is reached.
     */
    public static function allowIpAttempt(string $ip, ?CacheInterface $cache = null): bool
    {
        $cache ??= Yii::$app->cache;
        $key = self::key('signup-ip', $ip);
        $attempts = (int)$cache->get($key);

        if ($attempts >= self::ATTEMPTS_PER_IP_PER_HOUR) {
            return false;
        }

        $cache->set($key, $attempts + 1, 3600);

        return true;
    }

    private static function key(string $kind, string $value): string
    {
        return 'homeledger.' . $kind . '.' . hash('sha256', $value);
    }
}
