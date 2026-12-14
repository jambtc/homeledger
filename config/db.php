<?php

$secretsFile = __DIR__ . '/secrets.php';
$secrets = require (is_file($secretsFile) ? $secretsFile : __DIR__ . '/secrets.example.php');

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if ($key === '' || getenv($key) !== false || array_key_exists($key, $_ENV)) {
            continue;
        }

        $value = trim($value);
        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last = $value[$length - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $_ENV[$key] = $value;
        putenv($key . '=' . $value);
    }
}

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }
}

$isDocker = file_exists('/.dockerenv') || env('DOCKERCONTAINER', false);
$dbHost = env('DB_HOST', $isDocker ? 'db' : 'localhost');
$dbPort = env('DB_PORT', '3306');
$dbName = env('DB_NAME', 'homeledger');
$dsn = env('DB_DSN', "mysql:host={$dbHost};port={$dbPort};dbname={$dbName}");

return [
    'class' => 'yii\\db\\Connection',
    'dsn' => $dsn,
    'username' => env('DB_USER', $secrets['db_username'] ?? ''),
    'password' => env('DB_PASSWORD', $secrets['db_password'] ?? ''),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
];
