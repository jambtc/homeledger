<?php

declare(strict_types=1);

use app\commands\CredentialsController;
use app\components\Crypt;
use app\models\{Households, Roles, UserImapSettings, Users};
use yii\db\Query;

/**
 * SIP-052: IMAP password and Telegram bot token encrypted at rest, never sent back to the pages.
 */
final class CredentialEncryptionCest
{
    private const KEY = 'functional-test-key-0123456789abcdef0123456789';
    private const PASSWORD = 'Imap-Secret-Pass-123';
    private const TOKEN = '123456789:TG-secret-token-ABCD9876';

    private int $user;
    private mixed $previousKey;

    public function _before(FunctionalTester $I): void
    {
        $this->previousKey = Yii::$app->params['secret_hash_key'] ?? null;
        $this->setKey(self::KEY);
        $suffix = bin2hex(random_bytes(6));
        $household = (int)$I->haveRecord(Households::class, ['name' => 'Credentials ' . $suffix, 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
        $role = $I->haveRecord(Roles::class, ['description' => 'Credentials role ' . $suffix, 'level' => 30]);
        $this->user = (int)$I->haveRecord(Users::class, ['username' => $suffix . '@example.test', 'email' => $suffix . '@example.test', 'password' => 'test-only', 'first_name' => 'Credentials', 'last_name' => 'Test', 'household_id' => $household, 'role_id' => $role, 'is_active' => 1, 'created_at' => time(), 'authKey' => 'auth-' . $suffix]);
        $I->amLoggedInAs($this->user);
    }

    public function _after(FunctionalTester $I): void
    {
        Yii::$app->params['secret_hash_key'] = $this->previousKey;
    }

    public function imapPasswordIsEncryptedAtRestAndNeverRendered(FunctionalTester $I): void
    {
        $this->saveImap($I, self::PASSWORD);

        $stored = $this->storedPassword();
        $I->assertStringStartsWith(Crypt::PREFIX, $stored);
        $I->assertStringNotContainsString(self::PASSWORD, $stored);
        $I->assertSame(self::PASSWORD, UserImapSettings::forUser($this->user)->getPassword());

        $I->amOnRoute('imap-settings/index');
        $I->seeResponseCodeIs(200);
        $I->dontSeeInSource(self::PASSWORD);
        $I->dontSeeInSource($stored);
    }

    public function blankPasswordKeepsTheSavedOne(FunctionalTester $I): void
    {
        $this->saveImap($I, self::PASSWORD);
        $stored = $this->storedPassword();

        $this->saveImap($I, '', 'Receipts');

        $I->assertSame($stored, $this->storedPassword());
        $settings = UserImapSettings::forUser($this->user);
        $I->assertSame('Receipts', $settings->imap_mailbox);
        $I->assertSame(self::PASSWORD, $settings->getPassword());
    }

    public function withoutAUsableKeyNothingIsSaved(FunctionalTester $I): void
    {
        foreach (['', Crypt::EXAMPLE_KEY] as $key) {
            $this->setKey($key);
            $this->saveImap($I, self::PASSWORD);
            $I->assertFalse(UserImapSettings::find()->where(['user_id' => $this->user])->exists());
            $I->seeInSource((string)json_encode($this->it(Crypt::unavailableMessage())));

            $I->sendAjaxPostRequest('/telegram-settings/save', ['telegram_bot_token' => self::TOKEN, 'telegram_chat_id' => '123456789']);
            $I->assertNull($this->storedToken());
        }

        // save(false) is refused too: fail secure, no plain text in the database
        $user = Users::findOne($this->user);
        $user->telegram_bot_token = self::TOKEN;
        $I->assertFalse($user->save(false));
        $I->assertNull($this->storedToken());
    }

    public function telegramTokenIsEncryptedAndOnlyItsLastCharactersAreShown(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('/telegram-settings/save', ['telegram_bot_token' => self::TOKEN, 'telegram_chat_id' => '123456789']);

        $stored = (string)$this->storedToken();
        $I->assertStringStartsWith(Crypt::PREFIX, $stored);
        $I->assertStringNotContainsString(self::TOKEN, $stored);

        $I->amOnRoute('telegram-settings/index');
        $I->seeResponseCodeIs(200);
        $I->dontSeeInSource(self::TOKEN);
        $I->dontSeeInSource('TG-secret-token');
        $I->dontSeeInSource($stored);
        $I->seeInSource('9876');

        // Empty token field keeps the saved token
        $I->sendAjaxPostRequest('/telegram-settings/save', ['telegram_bot_token' => '', 'telegram_chat_id' => '123456789']);
        $I->assertSame($stored, $this->storedToken());

        // JSON answers never carry the token
        $I->sendAjaxPostRequest('/telegram-settings/link-confirm', []);
        $I->dontSeeInSource('TG-secret-token');
    }

    public function encryptedTokenDoesNotBreakOtherUserSaves(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('/telegram-settings/save', ['telegram_bot_token' => self::TOKEN, 'telegram_chat_id' => '123456789']);
        $user = Users::findOne($this->user);
        $I->assertGreaterThan(120, strlen((string)$user->telegram_bot_token));

        $user->first_name = 'Renamed';
        $I->assertTrue($user->validate(), json_encode($user->getErrors()));
        $I->assertTrue($user->save());
        $I->assertSame(self::TOKEN, Users::findOne($this->user)->getTelegramToken());
    }

    public function plainValuesStayReadableUntilTheCommandEncryptsThemOnce(FunctionalTester $I): void
    {
        $this->insertPlainCredentials();
        $I->assertSame(self::PASSWORD, UserImapSettings::forUser($this->user)->getPassword());
        $I->assertSame(self::TOKEN, Users::findOne($this->user)->getTelegramToken());

        $I->assertSame(0, $this->runEncryptCommand($output));
        $I->assertStringContainsString('IMAP passwords: 1 encrypted now, 0 already encrypted, 0 still in plain text.', $output);
        $I->assertStringContainsString('Telegram bot tokens: 1 encrypted now, 0 already encrypted, 0 still in plain text.', $output);
        $I->assertStringNotContainsString(self::PASSWORD, $output);
        $I->assertStringNotContainsString(self::TOKEN, $output);
        $password = $this->storedPassword();
        $token = (string)$this->storedToken();
        $I->assertStringStartsWith(Crypt::PREFIX, $password);
        $I->assertStringStartsWith(Crypt::PREFIX, $token);
        $I->assertSame(self::PASSWORD, UserImapSettings::forUser($this->user)->getPassword());
        $I->assertSame(self::TOKEN, Users::findOne($this->user)->getTelegramToken());

        // Second run changes nothing
        $I->assertSame(0, $this->runEncryptCommand($output));
        $I->assertStringContainsString('IMAP passwords: 0 encrypted now, 1 already encrypted, 0 still in plain text.', $output);
        $I->assertSame($password, $this->storedPassword());
        $I->assertSame($token, $this->storedToken());

        $this->setKey('');
        $I->assertNotSame(0, $this->runEncryptCommand($output));
    }

    public function wrongKeyAsksToEnterTheCredentialsAgainWithoutErrors(FunctionalTester $I): void
    {
        $this->saveImap($I, self::PASSWORD);
        $I->sendAjaxPostRequest('/telegram-settings/save', ['telegram_bot_token' => self::TOKEN, 'telegram_chat_id' => '123456789']);
        $this->setKey('a-different-key-after-a-rotation-0123456789');

        $settings = UserImapSettings::forUser($this->user);
        $I->assertFalse($settings->isConfigured());
        $I->assertTrue($settings->hasUnreadablePassword());
        $I->assertFalse(Users::findOne($this->user)->isTelegramConfigured());

        $I->amOnRoute('imap-settings/index');
        $I->seeResponseCodeIs(200);
        $I->see($this->it('The saved password can no longer be read. Enter it again.'));
        $I->amOnRoute('telegram-settings/index');
        $I->seeResponseCodeIs(200);
        $I->see($this->it('The saved bot token can no longer be read. Enter it again.'));

        $logged = implode("\n", array_map(fn(array $m): string => (string)$m[0], Yii::getLogger()->messages));
        $I->assertStringNotContainsString(self::PASSWORD, $logged);
        $I->assertStringNotContainsString('TG-secret-token', $logged);
    }

    private function saveImap(FunctionalTester $I, string $password, string $mailbox = 'INBOX'): void
    {
        $I->amOnRoute('imap-settings/index');
        $I->submitForm('#imap-settings-form', ['UserImapSettings' => [
            'imap_host' => 'imap.example.test',
            'imap_port' => '993',
            'imap_user' => 'reader@example.test',
            'imap_password' => $password,
            'imap_encryption' => 'ssl',
            'imap_mailbox' => $mailbox,
            'is_enabled' => '0',
        ]]);
    }

    private function insertPlainCredentials(): void
    {
        // Written directly, as before SIP-052: the models would encrypt them
        Yii::$app->db->createCommand()->insert('{{%user_imap_settings}}', [
            'user_id' => $this->user, 'imap_host' => 'imap.example.test', 'imap_port' => 993,
            'imap_user' => 'reader@example.test', 'imap_password' => self::PASSWORD, 'imap_encryption' => 'ssl',
            'imap_mailbox' => 'INBOX', 'is_enabled' => 0, 'created_at' => time(), 'updated_at' => time(),
        ])->execute();
        Users::updateAll(['telegram_bot_token' => self::TOKEN, 'telegram_chat_id' => 123456789], ['id' => $this->user]);
    }

    private function runEncryptCommand(?string &$output): int
    {
        // Console stdout()/stderr() write straight to STDOUT/STDERR: collect them to check the text
        $command = new class ('credentials', Yii::$app) extends CredentialsController {
            public string $printed = '';

            public function stdout($string)
            {
                $this->printed .= $string;
                return strlen($string);
            }

            public function stderr($string)
            {
                $this->printed .= $string;
                return strlen($string);
            }
        };
        $exit = $command->actionEncrypt();
        $output = $command->printed;

        return $exit;
    }

    private function storedPassword(): string
    {
        return (string)(new Query())->select('imap_password')->from('{{%user_imap_settings}}')->where(['user_id' => $this->user])->scalar();
    }

    private function storedToken(): ?string
    {
        $value = (new Query())->select('telegram_bot_token')->from('{{%users}}')->where(['id' => $this->user])->scalar();

        return $value === null ? null : (string)$value;
    }

    private function setKey(string $key): void
    {
        Yii::$app->params['secret_hash_key'] = $key;
    }

    /** Pages render in the default language, Italian. */
    private function it(string $message): string
    {
        return Yii::$app->i18n->translate('app', $message, [], 'it-IT');
    }
}
