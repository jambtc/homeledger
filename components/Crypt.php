<?php

declare(strict_types=1);

namespace app\components;

use Yii;
use yii\base\Component;
use yii\helpers\StringHelper;

/**
 * Encryption of stored credentials (IMAP password, Telegram bot token), SIP-052.
 *
 * Stored values carry a version prefix, so a value saved before encryption existed (plain text)
 * stays readable until `php yii credentials/encrypt` converts it. The key is APP_SECRET_HASH_KEY:
 * without it, or with the public example value, nothing can be encrypted or decrypted.
 */
class Crypt extends Component
{
    public const PREFIX = 'enc:v1:';
    public const EXAMPLE_KEY = 'change-me-homeledger-hash-key';
    public const KEY_VARIABLE = 'APP_SECRET_HASH_KEY';
    private const INFO = 'homeledger-credentials';
    private const LOG_CATEGORY = 'custom-log';

    private static bool $missingKeyLogged = false;

    public static function isAvailable(): bool
    {
        return self::key() !== null;
    }

    public static function isEncrypted(?string $stored): bool
    {
        return $stored !== null && str_starts_with($stored, self::PREFIX);
    }

    /**
     * @throws \RuntimeException when the key is missing: callers check isAvailable() first.
     */
    public static function encrypt(string $plain): string
    {
        $key = self::key();
        if ($key === null) {
            throw new \RuntimeException(self::KEY_VARIABLE . ' is not configured.');
        }

        return self::PREFIX . StringHelper::base64UrlEncode(Yii::$app->getSecurity()->encryptByKey($plain, $key, self::INFO));
    }

    /**
     * Plain value of a stored credential, or null when it cannot be read (key missing or changed).
     * A value without the prefix is a credential saved before SIP-052 and is returned as it is.
     *
     * @param string $label what the value is, for the log (never the value itself)
     */
    public static function decrypt(?string $stored, string $label): ?string
    {
        if ($stored === null || $stored === '' || !self::isEncrypted($stored)) {
            return $stored ?? '';
        }

        $key = self::key();
        if ($key === null) {
            return null;
        }

        $raw = StringHelper::base64UrlDecode(substr($stored, strlen(self::PREFIX)));
        $plain = Yii::$app->getSecurity()->decryptByKey($raw, $key, self::INFO);
        if ($plain === false) {
            Yii::warning('Stored credential cannot be decrypted (' . self::KEY_VARIABLE . ' changed?): ' . $label . '. It must be entered again.', self::LOG_CATEGORY);
            return null;
        }

        return $plain;
    }

    /** Message shown when credentials cannot be saved because the key is missing. */
    public static function unavailableMessage(): string
    {
        return Yii::t('app', 'Credentials cannot be saved: the encryption key is not configured on the server. Contact the administrator.');
    }

    private static function key(): ?string
    {
        $key = trim((string)(Yii::$app->params['secret_hash_key'] ?? ''));
        if ($key !== '' && $key !== self::EXAMPLE_KEY) {
            return $key;
        }

        if (!self::$missingKeyLogged) {
            self::$missingKeyLogged = true;
            Yii::warning(self::KEY_VARIABLE . ' is missing or still has the example value: credentials cannot be encrypted or decrypted.', self::LOG_CATEGORY);
        }

        return null;
    }
}
