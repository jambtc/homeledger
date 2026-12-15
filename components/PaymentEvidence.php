<?php

declare(strict_types=1);

namespace app\components;

use app\models\{BalanceReferences, ImportedTransactions, Transactions};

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

    public static function movement(Transactions $movement): string
    {
        return self::state($movement)['status'];
    }

    /**
     * Status of a movement, shared by badges and account balance (SIP-051). `date` is the day the
     * money moved, null when still due; `since` orders it against a balance set on the same day.
     *
     * @return array{status:string,date:string|null,since:int}
     */
    public static function state(Transactions $movement, bool $manual = true): array
    {
        $created = (int)$movement->created_at;
        $paid = static fn(string $date, int $since): array => ['status' => self::PAID, 'date' => $date, 'since' => $since];
        $due = ['status' => self::DUE, 'date' => null, 'since' => $created];
        if ($movement->type === Transactions::TYPE_INCOME) {
            return ['status' => self::COLLECTED] + $paid($movement->transaction_date, $created);
        }

        // A choice made before a merge describes one document, not the merged movement.
        $choice = $manual ? $movement->payment : null;
        if ($choice !== null && ($movement->activeMerge === null || $choice->updated_at >= $movement->activeMerge->created_at)) {
            return $choice->status === self::DUE ? $due : $paid($choice->paid_on ?? $movement->transaction_date, (int)$choice->updated_at);
        }

        // Anything not created from an email is the account movement itself, whatever documents it carries.
        $today = BalanceReferences::now()->format('Y-m-d');
        foreach ([$movement, ...$movement->mergedMovements] as $member) {
            if ($member->source !== Transactions::SOURCE_EMAIL_IMPORT && $member->transaction_date <= $today) {
                return $paid($member->transaction_date, (int)$member->created_at);
            }
        }

        $receipt = null;
        $bill = false;
        foreach ($movement->emailEvidence as $draft) {
            $kind = self::draft($draft);
            if ($kind === self::PAID && (float)$draft->amount === (float)$movement->amount) $receipt ??= $draft;
            if ($kind === self::DUE) $bill = true;
        }
        if ($receipt !== null) {
            return $bill && $receipt->transaction_date
                ? $paid($receipt->transaction_date, (int)($receipt->confirmed_at ?? $created))
                : $paid($movement->transaction_date, $created);
        }

        if ($manual) {
            foreach ([$movement, ...$movement->mergedMovements] as $member) {
                if ($member->payment?->status === self::PAID) {
                    return $paid($member->payment->paid_on ?? $member->transaction_date, (int)$member->payment->updated_at);
                }
            }
        }
        return $bill || $movement->transaction_date > $today ? $due : $paid($movement->transaction_date, $created);
    }
}
