<?php

declare(strict_types=1);

namespace app\commands;

use app\components\Crypt;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Query;

/**
 * SIP-052: encrypts IMAP passwords and Telegram bot tokens saved before encryption existed.
 * Safe to run again: encrypted values are skipped. Prints only counts, never values.
 */
class CredentialsController extends Controller
{
    private const COLUMNS = [
        'IMAP passwords' => ['{{%user_imap_settings}}', 'imap_password'],
        'Telegram bot tokens' => ['{{%users}}', 'telegram_bot_token'],
    ];

    /**
     * Encrypts the plain-text credentials still stored, then counts what is left in plain text.
     * Usage: php yii credentials/encrypt
     */
    public function actionEncrypt(): int
    {
        if (!Crypt::isAvailable()) {
            $this->stderr(Crypt::KEY_VARIABLE . " is missing or still has the example value: nothing changed.\n");
            return ExitCode::CONFIG;
        }

        $plainLeft = 0;
        foreach (self::COLUMNS as $label => [$table, $column]) {
            [$encrypted, $already] = $this->encryptColumn($table, $column);
            $left = $this->countPlain($table, $column);
            $plainLeft += $left;
            $this->stdout("{$label}: {$encrypted} encrypted now, {$already} already encrypted, {$left} still in plain text.\n");
        }

        return $plainLeft === 0 ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    /** @return array{int, int} encrypted now, already encrypted */
    private function encryptColumn(string $table, string $column): array
    {
        $db = Yii::$app->db;
        $encrypted = 0;
        $already = 0;
        $rows = (new Query())->select(['id', $column])->from($table)
            ->where(['not', [$column => null]])->andWhere(['<>', $column, '']);

        foreach ($rows->each(100, $db) as $row) {
            $value = (string)$row[$column];
            if (Crypt::isEncrypted($value)) {
                $already++;
                continue;
            }
            // Only if the value is still the one read: a user saving at the same time wins
            $encrypted += $db->createCommand()->update(
                $table,
                [$column => Crypt::encrypt($value)],
                ['id' => $row['id'], $column => $value]
            )->execute();
        }

        return [$encrypted, $already];
    }

    private function countPlain(string $table, string $column): int
    {
        return (int)(new Query())->from($table)
            ->where(['not', [$column => null]])
            ->andWhere(['<>', $column, ''])
            ->andWhere(['not like', $column, Crypt::PREFIX . '%', false])
            ->count('*', Yii::$app->db);
    }
}
