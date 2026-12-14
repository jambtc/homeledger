<?php

namespace app\components;

use app\models\Users;
use Yii;

class TelegramBot
{
    private const API_BASE = 'https://api.telegram.org/bot';
    private const TIMEOUT  = 10;

    public static function sendMessage(string $botToken, $chatId, string $text): bool
    {
        if ($botToken === '' || (string)$chatId === '') {
            return false;
        }

        $data = self::request($botToken, 'sendMessage', [
            'chat_id' => (string)$chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ]);

        return ($data['ok'] ?? false) === true;
    }

    public static function verifyBot(string $botToken): array
    {
        $data = self::request($botToken, 'getMe');
        if (($data['ok'] ?? false) !== true) {
            return [
                'ok' => false,
                'bot_id' => null,
                'username' => null,
                'first_name' => null,
                'error' => (string)($data['description'] ?? $data['error'] ?? 'telegram_request_failed'),
            ];
        }

        $result = is_array($data['result'] ?? null) ? $data['result'] : [];
        return [
            'ok' => true,
            'bot_id' => isset($result['id']) ? (int)$result['id'] : null,
            'username' => isset($result['username']) ? (string)$result['username'] : null,
            'first_name' => isset($result['first_name']) ? (string)$result['first_name'] : null,
            'error' => null,
        ];
    }

    public static function buildDeepLink(string $botUsername, int $userId): array
    {
        $payload = self::generateStartPayload($userId);
        return [
            'payload' => $payload,
            'token_hash' => hash('sha256', $payload),
            'deep_link' => 'https://t.me/' . rawurlencode(ltrim($botUsername, '@')) . '?start=' . rawurlencode($payload),
        ];
    }

    public static function findChatForTokenHash(string $botToken, string $expectedHash): array
    {
        $data = self::request($botToken, 'getUpdates', ['limit' => 100, 'offset' => 0]);
        if (($data['ok'] ?? false) !== true) {
            return [
                'found' => false,
                'chat_id' => null,
                'chat_type' => null,
                'chat_title' => null,
                'update_id' => null,
                'error' => (string)($data['description'] ?? $data['error'] ?? 'telegram_request_failed'),
            ];
        }

        $updates = is_array($data['result'] ?? null) ? $data['result'] : [];
        $match = self::findMatchingStartCommand($updates, $expectedHash);
        if ($match === null) {
            return [
                'found' => false,
                'chat_id' => null,
                'chat_type' => null,
                'chat_title' => null,
                'update_id' => null,
                'error' => null,
            ];
        }

        return $match + ['found' => true, 'error' => null];
    }

    public static function isConfigured(Users $user): bool
    {
        return !empty($user->telegram_bot_token) && !empty($user->telegram_chat_id);
    }

    private static function request(string $botToken, string $method, array $payload = []): array
    {
        $botToken = trim($botToken);
        if ($botToken === '') {
            return ['ok' => false, 'error' => 'token_empty'];
        }

        $ch = curl_init(self::API_BASE . $botToken . '/' . $method);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::TIMEOUT,
        ]);

        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            Yii::warning('TelegramBot curl error: ' . $err, 'telegram');
            return ['ok' => false, 'error' => 'curl_error'];
        }

        $data = json_decode((string)$body, true);
        return is_array($data) ? $data : ['ok' => false, 'error' => 'invalid_json'];
    }

    private static function generateStartPayload(int $userId): string
    {
        return 'tb_u' . max(1, $userId) . '_hl_' . bin2hex(random_bytes(10));
    }

    private static function extractStartPayload(?string $text): ?string
    {
        $value = trim((string)$text);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\/start(?:@\w+)?(?:\s+([A-Za-z0-9_-]{4,}))?$/', $value, $matches) !== 1) {
            return null;
        }
        $payload = trim((string)($matches[1] ?? ''));
        return $payload !== '' ? $payload : null;
    }

    private static function findMatchingStartCommand(array $updates, string $expectedHash): ?array
    {
        for ($i = count($updates) - 1; $i >= 0; $i--) {
            $update = is_array($updates[$i]) ? $updates[$i] : [];
            $message = self::extractMessageContainer($update);
            if ($message === null) {
                continue;
            }

            $payload = self::extractStartPayload(isset($message['text']) ? (string)$message['text'] : null);
            if ($payload === null || !hash_equals($expectedHash, hash('sha256', $payload))) {
                continue;
            }

            $chat = isset($message['chat']) && is_array($message['chat']) ? $message['chat'] : [];
            $chatTitle = trim((string)($chat['title'] ?? $chat['username'] ?? $chat['first_name'] ?? ''));

            return [
                'chat_id' => isset($chat['id']) ? (string)$chat['id'] : '',
                'chat_type' => isset($chat['type']) ? (string)$chat['type'] : null,
                'chat_title' => $chatTitle !== '' ? $chatTitle : null,
                'update_id' => isset($update['update_id']) ? (int)$update['update_id'] : null,
            ];
        }

        return null;
    }

    private static function extractMessageContainer(array $update): ?array
    {
        foreach (['message', 'edited_message', 'channel_post'] as $key) {
            if (isset($update[$key]) && is_array($update[$key])) {
                return $update[$key];
            }
        }
        return null;
    }
}
