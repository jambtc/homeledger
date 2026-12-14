<?php

namespace app\components;

use app\models\ImportedTransactions;
use app\models\Users;
use Yii;

class TelegramNotifier
{
    public static function notifyNewDraft(ImportedTransactions $draft, Users $user): void
    {
        if (!$user->telegram_enabled || !TelegramBot::isConfigured($user)) {
            return;
        }

        $amount = $draft->amount !== null
            ? number_format((float)$draft->amount, 2, ',', '.') . ' €'
            : '—';

        $date = $draft->transaction_date
            ? date('d/m/Y', strtotime($draft->transaction_date))
            : '—';

        $desc = $draft->description ?: ($draft->merchant ?: 'Nuova bozza');

        $baseUrl = rtrim(Yii::$app->params['baseUrl'] ?? '', '/');
        $text = "📥 <b>Nuova bozza da confermare</b>\n"
              . $desc . "\n"
              . $amount . ' — ' . $date . "\n"
              . '<a href="' . $baseUrl . '/email-imports">Apri HomeLedger</a>';

        TelegramBot::sendMessage(
            (string)$user->telegram_bot_token,
            (int)$user->telegram_chat_id,
            $text
        );
    }
}
