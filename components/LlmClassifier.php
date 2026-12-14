<?php

declare(strict_types=1);

namespace app\components;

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
    private const ENDPOINT = 'http://ollama:11434/api/chat';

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
        $response = self::callOllama($model, $payload, $timeout);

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
            $raw = $email->body_text ?: strip_tags((string)($email->body_html ?? ''));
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

    private static function callOllama(string $model, string $userContent, int $timeoutMs): ?string
    {
        $body = json_encode([
            'model'  => $model,
            'stream' => false,
            'messages' => [
                ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                ['role' => 'user',   'content' => $userContent],
            ],
        ]);

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => $timeoutMs,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        ]);

        $raw   = curl_exec($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($errno || $raw === false) {
            Yii::warning('[LlmClassifier] curl error ' . $errno, __METHOD__);
            return null;
        }

        $resp = json_decode((string)$raw, true);
        $content = $resp['message']['content'] ?? null;

        if (!is_string($content)) {
            Yii::warning('[LlmClassifier] unexpected response shape', __METHOD__);
            return null;
        }

        Yii::debug('[LlmClassifier] raw response: ' . $content, __METHOD__);
        return $content;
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

        // Build lookup of valid IDs
        $validCatIds = [];
        $validSubIds = [];
        foreach ($categories as $cat) {
            if (!in_array($cat['type'], [$type, 'both'], true)) {
                continue;
            }
            $validCatIds[$cat['id']] = true;
            foreach ($cat['subcategories'] ?? [] as $sub) {
                $validSubIds[$sub['id']] = true;
            }
        }

        $catId = isset($data['category_id']) && isset($validCatIds[(int)$data['category_id']])
            ? (int)$data['category_id']
            : null;

        $subId = isset($data['subcategory_id']) && isset($validSubIds[(int)$data['subcategory_id']])
            ? (int)$data['subcategory_id']
            : null;

        return new LlmClassification(
            categoryId:      $catId,
            subcategoryId:   $subId,
            transactionType: $type,
            confidence:      $confidence,
            reason:          mb_substr((string)($data['reason'] ?? ''), 0, 80),
        );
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
