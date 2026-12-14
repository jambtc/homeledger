<?php

declare(strict_types=1);

namespace app\components;

use app\models\{ImportedTransactions, Transactions};

final class PaymentEvidence
{
    public const DUE = 'due';
    public const PAID = 'paid';
    public const COLLECTED = 'collected';

    private const TRANSFER_RECEIPT = '/\b(?:ricevuta (?:di |del |del tuo )?(?:un )?bonifico(?: bancario| istantaneo| sepa)?|contabile (?:del |di )?bonifico|bank transfer receipt)\b/iu';

    public static function detect(string $subject, string $body, ?string $invoice): ?string
    {
        $text = preg_replace('/\s+/u', ' ', $subject . ' ' . $body) ?? '';
        $bill = trim((string)$invoice) !== '' || preg_match('/\b(fattura|bolletta|invoice|totale (?:da pagare|a versare))\b/iu', $text);
        $blocked = preg_match('/\b(?:pagamento|bonifico|addebito|payment)\b.{0,32}\b(?:non|fallito|rifiutato|respinto|annullato|stornato|revocato|programmato|in\s+attesa|pending|failed|declined|cancelled|reversed|not)\b
            |\b(?:mancato|non|failed|not)\s+(?:pagamento|bonifico|addebito|payment|eseguito|effettuato|completed|paid)\b/iux', $text);
        $receipt = preg_match('/\b(?:ricevuta (?:di |del )?pagamento|conferma (?:di |del )?(?:avvenuto )?pagamento|payment (?:confirmation|receipt))\b/iu', $subject)
            && !preg_match('/\b(?:richiesta|richiediamo|inviare|invia|request|send)\b/iu', $subject);
        $transfer = preg_match(self::TRANSFER_RECEIPT, $text)
            && !preg_match('/\b(?:richiesta|richiediamo|inviare|invia|inviaci|allega|allegare|attesa|request|send)\b.{0,45}\b(?:ricevuta|contabile|receipt)\b/iu', $text)
            && !preg_match('/\b(?:prenotato|da eseguire|in elaborazione|inserito|autorizzato)\b/iu', $text);
        $completed = preg_match('/\b(?:
            (?:pagamento|bonifico|addebito)\s+(?:è\s+stato\s+|stato\s+)?(?:eseguito|effettuato|completato|contabilizzato)
            |avvenuto\s+(?:pagamento|addebito)|sono\s+stati\s+addebitati
            |(?<!\bse\s)(?<!\bnon\s)hai\s+(?:pagato|inviato\s+un\s+pagamento)
            |payment\s+(?:completed|successful)|you\s+sent\s+a\s+payment
        )\b/iux', $text);
        if (!$blocked && ($receipt || $transfer || $completed)) {
            return self::PAID;
        }
        return $bill ? self::DUE : null;
    }

    public static function draft(ImportedTransactions $draft): ?string
    {
        if ($draft->transaction_type === Transactions::TYPE_INCOME) return self::COLLECTED;
        if ($draft->transaction_type !== Transactions::TYPE_EXPENSE) return null;
        $raw = json_decode((string)$draft->raw_extract, true);
        // A null result can reflect a rejected or scheduled transfer in the body.
        if (is_array($raw) && array_key_exists('payment_evidence', $raw)) {
            return in_array($raw['payment_evidence'], [self::DUE, self::PAID], true) ? $raw['payment_evidence'] : null;
        }
        $number = $raw['invoice_num'] ?? null;
        return self::detect((string)$draft->importedEmail?->subject, (string)$draft->description, is_string($number) ? $number : null);
    }

    public static function movement(Transactions $movement): ?string
    {
        if ($movement->type === Transactions::TYPE_INCOME) return self::COLLECTED;
        if ($movement->type !== Transactions::TYPE_EXPENSE) return null;
        $status = null;
        foreach ($movement->emailEvidence as $draft) {
            $kind = self::draft($draft);
            if ($kind === self::PAID && (float)$draft->amount === (float)$movement->amount) return self::PAID;
            if ($kind === self::DUE) $status = self::DUE;
        }
        if (!$movement->emailEvidence && preg_match(self::TRANSFER_RECEIPT, (string)$movement->description)) {
            return self::detect((string)$movement->description, '', null);
        }
        return $status;
    }
}
