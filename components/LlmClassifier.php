<?php

declare(strict_types=1);

namespace app\components;

use app\components\parsers\EmailHtml;
use app\models\ImportedTransactions;
use Yii;

class LlmClassification
{
    public function __construct(
        public readonly ?int   $categoryId,
        public readonly ?int   $subcategoryId,
        public readonly string $transactionType,
        public readonly float  $confidence,
        public readonly string $reason,
    ) {}
}

class LlmClassifier
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
You are a personal finance transaction classifier.
Given email metadata and a list of available categories (with IDs), classify the transaction.
Return ONLY valid JSON, no markdown, no explanation outside JSON:
{
  "transaction_type": "income|expense",
  "category_id": <integer from the provided list or null>,
  "subcategory_id": <integer from the provided list or null>,
  "confidence": <float 0.0-1.0>,
  "reason": "<max 80 chars>"
}
If you cannot classify with confidence >= 0.5, return confidence < 0.5 and null IDs.
PROMPT;

    /**
     * @param array<int, array{id: int, name: string, type: string, subcategories?: array<int, array{id: int, name: string}>}> $categories
     */
    public static function classify(ImportedTransactions $draft, array $categories): ?LlmClassification
    {
        if (!self::isEnabled()) {
            return null;
        }

        $model   = getenv('HL_LLM_MODEL') ?: 'gemma3:4b';
        $timeout = (int)(getenv('HL_LLM_TIMEOUT_MS') ?: 30000);

        $payload = self::buildPayload($draft, $categories);
        $response = OllamaClient::chat($model, self::SYSTEM_PROMPT, $payload, $timeout, 'json');

        if ($response === null) {
            return null;
        }

        return self::parseResponse($response, $categories);
    }

    public static function isEnabled(): bool
    {
        return (bool)(int)getenv('HL_LLM_ENABLED')
            && (bool)(int)getenv('HL_LLM_CLASSIFY_ENABLED');
    }

    private static function buildPayload(ImportedTransactions $draft, array $categories): string
    {
        $email = $draft->importedEmail;

        $fromDomain = '';
        if ($email && $email->from_email) {
            $parts = explode('@', $email->from_email, 2);
            $fromDomain = $parts[1] ?? '';
        }

        $bodyPreview = '';
        if ($email) {
            $raw = $email->body_text ?: EmailHtml::toText((string)($email->body_html ?? ''));
            $raw = preg_replace('/\s+/', ' ', $raw) ?? '';
            $raw = self::maskSensitive($raw);
            $bodyPreview = mb_substr($raw, 0, 400);
        }

        $catList = [];
        foreach ($categories as $cat) {
            $entry = ['id' => $cat['id'], 'name' => $cat['name'], 'type' => $cat['type']];
            $catList[] = $entry;
            foreach ($cat['subcategories'] ?? [] as $sub) {
                $catList[] = ['id' => $sub['id'], 'name' => $sub['name'], 'type' => $cat['type'], 'parent_id' => $cat['id']];
            }
        }

        return json_encode([
            'subject'      => $email ? self::maskSensitive((string)$email->subject) : '',
            'from_domain'  => $fromDomain,
            'merchant'     => (string)($draft->merchant ?? ''),
            'amount'       => (float)$draft->amount,
            'currency'     => $draft->currency ?? 'EUR',
            'body_preview' => $bodyPreview,
            'categories'   => $catList,
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function parseResponse(string $content, array $categories): ?LlmClassification
    {
        // Strip markdown code fences if model added them
        $json = preg_replace('/^```[a-z]*\n?|\n?```$/s', '', trim($content));
        $data = json_decode((string)$json, true);

        if (!is_array($data)) {
            Yii::warning('[LlmClassifier] JSON parse failed: ' . $content, __METHOD__);
            return null;
        }

        $confidence = (float)($data['confidence'] ?? 0.0);
        $threshold  = (float)(getenv('HL_LLM_CONFIDENCE_THRESHOLD') ?: 0.60);

        if ($confidence < $threshold) {
            return null;
        }

        if (!in_array($data['transaction_type'] ?? '', ['income', 'expense'], true)) {
            return null;
        }
        $type = $data['transaction_type'];

        // Macro area of every usable category; null for the macro areas themselves.
        $parents = [];
        foreach ($categories as $cat) {
            if (!in_array($cat['type'], [$type, 'both'], true)) {
                continue;
            }
            $parents[(int)$cat['id']] = null;
            foreach ($cat['subcategories'] ?? [] as $sub) {
                $parents[(int)$sub['id']] = (int)$cat['id'];
            }
        }
        [$catId, $subId] = self::resolveCategory([$data['category_id'] ?? null, $data['subcategory_id'] ?? null], $parents);

        return new LlmClassification(
            categoryId:      $catId,
            subcategoryId:   $subId,
            transactionType: $type,
            confidence:      $confidence,
            reason:          mb_substr((string)($data['reason'] ?? ''), 0, 80),
        );
    }

    /**
     * The model often picks the right category but swaps the two fields: each ID tells by itself
     * whether it is a macro area, so the pair is rebuilt and always belongs together.
     *
     * @param array<int, mixed> $ids
     * @param array<int, int|null> $parents
     * @return array{0: int|null, 1: int|null} macro area and subcategory
     */
    private static function resolveCategory(array $ids, array $parents): array
    {
        $macros = [];
        $subs = [];
        foreach ($ids as $id) {
            if (!is_numeric($id) || !array_key_exists((int)$id, $parents)) {
                continue;
            }
            $parents[(int)$id] === null ? $macros[(int)$id] = true : $subs[(int)$id] = true;
        }
        if (count($macros) > 1 || count($subs) > 1) {
            return [null, null];
        }

        $sub = array_key_first($subs);
        $macro = array_key_first($macros) ?? ($sub === null ? null : $parents[$sub]);

        return [$macro, $sub !== null && $parents[$sub] === $macro ? $sub : null];
    }

    private static function maskSensitive(string $text): string
    {
        // IBAN
        $text = preg_replace('/\b[A-Z]{2}\d{2}[A-Z0-9]{4,30}\b/', 'IBAN-***', $text) ?? $text;
        // Card numbers (13-19 digits, optionally separated by spaces/dashes)
        $text = preg_replace('/\b(?:\d[ \-]?){13,19}\b/', 'CARD-***', $text) ?? $text;
        // Italian codice fiscale (16 alphanumeric)
        $text = preg_replace('/\b[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z]\b/i', 'CF-***', $text) ?? $text;
        return $text;
    }
}
