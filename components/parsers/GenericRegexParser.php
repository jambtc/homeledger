<?php

namespace app\components\parsers;

use app\models\ImportedEmails;
use app\models\Transactions;

class GenericRegexParser implements EmailParserInterface
{
    private const AMOUNT_PATTERNS = [
        // "Totale a versare € 122,00" (fatture PDF)
        '/totale\s+a\s+versare[\s\S]{0,120}?(?:€|EUR|euro)\s*(\d{1,6}(?:\.\d{3})*,\d{2})\b/i',
        // "TOTALE BOLLETTA / TOTALE DA PAGARE ... 33,00" (bollette — keyword, poi primo importo in formato italiano)
        '/totale\s+(?:bolletta|da\s+pagare)[\s\S]{0,300}?\b(\d{1,6}(?:\.\d{3})*,\d{2})\b/i',
        // "IMPORTO IN EURO   182,00" (ING PDF receipts — keyword + column spacing)
        '/importo\s+in\s+euro\s+([\d]{1,6}(?:[.,]\d{3})*(?:[.,]\d{1,2})?)/i',
        // 49,27 € | 49,27 EUR | 49.27€ | 49.27 euro | 182 €
        '/(?<![\d,.])([\d]{1,6}(?:[.,]\d{3})*(?:[.,]\d{1,2})?)\s*(?:€|EUR\b|euro\b)/i',
        // € 49,27 | EUR 49,27 | euro 49,27 | € 182
        '/(?:€|EUR|euro)\s*([\d]{1,6}(?:[.,]\d{3})*(?:[.,]\d{1,2})?)\b/i',
        // "importo: 182" "pagato 49,27" "totale: 100" — colon optional
        '/(?:pagato|importo|totale|amount|total|paid|addebitati|accreditati)[:\s]+([\d]{1,6}(?:[.,]\d{3})*(?:[.,]\d{1,2})?)/i',
    ];

    private const MAX_REASONABLE_AMOUNT = 99999.99;

    private const IT_MONTHS = [
        'gen' => 1, 'gennaio' => 1,
        'feb' => 2, 'febbraio' => 2,
        'mar' => 3, 'marzo' => 3,
        'apr' => 4, 'aprile' => 4,
        'mag' => 5, 'maggio' => 5,
        'giu' => 6, 'giugno' => 6,
        'lug' => 7, 'luglio' => 7,
        'ago' => 8, 'agosto' => 8,
        'set' => 9, 'settembre' => 9,
        'ott' => 10, 'ottobre' => 10,
        'nov' => 11, 'novembre' => 11,
        'dic' => 12, 'dicembre' => 12,
    ];

    public function supports(ImportedEmails $email): bool
    {
        return true;
    }

    public function parse(ImportedEmails $email): array
    {
        $text = $this->prepareText($email);
        [$realFrom, $realFromName] = $this->extractForwardedSender($text, $email);

        $amount = $this->extractAmount($text);
        $date = $this->extractDate($text) ?? date('Y-m-d', (int)$email->received_at);
        [$merchant, $merchantIsStrong] = $this->extractMerchant($text, $realFrom, $realFromName);
        $invoiceNum = $this->extractInvoiceNumber($text);
        $description = $this->buildDescription($email->subject, $merchant, $merchantIsStrong, $invoiceNum);
        $type = $this->extractTransactionType((string)$email->subject, $text);

        return [
            'type' => $type ?? Transactions::TYPE_EXPENSE,
            'amount' => $amount,
            'currency' => 'EUR',
            'date' => $date,
            'description' => $description,
            'merchant' => $merchant,
            'raw_extract' => json_encode([
                'from_original' => $realFrom,
                'subject' => $email->subject,
                'amount_raw' => $amount !== null ? (string)$amount : null,
                'date_raw' => $date,
                'invoice_num' => $invoiceNum,
                'payment_evidence' => \app\components\PaymentEvidence::detect((string)$email->subject, $text, $invoiceNum),
                'transaction_type_source' => $type !== null ? 'explicit' : 'default',
            ]),
        ];
    }

    private function prepareText(ImportedEmails $email): string
    {
        if ($email->body_text) {
            $text = $email->body_text;
        } else {
            $text = EmailHtml::toText((string)$email->body_html);
        }

        // Decodifica quoted-printable residua (body salvato prima del fix encoding)
        if (str_contains($text, '=E2=82=AC') || preg_match('/=[0-9A-F]{2}/i', $text)) {
            $text = quoted_printable_decode($text);
        }

        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Replace non-breaking spaces and other Unicode spaces with regular space
        $text = preg_replace('/[\x{00A0}\x{202F}\x{2009}]/u', ' ', $text) ?? $text;

        // Rimuove boundary MIME e header interni (Content-Type: ..., --boundary--)
        $text = preg_replace('/^--[^\n]+\n(Content-[^\n]+\n)*\n?/m', '', $text);

        // Rimuove markdown asterischi bold/italic (Gmail forwarded messages)
        $text = preg_replace('/\*+([^*]+)\*+/', '$1', $text) ?? $text;

        return $text;
    }

    private function extractTransactionType(string $subject, string $body): ?string
    {
        $income = '/\b(?:accredit(?:o|at[oaie])|bonifico\s+(?:ricevuto|in\s+entrata|a\s+(?:tuo|suo|vostro)\s+favore)|pagamento\s+ricevuto|(?:hai|ha|avete)\s+ricevuto\s+(?:un\s+)?(?:bonifico|pagamento)|rimborso\s+(?:ricevuto|accreditato)|(?:payment|transfer|refund)\s+received|incoming\s+(?:payment|transfer)|credited\s+to\s+your\s+account)\b/iu';
        $expense = '/\b(?:addebit(?:o|at[oaie])|bonifico\s+(?:inviato|disposto|effettuato|in\s+uscita)|(?:hai|ha|avete)\s+inviato\s+(?:un\s+)?(?:bonifico|pagamento)|pagamento\s+(?:effettuato|autorizzato|(?:con\s+(?:la\s+)?)?carta)|(?:payment|transfer)\s+sent|outgoing\s+(?:payment|transfer)|debited\s+from\s+your\s+account)\b/iu';
        // Wording of the transfers and card payments that leave the owner's account.
        $outgoing = '/\b(?:(?:bonifico|pagamento)\b[^.]{0,60}\bdal\s+(?:tuo|suo|vostro)\s+conto|(?:hai|ha|avete)\s+(?:richiesto\s+un\s+bonifico|autorizzato\s+un\s+pagamento)|conto\s+corrente\s+di\s+addebito|disposto\s+via|operazione\s+(?:è|e\')\s+stata\s+autorizzata\s*:?\s+carta\s+di\s+(?:debito|credito))\b/iu';
        $text = $subject . "\n" . $body;
        // A transfer receipt lists both value dates: they say nothing about the direction.
        $text = preg_replace('/\b(?:data\s+)?valuta\s+(?:di\s+)?(?:addebito|accredito)\b/iu', '', $text) ?? $text;
        // A failed or pending credit is not evidence of money received.
        $text = preg_replace('/\b(?:non|nessun|mancat[oa]|annullat[oa]|not|failed|pending)\b[^.!?\n]{0,60}\b(?:accredit\w*|bonific\w*|ricev\w*|credit\w*|received)\b|\b(?:accredit\w*|bonific\w*|credit\w*)\b[^.!?\n]{0,40}\b(?:annullat[oa]|previsto|non|pending|failed|not)\b/iu', '', $text) ?? $text;
        $isIncome = preg_match($income, $text) === 1;
        $isExpense = preg_match($expense, $text) === 1 || preg_match($outgoing, $text) === 1;
        if ($isIncome !== $isExpense) {
            return $isIncome ? Transactions::TYPE_INCOME : Transactions::TYPE_EXPENSE;
        }
        return null;
    }

    /**
     * Per le email inoltrate estrae il mittente originale dal blocco "Forwarded message".
     * Restituisce [email, nome].
     */
    private function extractForwardedSender(string $text, ImportedEmails $email): array
    {
        // Gmail: "Da: PayPal <assistenza@paypal.it>"
        // Outlook: "From: PayPal <assistenza@paypal.it>"
        if (preg_match('/^(?:Da|From):\s*(.+?)\s*<([^>]+)>/im', $text, $m)) {
            return [trim($m[2]), trim($m[1], ' "\'')];
        }
        if (preg_match('/^(?:Da|From):\s*([^\n<]+)/im', $text, $m)) {
            $raw = trim($m[1]);
            if (filter_var($raw, FILTER_VALIDATE_EMAIL)) {
                return [$raw, ''];
            }
        }
        return [$email->from_email, $email->from_name ?? ''];
    }

    private function extractAmount(string $text): ?float
    {
        foreach (self::AMOUNT_PATTERNS as $pattern) {
            if (preg_match_all($pattern, $text, $matches)) {
                foreach ($matches[1] as $raw) {
                    // Normalizza: se separatore decimale è virgola
                    if (preg_match('/,\d{1,2}$/', $raw)) {
                        $raw = str_replace('.', '', $raw);
                        $raw = str_replace(',', '.', $raw);
                    } else {
                        $raw = str_replace(',', '', $raw);
                    }
                    $val = (float)$raw;
                    if ($val > 0 && $val <= self::MAX_REASONABLE_AMOUNT) {
                        return $val;
                    }
                }
            }
        }
        return null;
    }

    private function extractDate(string $text): ?string
    {
        $monthList = implode('|', array_keys(self::IT_MONTHS));

        // PRIORITY: "TOTALE DA PAGARE ... 33,00   3 agosto 2026" (bollette — importo e scadenza vicini)
        if (preg_match('/totale\s+(?:bolletta|da\s+pagare)[\s\S]{0,300}?\b\d{1,6}(?:\.\d{3})*,\d{2}\s+(\d{1,2})\s+(' . $monthList . ')\.?\s+(\d{4})\b/i', $text, $m)) {
            $month = self::IT_MONTHS[strtolower($m[2])] ?? null;
            if ($month) return sprintf('%04d-%02d-%02d', (int)$m[3], $month, (int)$m[1]);
        }

        // PRIORITY: "Da pagare entro il\n04 luglio 2026" (Vodafone — scadenza bolletta)
        if (preg_match('/da\s+pagare\s+entro\b[^\n]*[\r\n]+\s*(\d{1,2})\s+(' . $monthList . ')\.?\s+(\d{4})\b/i', $text, $m)) {
            $month = self::IT_MONTHS[strtolower($m[2])] ?? null;
            if ($month) return sprintf('%04d-%02d-%02d', (int)$m[3], $month, (int)$m[1]);
        }
        // PRIORITY: "Da pagare entro il 04/07/2026" (numerico)
        if (preg_match('/da\s+pagare\s+entro\b[^\d\n]*(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})\b/i', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }

        // PRIORITY: "Scadenza: 04/07/2026" / "Scade il 04/07/2026"
        // (esclude "scadenza condizioni economiche" e "scadenza contratto")
        if (preg_match('/scad[ae]\w*\b(?![^\d\n]*(?:condizioni|contratto))[^\d\n]*(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})\b/i', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }
        // PRIORITY: "Scadenza: 04 luglio 2026" / "Scade il 04 luglio 2026"
        if (preg_match('/scad[ae]\w*\b(?![^\n]*(?:condizioni|contratto))[^\n]*[\r\n\s]*(\d{1,2})\s+(' . $monthList . ')\.?\s+(\d{4})\b/i', $text, $m)) {
            $month = self::IT_MONTHS[strtolower($m[2])] ?? null;
            if ($month) return sprintf('%04d-%02d-%02d', (int)$m[3], $month, (int)$m[1]);
        }

        // dd/mm/yyyy o dd-mm-yyyy o dd.mm.yyyy
        if (preg_match('/\b(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})\b/', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }

        // "1 lug 2026" | "01 luglio 2026" (stessa riga)
        if (preg_match('/\b(\d{1,2})\s+(' . $monthList . ')\.?\s+(\d{4})\b/i', $text, $m)) {
            $month = self::IT_MONTHS[strtolower($m[2])] ?? null;
            if ($month) {
                return sprintf('%04d-%02d-%02d', (int)$m[3], $month, (int)$m[1]);
            }
        }

        // "13 Luglio\neuro\n2026" — anno su riga vicina separato da contenuto corto (Dolomiti tabellare)
        if (preg_match('/\b(\d{1,2})\s+(' . $monthList . ')\.?\s*[\r\n]+[^\r\n]{0,30}[\r\n]+\s*(\d{4})\b/i', $text, $m)) {
            $month = self::IT_MONTHS[strtolower($m[2])] ?? null;
            if ($month) {
                return sprintf('%04d-%02d-%02d', (int)$m[3], $month, (int)$m[1]);
            }
        }

        // yyyy-mm-dd
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $m)) {
            return $m[0];
        }

        return null;
    }

    /**
     * @return array{0: string, 1: bool} [merchant, isStrong]
     * "Strong" means the merchant was pulled from a specific line in the
     * transaction body (a real store/beneficiary name) rather than derived
     * from the sender's display name or email domain — used by
     * buildDescription() to decide whether the generic email subject adds
     * any real information or should be dropped.
     */
    private function extractMerchant(string $text, string $fromEmail, string $fromName): array
    {
        // "Commerciante MERCHANT S.p.A." (PayPal style)
        if (preg_match('/Commerciante\s+(.+)/i', $text, $m)) {
            return [trim(explode("\n", $m[1])[0]), true];
        }

        // "DENOMINAZIONE BENEFICIARIO   Mario Rossi" (BANK PDF receipt)
        if (preg_match('/denominazione\s+beneficiario\s+([^\n\r]+)/i', $text, $m)) {
            return [trim($m[1]), true];
        }

        // "Beneficiario: Mario Rossi" (BANK email HTML)
        if (preg_match('/Beneficiario:\s*([^\n\r]+)/i', $text, $m)) {
            return [trim($m[1]), true];
        }

        // "Esercente: SHOP NAME" (card authorization as a list of labels)
        if (preg_match('/\bEsercente:\s*([^\n\r]+?)\s*(?:\bData:|[\n\r]|$)/iu', $text, $m)) {
            // The label is explicit: the name is valid even when it starts with a digit.
            return [preg_replace('/\s+/u', ' ', $m[1]) ?? $m[1], true];
        }

        // "pagamento a favore di XXXX" | "payment to XXXX"
        if (preg_match('/(?:a favore di|pagamento a|payment to)\s+([^\n,]+)/i', $text, $m)) {
            return [trim($m[1]), true];
        }

        // Card authorization: merchant is the line between amount and date
        // "74,59 euro\nKISENE' SCALEA\n13/07/2026, 17:19:01"
        if (preg_match('/[\d.,]+\s*(?:€|EUR\b|euro\b)\s*[\r\n]+\s*([^\r\n]+?)\s*[\r\n]+\s*\d{1,2}\/\d{1,2}\/\d{4}/iu', $text, $m)) {
            $candidate = $this->cleanMerchantCandidate($m[1]);
            if ($candidate !== null) {
                return [$candidate, true];
            }
        }

        // Card authorization rendered as compact text:
        // "Carta di debito n. ***0000 53,31 euro SUPERMERCATO ... 11/07/2026"
        if (preg_match('/carta\s+(?:di\s+)?(?:debito|credito|prepagata|postepay)\b[\s\S]{0,140}?[\d.,]+\s*(?:€|EUR\b|euro\b)\s+(.+?)\s+(?:il\s+|in\s+data\s+)?\d{1,2}\/\d{1,2}\/\d{4}/iu', $text, $m)) {
            $candidate = $this->cleanMerchantCandidate($m[1]);
            if ($candidate !== null) {
                return [$candidate, true];
            }
        }

        // Generic bank/card notification: amount + optional location label + merchant + date.
        if (preg_match('/\b[\d.,]+\s*(?:€|EUR\b|euro\b)\s+(?:presso\s+|da\s+|a\s+)?([A-Z0-9][^\r\n]+?)\s+(?:il\s+|in\s+data\s+)?\d{1,2}\/\d{1,2}\/\d{4}/iu', $text, $m)) {
            $candidate = $this->cleanMerchantCandidate($m[1]);
            if ($candidate !== null) {
                return [$candidate, true];
            }
        }

        // Usa nome mittente originale (non il forwarder) — debole: è solo chi ha spedito l'email
        if ($fromName && !$this->isGenericSender($fromName)) {
            return [$fromName, false];
        }

        // Ricava dal dominio email — debole allo stesso modo
        if (preg_match('/@([^.]+)\./i', $fromEmail, $m)) {
            return [ucfirst(strtolower($m[1])), false];
        }

        return ['', false];
    }

    private function cleanMerchantCandidate(string $candidate): ?string
    {
        $candidate = trim(preg_replace('/\s+/', ' ', $candidate) ?? $candidate);
        $candidate = preg_replace('/^(?:presso|da|a favore di|beneficiario|esercente|negozio)\s+/iu', '', $candidate) ?? $candidate;
        $candidate = trim($candidate, " \t\n\r\0\x0B:-");

        if ($candidate === '' || preg_match('/^\d/u', $candidate)) {
            return null;
        }

        if (preg_match('/^(?:il|in data|alle|ore|operazione|pagamento|autorizzata?)$/iu', $candidate)) {
            return null;
        }

        return $candidate;
    }

    private function extractInvoiceNumber(string $text): ?string
    {
        $patterns = [
            // "Fattura n. 12345" / "Bolletta n° 12345/2026" / "Ricevuta Nr. 12345"
            '/(?:fattura|bolletta|ricevuta)\s+n[°\.ºo]?\s*[:\s]+([\w\/\-]+)/i',
            // "N. fattura: 12345" / "N° documento: 12345" / "Numero fattura: 12345"
            '/n(?:[°\.ºo]|um(?:ero)?\.?)\s+(?:fattura|bolletta|documento|ricevuta)\s*[:\s]+([\w\/\-]+)/i',
            // "Numero fattura 12345"
            '/numero\s+(?:fattura|bolletta)\s*[:\s]+([\w\/\-]+)/i',
            // "Rif. fattura: 12345" / "Riferimento fattura 12345"
            '/rif(?:erimento)?\s*\.?\s*(?:fattura|bolletta)?\s*[:\s]+([\w\/\-]+)/i',
            // "Invoice #12345" / "Invoice N. 12345"
            '/invoice\s*[#n\.]\s*([\w\/\-]+)/i',
        ];

        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                $num = trim($m[1]);
                // Scarta se troppo corto, troppo lungo o è un anno isolato
                if ($num && strlen($num) >= 3 && strlen($num) <= 40 && !preg_match('/^\d{4}$/', $num)) {
                    return $num;
                }
            }
        }
        return null;
    }

    // Subject boilerplate that adds no information once a real merchant/beneficiary
    // has been extracted from the body — e.g. "Carta di debito: nuova richiesta di
    // autorizzazione" is the same for every card transaction, it never names the shop.
    private const GENERIC_SUBJECT_PATTERNS = [
        '/^nuova\s+richiesta/i',
        '/^autorizzazione/i',
        '/^notifica/i',
        '/^alert/i',
        '/^conferma/i',
        '/^avviso/i',
        '/^movimento/i',
        '/^operazione/i',
        '/^carta\s+di\s+(?:debito|credito|prepagata|postepay)\s*:/i',
    ];

    private function buildDescription(string $subject, string $merchant, bool $merchantIsStrong, ?string $invoiceNum = null): string
    {
        // Rimuove prefisso Fwd:/R:/Re:
        $subject = preg_replace('/^(Fwd?|R|Re)\s*:\s*/i', '', trim($subject));

        if ($merchant && $merchantIsStrong && $this->isGenericSubject($subject)) {
            // Il merchant reale è già informativo di suo: il subject è solo rumore.
            $desc = $merchant;
        } elseif ($merchant && stripos($subject, $merchant) === false) {
            $desc = $merchant . ' – ' . $subject;
        } else {
            $desc = $subject;
        }

        if ($invoiceNum && stripos($desc, $invoiceNum) === false) {
            $desc .= ' [N° ' . $invoiceNum . ']';
        }

        return $desc;
    }

    private function isGenericSubject(string $subject): bool
    {
        foreach (self::GENERIC_SUBJECT_PATTERNS as $pattern) {
            if (preg_match($pattern, $subject)) {
                return true;
            }
        }
        return false;
    }

    private function isGenericSender(string $name): bool
    {
        return (bool)preg_match('/noreply|no-reply|donotreply|notification|alert|info@/i', strtolower($name));
    }
}
