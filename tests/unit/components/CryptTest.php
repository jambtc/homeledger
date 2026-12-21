<?php

namespace tests\unit\components;

use app\components\Crypt;
use Codeception\Test\Unit;
use Yii;

/**
 * SIP-052: encryption of stored credentials.
 */
class CryptTest extends Unit
{
    private const KEY = 'unit-test-key-0123456789abcdef0123456789abcdef';

    protected function _before(): void
    {
        new \yii\console\Application([
            'id' => 'crypt-unit',
            'basePath' => dirname(__DIR__, 3),
            'params' => ['secret_hash_key' => self::KEY],
        ]);
    }

    protected function _after(): void
    {
        Yii::$app = null;
    }

    public function testEncryptedValueHasPrefixAndReadsBack(): void
    {
        $stored = Crypt::encrypt('app-password-123');

        $this->assertTrue(Crypt::isEncrypted($stored));
        $this->assertStringNotContainsString('app-password-123', $stored);
        $this->assertSame('app-password-123', Crypt::decrypt($stored, 'test'));
        $this->assertNotSame($stored, Crypt::encrypt('app-password-123'), 'random salt and IV');
    }

    public function testPlainValueSavedBeforeEncryptionIsStillReadable(): void
    {
        $this->assertFalse(Crypt::isEncrypted('legacy-plain'));
        $this->assertSame('legacy-plain', Crypt::decrypt('legacy-plain', 'test'));
        $this->assertSame('', Crypt::decrypt(null, 'test'));
        $this->assertSame('', Crypt::decrypt('', 'test'));
    }

    /** @dataProvider unusableKeys */
    public function testMissingOrExampleKeyRefusesToEncryptAndDecrypt(string $key): void
    {
        $stored = Crypt::encrypt('secret-value');
        Yii::$app->params['secret_hash_key'] = $key;

        $this->assertFalse(Crypt::isAvailable());
        $this->assertNull(Crypt::decrypt($stored, 'test'));
        $this->assertSame('legacy-plain', Crypt::decrypt('legacy-plain', 'test'));
        $this->expectException(\RuntimeException::class);
        Crypt::encrypt('secret-value');
    }

    public function unusableKeys(): array
    {
        return [[''], ['   '], [Crypt::EXAMPLE_KEY]];
    }

    public function testWrongKeyGivesNullAndLogsWithoutTheValue(): void
    {
        $stored = Crypt::encrypt('very-secret-value');
        Yii::$app->params['secret_hash_key'] = 'another-key-fedcba9876543210';

        $this->assertNull(Crypt::decrypt($stored, 'IMAP password of user 7'));
        $logged = implode("\n", array_map(fn(array $m): string => (string)$m[0], Yii::getLogger()->messages));
        $this->assertStringContainsString('IMAP password of user 7', $logged);
        $this->assertStringNotContainsString('very-secret-value', $logged);
    }

    public function testLongestValuesFitTheWidenedColumns(): void
    {
        // imap_password: 512 characters, up to 4 bytes each; telegram_bot_token: 120 characters
        $this->assertLessThanOrEqual(3072, strlen(Crypt::encrypt(str_repeat('€', 512))));
        $this->assertLessThanOrEqual(3072, strlen(Crypt::encrypt(str_repeat('🔑', 512))));
        $this->assertLessThanOrEqual(1024, strlen(Crypt::encrypt(str_repeat('🔑', 120))));
    }
}
