<?php

namespace app\components;

use app\components\LlmClassifier;
use app\components\PdfExtractor;
use app\components\parsers\EmailParserInterface;
use app\components\parsers\AIEnhancedParser;
use app\models\BudgetCategories;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Transactions;
use app\models\UserImapSettings;
use app\models\Users;
use Yii;
use yii\base\Component;

class EmailImportService extends Component
{
    /** @var EmailParserInterface[] */
    private array $parsers = [];

    public function init(): void
    {
        parent::init();
        $this->parsers = [new AIEnhancedParser()];
    }

    /**
     * Connect via IMAP using the user's settings and save unseen emails for the household.
     * Returns number of new emails saved.
     */
    public function readEmails(int $userId, int $householdId): int
    {
        return $this->readEmailsWithCriteria($userId, $householdId, 'UNSEEN');
    }

    public function readAllEmails(int $userId, int $householdId): int
    {
        return $this->readEmailsWithCriteria($userId, $householdId, 'ALL');
    }

    private function readEmailsWithCriteria(int $userId, int $householdId, string $criteria): int
    {
        $settings = UserImapSettings::findOne(['user_id' => $userId]);
        if (!$settings || !$settings->is_enabled || !$settings->isConfigured()) {
            Yii::warning('[EmailImport] IMAP not configured or disabled for user ' . $userId, __METHOD__);
            return 0;
        }

        $host    = $settings->imap_host;
        $port    = (int)$settings->imap_port;
        $user    = $settings->imap_user;
        $pass    = $settings->imap_password;
        $enc     = $settings->imap_encryption;
        $mailbox = $settings->imap_mailbox;

        $flags = $enc === 'ssl' ? '/ssl' : ($enc === 'tls' ? '/tls' : '');
        $imapStr = "{{$host}:{$port}/imap{$flags}}{$mailbox}";

        $conn = @imap_open($imapStr, $user, $pass, $this->imapOpenFlags(), 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
        if (!$conn) {
            Yii::error('[EmailImport] Cannot connect: ' . imap_last_error(), __METHOD__);
            return 0;
        }

        $uids = imap_search($conn, $criteria, SE_UID);
        if (!$uids) {
            @imap_close($conn);
            return 0;
        }

        $saved = 0;
        foreach ($uids as $uid) {
            $saved += (int)$this->saveEmail($conn, $uid, $userId, $householdId);
        }

        @imap_close($conn);
        return $saved;
    }

    private function saveEmail($conn, int $uid, int $userId, int $householdId): bool
    {
        $overview = imap_fetch_overview($conn, (string)$uid, FT_UID);
        if (!$overview) {
            return false;
        }
        $ov = $overview[0];

        $messageId = isset($ov->message_id) ? trim($ov->message_id) : "uid-{$uid}-" . time();
        $messageId = substr($messageId, 0, 512);

        // Dedup per household
        if (ImportedEmails::find()
            ->where(['household_id' => $householdId, 'message_id' => $messageId])
            ->exists()
        ) {
            return false;
        }

        $structure = imap_fetchstructure($conn, $uid, FT_UID);
        [$bodyText, $bodyHtml] = $this->extractBody($conn, $uid, $structure);

        $fromRaw = isset($ov->from) ? imap_utf8($ov->from) : '';
        [$fromEmail, $fromName] = $this->parseFrom($fromRaw);

        $email = new ImportedEmails();
        $email->household_id = $householdId;
        $email->user_id = $userId;
        $email->message_id = $messageId;
        $email->from_email = $fromEmail;
        $email->from_name = $fromName;
        $email->subject = isset($ov->subject) ? imap_utf8($ov->subject) : '(no subject)';
        $email->body_text = $bodyText;
        $email->body_html = $bodyHtml;
        $email->received_at = isset($ov->udate) ? (int)$ov->udate : time();
        $email->has_attachments = (bool)($structure->ifsubtype ?? false)
            && strtolower($structure->subtype ?? '') === 'mixed';
        $email->status = ImportedEmails::STATUS_NEW;

        if (!$email->save()) {
            Yii::error('[EmailImport] Cannot save email: ' . json_encode($email->errors), __METHOD__);
            return false;
        }

        $this->markMessageSeen($conn, $uid);
        return true;
    }

    protected function imapOpenFlags(): int
    {
        return $this->markSeenEnabled() ? 0 : OP_READONLY;
    }

    protected function markMessageSeen($conn, int $uid): void
    {
        if ($this->markSeenEnabled()) imap_setflag_full($conn, (string)$uid, '\\Seen', ST_UID);
    }

    private function markSeenEnabled(): bool
    {
        return filter_var(Yii::$app->params['emailImportMarkSeen'] ?? !YII_ENV_DEV, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Run parser on all STATUS_NEW emails for the household.
     * Returns number of drafts created.
     */
    public function processPending(int $householdId): int
    {
        $emails = ImportedEmails::find()
            ->household($householdId)
            ->pending()
            ->all();

        $created = 0;
        foreach ($emails as $email) {
            $created += (int)$this->processEmail($email);
        }
        return $created;
    }

    private function processEmail(ImportedEmails $email): bool
    {
        $email->status = ImportedEmails::STATUS_PROCESSING;
        $email->save(false);

        $parser = $this->selectParser($email);
        if (!$parser) {
            $email->status = ImportedEmails::STATUS_IGNORED;
            $email->save(false);
            return false;
        }

        try {
            $data = $parser->parse($email);
        } catch (\Throwable $e) {
            $email->status = ImportedEmails::STATUS_ERROR;
            $email->error_message = $e->getMessage();
            $email->save(false);
            return false;
        }

        $draft = new ImportedTransactions();
        $draft->household_id = $email->household_id;
        $draft->imported_email_id = $email->id;
        $draft->transaction_type = $data['type'] ?? Transactions::TYPE_EXPENSE;
        $draft->transaction_date = $data['date'];
        $draft->amount = $data['amount'];
        $draft->currency = $data['currency'] ?? 'EUR';
        $draft->description = $data['description'];
        $draft->merchant = $data['merchant'];
        $draft->raw_extract = $data['raw_extract'];
        $draft->status = ImportedTransactions::STATUS_TO_REVIEW;

        if (!$draft->save()) {
            $email->status = ImportedEmails::STATUS_ERROR;
            $email->error_message = json_encode($draft->errors);
            $email->save(false);
            return false;
        }

        // Duplicate detection: probable duplicates are flagged (never auto-discarded)
        // and skip categorization/notification — the user decides from the queue.
        if ($this->detectDuplicate($draft)) {
            $email->status = ImportedEmails::STATUS_PARSED;
            $email->save(false);
            return true;
        }

        // History-based suggestion: same merchant was confirmed before → reuse category
        if ($draft->category_id === null && $draft->merchant) {
            $history = $this->suggestFromHistory($email->household_id, $draft->merchant, $draft->transaction_type);
            if ($history) {
                $draft->category_id    = $history['category_id'];
                $draft->subcategory_id = $history['subcategory_id'];
                $draft->save(false);
            }
        }

        // LLM fallback: suggest category when regex parser left it empty
        if ($draft->category_id === null && LlmClassifier::isEnabled()) {
            $cats   = $this->buildCategoriesForLlm($email->household_id);
            $raw = json_decode((string)$draft->raw_extract, true);
            $typeIsKnown = in_array($raw['transaction_type_source'] ?? '', ['explicit', 'llm'], true);
            if ($typeIsKnown) {
                $cats = array_values(array_filter($cats, static function (array $category) use ($draft): bool {
                    return in_array($category['type'], [$draft->transaction_type, BudgetCategories::TYPE_BOTH], true);
                }));
            }
            $result = LlmClassifier::classify($draft, $cats);
            if ($result !== null && (!$typeIsKnown || $result->transactionType === $draft->transaction_type)) {
                $draft->category_id    = $result->categoryId;
                $draft->subcategory_id = $result->subcategoryId;
                if ($result->transactionType !== $draft->transaction_type) {
                    $draft->transaction_type = $result->transactionType;
                }
                $draft->save(false);
                Yii::info(
                    sprintf('[LlmClassifier] draft #%d → cat=%s sub=%s conf=%.2f reason=%s',
                        $draft->id, $result->categoryId ?? 'null', $result->subcategoryId ?? 'null',
                        $result->confidence, $result->reason),
                    __METHOD__
                );
            }
        }

        $email->status = ImportedEmails::STATUS_PARSED;
        $email->save(false);

        $this->notifyTelegramUsers($draft);

        return true;
    }

    private function notifyTelegramUsers(ImportedTransactions $draft): void
    {
        $email = ImportedEmails::findOne($draft->imported_email_id);
        if ($email === null || $email->user_id === null) {
            return;
        }

        $user = Users::findOne($email->user_id);
        if ($user !== null) {
            TelegramNotifier::notifyNewDraft($draft, $user);
        }
    }

    /**
     * Confirm a draft: create the real transaction, link it, update statuses.
     */
    public function confirmTransaction(ImportedTransactions $draft, array $data, int $userId): bool
    {
        if (!$this->canReconcile($draft, $userId)) {
            return false;
        }
        foreach (['transaction_type', 'transaction_date', 'amount', 'category_id', 'subcategory_id', 'description'] as $attribute) {
            if (isset($data[$attribute]) && !is_scalar($data[$attribute])) {
                return false;
            }
        }
        $tx = new Transactions();
        $tx->household_id = $draft->household_id;
        $tx->type = ($data['transaction_type'] ?? '') ?: $draft->transaction_type;
        $tx->transaction_date = ($data['transaction_date'] ?? '') ?: $draft->transaction_date;
        $tx->amount = ($data['amount'] ?? '') !== '' ? $data['amount'] : $draft->amount;
        $tx->category_id = ($data['category_id'] ?? '') ?: $draft->category_id;
        $tx->subcategory_id = ($data['subcategory_id'] ?? '') ?: ($draft->subcategory_id ?: null);
        $tx->description = ($data['description'] ?? '') ?: $draft->description;
        $tx->source = Transactions::SOURCE_EMAIL_IMPORT;
        $tx->created_by = $userId;

        $category = BudgetCategories::findOne(['id' => $tx->category_id, 'household_id' => $draft->household_id]);
        if ($category === null || $category->parent_id !== null || !in_array($category->type, [$tx->type, BudgetCategories::TYPE_BOTH], true)) {
            return false;
        }
        if ($tx->subcategory_id && !BudgetCategories::find()->where([
            'id' => $tx->subcategory_id, 'household_id' => $draft->household_id, 'parent_id' => $tx->category_id,
        ])->exists()) {
            return false;
        }
        $dbTransaction = Yii::$app->db->beginTransaction();
        try {
            if (!$tx->save() || !$this->claimDraft($draft, (int)$tx->id, $userId, ImportedTransactions::STATUS_CONFIRMED)) {
                $dbTransaction->rollBack();
                return false;
            }
            $dbTransaction->commit();
            $draft->refresh();
            return true;
        } catch (\Throwable $e) {
            $dbTransaction->rollBack();
            Yii::error('[EmailImport] confirmation failed for draft #' . (int)$draft->id, __METHOD__);
            return false;
        }
    }

    public function linkTransaction(ImportedTransactions $draft, Transactions $movement, int $userId): bool
    {
        if (!$this->canReconcile($draft, $userId) || $movement->isNewRecord
            || (int)$movement->household_id !== (int)$draft->household_id
            || $draft->amount === null
            || bccomp((string)$movement->amount, (string)$draft->amount, 2) !== 0
            || $movement->household->currency !== $draft->currency) {
            return false;
        }
        $dbTransaction = Yii::$app->db->beginTransaction();
        try {
            // Lock and recheck the current movement before claiming a pending draft.
            $current = Yii::$app->db->createCommand(
                'SELECT [[type]] FROM {{%transactions}} WHERE [[id]] = :id AND [[household_id]] = :household AND [[amount]] = :amount AND [[merged_into_id]] IS NULL FOR UPDATE',
                [':id' => $movement->id, ':household' => $draft->household_id, ':amount' => $draft->amount]
            )->queryScalar();
            // The movement direction was chosen by the user: the email takes it on.
            if (!$current || !$this->claimDraft($draft, (int)$movement->id, $userId, ImportedTransactions::STATUS_LINKED, (string)$current)) {
                $dbTransaction->rollBack();
                return false;
            }
            $dbTransaction->commit();
            $draft->refresh();
            Yii::info(sprintf('[EmailImport] user #%d linked draft #%d to movement #%d', $userId, $draft->id, $movement->id), __METHOD__);
            return true;
        } catch (\Throwable $e) {
            $dbTransaction->rollBack();
            Yii::error('[EmailImport] linking failed for draft #' . (int)$draft->id, __METHOD__);
            return false;
        }
    }

    public function unlinkTransaction(ImportedTransactions $draft, int $userId): bool
    {
        if ($draft->isNewRecord || $draft->status !== ImportedTransactions::STATUS_LINKED
            || !Users::find()->where(['id' => $userId, 'household_id' => $draft->household_id, 'is_active' => 1])->exists()) {
            return false;
        }
        $changed = ImportedTransactions::updateAll([
            'transaction_id' => null, 'status' => ImportedTransactions::STATUS_TO_REVIEW,
            'confirmed_by' => null, 'confirmed_at' => null, 'updated_at' => time(),
        ], ['id' => $draft->id, 'household_id' => $draft->household_id, 'status' => ImportedTransactions::STATUS_LINKED, 'transaction_id' => $draft->transaction_id]);
        if ($changed === 1) {
            $draft->refresh();
            Yii::info(sprintf('[EmailImport] user #%d unlinked draft #%d', $userId, $draft->id), __METHOD__);
        }
        return $changed === 1;
    }

    private function canReconcile(ImportedTransactions $draft, int $userId): bool
    {
        return !$draft->isNewRecord && $draft->transaction_id === null
            && in_array($draft->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)
            && $draft->importedEmail !== null && $draft->importedEmail->status === ImportedEmails::STATUS_PARSED
            && (int)$draft->importedEmail->household_id === (int)$draft->household_id
            && Users::find()->where(['id' => $userId, 'household_id' => $draft->household_id, 'is_active' => 1])->exists();
    }

    private function claimDraft(ImportedTransactions $draft, int $movementId, int $userId, string $status, ?string $type = null): bool
    {
        return ImportedTransactions::updateAll([
            'transaction_id' => $movementId, 'status' => $status, 'transaction_type' => $type ?? $draft->transaction_type,
            'confirmed_by' => $userId, 'confirmed_at' => time(), 'updated_at' => time(),
        ], [
            'id' => $draft->id, 'household_id' => $draft->household_id, 'transaction_id' => null,
            'status' => [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE],
            'amount' => $draft->amount, 'transaction_type' => $draft->transaction_type,
        ]) === 1;
    }

    public function rejectTransaction(ImportedTransactions $draft): bool
    {
        return ImportedTransactions::updateAll(['status' => ImportedTransactions::STATUS_REJECTED, 'updated_at' => time()], [
            'id' => $draft->id, 'household_id' => $draft->household_id, 'transaction_id' => null,
            'status' => [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE],
        ]) === 1;
    }

    private function selectParser(ImportedEmails $email): ?EmailParserInterface
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($email)) {
                return $parser;
            }
        }
        return null;
    }

    private function extractBody($conn, int $uid, $structure): array
    {
        $text = '';
        $html = '';
        $pdfTexts = [];

        if (!isset($structure->parts)) {
            $body = imap_fetchbody($conn, $uid, '1', FT_UID | FT_PEEK);
            $body = $this->decodePart($body, $structure->encoding ?? 0);
            $body = $this->normalizeTextPart($body, $structure);
            if (isset($structure->subtype) && strtolower($structure->subtype) === 'html') {
                $html = $body;
            } else {
                $text = $body;
            }
        } else {
            $this->walkParts($conn, $uid, $structure->parts, '', $text, $html, $pdfTexts);
        }

        if (!empty($pdfTexts)) {
            $text = ($text ? rtrim($text) . "\n\n" : '') . implode("\n\n", $pdfTexts);
        }

        return [$text ?: null, $html ?: null];
    }

    /**
     * Recursively walk MIME parts to extract text/html bodies and PDF attachments.
     *
     * @param array<int, object> $parts
     * @param array<int, string> $pdfTexts
     */
    private function walkParts($conn, int $uid, array $parts, string $prefix, string &$text, string &$html, array &$pdfTexts): void
    {
        foreach ($parts as $i => $part) {
            $partNum = $prefix !== '' ? $prefix . '.' . ($i + 1) : (string)($i + 1);
            $type    = (int)($part->type ?? 0);
            $subtype = strtolower($part->subtype ?? '');

            // Recurse into multipart
            if ($type === 1 && isset($part->parts)) {
                $this->walkParts($conn, $uid, $part->parts, $partNum, $text, $html, $pdfTexts);
                continue;
            }

            $rawBody = imap_fetchbody($conn, $uid, $partNum, FT_UID | FT_PEEK);
            $decoded = $this->decodePart($rawBody, $part->encoding ?? 0);

            // text/plain or text/html
            if ($type === 0) {
                $decoded = $this->normalizeTextPart($decoded, $part);
                if ($subtype === 'html') {
                    $html = $decoded;
                } elseif ($subtype === 'plain' || $text === '') {
                    $text = $decoded;
                }
                continue;
            }

            // PDF attachment: application/pdf, or octet-stream with .pdf filename
            $filename = $this->getPartFilename($part);
            $isPdf = $subtype === 'pdf'
                || ($type === 3 && str_contains(strtolower($part->subtype ?? ''), 'pdf'))
                || str_ends_with(strtolower($filename), '.pdf');
            if ($isPdf) {
                $extracted = PdfExtractor::extract($decoded);
                if ($extracted !== '') {
                    $pdfTexts[] = "[PDF: {$filename}]\n" . $extracted;
                } else {
                    Yii::warning("[EmailImport] PDF not extractable (image-based or empty): {$filename}", __METHOD__);
                    $pdfTexts[] = "[PDF: {$filename}] (contenuto non estraibile)";
                }
            }
        }
    }

    private function getPartFilename(object $part): string
    {
        if (!empty($part->dparameters)) {
            foreach ($part->dparameters as $param) {
                if (strtolower($param->attribute) === 'filename') {
                    return imap_utf8($param->value);
                }
            }
        }
        if (!empty($part->parameters)) {
            foreach ($part->parameters as $param) {
                if (strtolower($param->attribute) === 'name') {
                    return imap_utf8($param->value);
                }
            }
        }
        return 'attachment.pdf';
    }

    private function decodePart(string $body, int $encoding): string
    {
        return match ($encoding) {
            3 => base64_decode($body),               // ENCBASE64
            4 => quoted_printable_decode($body),     // ENCQUOTEDPRINTABLE
            default => $body,
        };
    }

    private function normalizeTextPart(string $body, object $part): string
    {
        if ($body === '') {
            return '';
        }

        if (mb_check_encoding($body, 'UTF-8')) {
            return $body;
        }

        $charset = $this->getPartCharset($part)
            ?? mb_detect_encoding($body, ['UTF-8', 'Windows-1252', 'ISO-8859-15', 'ISO-8859-1'], true)
            ?: 'Windows-1252';

        $charset = $this->normalizeCharsetName($charset);
        $converted = @mb_convert_encoding($body, 'UTF-8', $charset);
        if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        $converted = @iconv($charset, 'UTF-8//IGNORE', $body);
        if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        return mb_convert_encoding($body, 'UTF-8', 'Windows-1252');
    }

    private function getPartCharset(object $part): ?string
    {
        foreach (['parameters', 'dparameters'] as $property) {
            if (empty($part->{$property}) || !is_iterable($part->{$property})) {
                continue;
            }

            foreach ($part->{$property} as $param) {
                if (isset($param->attribute) && strtolower((string)$param->attribute) === 'charset') {
                    $value = trim((string)($param->value ?? ''));
                    return $value !== '' ? $value : null;
                }
            }
        }

        return null;
    }

    private function normalizeCharsetName(string $charset): string
    {
        $charset = trim($charset, " \t\n\r\0\x0B\"'");
        $lower = strtolower($charset);

        return match ($lower) {
            'latin1', 'latin-1', 'iso8859-1' => 'ISO-8859-1',
            'iso8859-15' => 'ISO-8859-15',
            'cp1252', 'windows1252', 'win-1252' => 'Windows-1252',
            'utf8' => 'UTF-8',
            default => $charset !== '' ? $charset : 'Windows-1252',
        };
    }

    private function parseFrom(string $from): array
    {
        // "Name <email@domain>" or just "email@domain"
        if (preg_match('/^(.+?)\s*<([^>]+)>/', $from, $m)) {
            return [trim($m[2]), trim($m[1], ' "\'')];
        }
        return [trim($from), ''];
    }

    /**
     * Flag the draft as duplicate when a probable twin exists.
     * Public so it can be re-run on existing drafts (console/manual checks).
     * Never discards: only sets STATUS_DUPLICATE, the user decides.
     */
    public function detectDuplicate(ImportedTransactions $draft): bool
    {
        if ($draft->isNewRecord || $draft->transaction_id !== null
            || !in_array($draft->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)) {
            return false;
        }
        $existing = $this->findDuplicateOf($draft);
        if ($existing === null) {
            if ($draft->amount === null || !$draft->transaction_date || !Transactions::find()->where([
                'household_id' => $draft->household_id, 'type' => $draft->transaction_type, 'amount' => $draft->amount,
            ])->andWhere(['between', 'transaction_date',
                date('Y-m-d', strtotime($draft->transaction_date . ' -35 days')),
                date('Y-m-d', strtotime($draft->transaction_date . ' +35 days')),
            ])->exists()) {
                return false;
            }
        }
        $changed = ImportedTransactions::updateAll(['status' => ImportedTransactions::STATUS_DUPLICATE, 'updated_at' => time()], [
            'id' => $draft->id, 'household_id' => $draft->household_id, 'transaction_id' => null,
            'status' => [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE],
        ]);
        if ($changed !== 1) {
            return false;
        }
        $draft->refresh();
        Yii::info(sprintf('[EmailImport] draft #%d flagged as possible duplicate', $draft->id), __METHOD__);
        return true;
    }

    /**
     * Strong match: same invoice number (from raw_extract).
     * Weak match: same amount with transaction_date within ±35 days.
     * Only drafts still relevant (to_review/confirmed) count as originals.
     */
    private function findDuplicateOf(ImportedTransactions $draft): ?ImportedTransactions
    {
        $base = ImportedTransactions::find()
            ->where(['household_id' => $draft->household_id])
            ->andWhere(['transaction_type' => $draft->transaction_type])
            ->andWhere(['status' => [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_CONFIRMED]])
            ->andWhere(['<>', 'id', (int)$draft->id]);

        $raw = json_decode((string)$draft->raw_extract, true);
        $invoice = is_array($raw) ? (string)($raw['invoice_num'] ?? '') : '';
        if ($invoice !== '') {
            $hit = (clone $base)
                ->andWhere(['like', 'raw_extract', '"invoice_num":"' . $invoice . '"'])
                ->orderBy(['id' => SORT_ASC])
                ->one();
            if ($hit !== null) {
                return $hit;
            }
        }

        if ($draft->amount !== null && $draft->transaction_date) {
            $from = date('Y-m-d', strtotime($draft->transaction_date . ' -35 days'));
            $to   = date('Y-m-d', strtotime($draft->transaction_date . ' +35 days'));
            $hit = (clone $base)
                ->andWhere(['amount' => $draft->amount])
                ->andWhere(['between', 'transaction_date', $from, $to])
                ->orderBy(['id' => SORT_ASC])
                ->one();
            if ($hit !== null) {
                return $hit;
            }
        }

        return null;
    }

    /**
     * Look up past confirmed drafts for the same merchant and return the most common
     * category/subcategory/transaction_type combo. Returns null if no history found.
     *
     * @return array{category_id:int,subcategory_id:int|null,transaction_type:string}|null
     */
    private function suggestFromHistory(int $householdId, string $merchant, string $transactionType): ?array
    {
        $row = ImportedTransactions::find()
            ->select(['category_id', 'subcategory_id', 'transaction_type', 'COUNT(*) AS cnt'])
            ->where([
                'household_id' => $householdId,
                'status'       => ImportedTransactions::STATUS_CONFIRMED,
                'transaction_type' => $transactionType,
                'LOWER(merchant)' => strtolower(trim($merchant)),
            ])
            ->andWhere(['IS NOT', 'category_id', null])
            ->groupBy(['category_id', 'subcategory_id', 'transaction_type'])
            ->orderBy(['cnt' => SORT_DESC])
            ->limit(1)
            ->asArray()
            ->one();

        if (!$row) {
            return null;
        }

        return [
            'category_id'      => (int)$row['category_id'],
            'subcategory_id'   => $row['subcategory_id'] !== null ? (int)$row['subcategory_id'] : null,
            'transaction_type' => $row['transaction_type'],
        ];
    }

    /**
     * Build a flat categories list for the LLM classifier.
     * Each entry: ['id', 'name', 'type', 'subcategories' => [['id', 'name'], ...]]
     *
     * @return array<int, array{id: int, name: string, type: string, subcategories: array<int, array{id: int, name: string}>}>
     */
    private function buildCategoriesForLlm(int $householdId): array
    {
        $parents = BudgetCategories::find()
            ->select(['id', 'name', 'type'])
            ->where(['household_id' => $householdId, 'parent_id' => null, 'is_active' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        $subs = BudgetCategories::find()
            ->select(['id', 'parent_id', 'name'])
            ->where(['household_id' => $householdId, 'is_active' => 1])
            ->andWhere(['is not', 'parent_id', null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        $subMap = [];
        foreach ($subs as $sub) {
            $subMap[(int)$sub['parent_id']][] = ['id' => (int)$sub['id'], 'name' => $sub['name']];
        }

        $result = [];
        foreach ($parents as $p) {
            $result[] = [
                'id'            => (int)$p['id'],
                'name'          => $p['name'],
                'type'          => $p['type'],
                'subcategories' => $subMap[(int)$p['id']] ?? [],
            ];
        }
        return $result;
    }
}
