<?php

declare(strict_types=1);

namespace app\components;

use Yii;

/** Single entry point for the calls to Ollama, local or on another private host. */
final class OllamaClient
{
    public const DEFAULT_ENDPOINT = 'http://ollama:11434/api/chat';

    /** Enough for every expected answer; a model that never closes its JSON stops here. */
    private const MAX_TOKENS = 300;

    /** Null when the configured address is not a plain HTTP(S) URL: the import then goes on without AI. */
    public static function endpoint(): ?string
    {
        $endpoint = trim((string)getenv('HL_LLM_ENDPOINT')) ?: self::DEFAULT_ENDPOINT;

        return preg_match('#^https?://[^\s/]+/#i', $endpoint) === 1 ? $endpoint : null;
    }

    /**
     * `think` is off because a reasoning model would spend the token budget before answering;
     * the other models ignore it.
     *
     * @param array<string, mixed>|string $format 'json' or the JSON schema the answer must follow
     * @return array<string, mixed>
     */
    public static function request(string $model, string $system, string $user, array|string $format): array
    {
        return [
            'model' => $model,
            'stream' => false,
            'think' => false,
            'format' => $format,
            'options' => ['temperature' => 0, 'num_predict' => self::MAX_TOKENS],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];
    }

    /**
     * @param array<string, mixed>|string $format
     * @return string|null the raw answer, null on any error
     */
    public static function chat(string $model, string $system, string $user, int $timeoutMs, array|string $format): ?string
    {
        $endpoint = self::endpoint();
        if ($endpoint === null) {
            Yii::warning('[OllamaClient] HL_LLM_ENDPOINT is not a valid HTTP address', __METHOD__);
            return null;
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(self::request($model, $system, $user, $format), JSON_INVALID_UTF8_SUBSTITUTE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => $timeoutMs,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        ]);
        $raw   = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($errno || $raw === false) {
            Yii::warning('[OllamaClient] curl error ' . $errno, __METHOD__);
            return null;
        }

        $content = json_decode((string)$raw, true)['message']['content'] ?? null;
        if (!is_string($content)) {
            Yii::warning('[OllamaClient] unexpected response, HTTP ' . $status, __METHOD__);
            return null;
        }

        return trim($content);
    }
}
