<?php

declare(strict_types=1);

$config = require __DIR__ . '/web.php';
$isDocker = file_exists('/.dockerenv') || env('DOCKERCONTAINER', false);
$dsn = (string)($config['components']['db']['dsn'] ?? '');
$host = '127.0.0.1';
$port = '3306';
$dbName = 'homeledger';

if (preg_match('/host=([^;]+)/', $dsn, $hostMatch) === 1) {
    $host = (string)$hostMatch[1];
}
if (preg_match('/port=([^;]+)/', $dsn, $portMatch) === 1) {
    $port = (string)$portMatch[1];
}
if (preg_match('/dbname=([^;]+)/', $dsn, $dbNameMatch) === 1) {
    $dbName = (string)$dbNameMatch[1];
}

if (!$isDocker && in_array($host, ['db', 'host.docker.internal'], true)) {
    $host = '127.0.0.1';
}

$testDbHost = getenv('HOMELEDGER_TEST_DB_HOST') !== false ? env('HOMELEDGER_TEST_DB_HOST') : $host;
$testDbPort = getenv('HOMELEDGER_TEST_DB_PORT') !== false ? env('HOMELEDGER_TEST_DB_PORT') : $port;
$testDbName = getenv('HOMELEDGER_TEST_DB_NAME') !== false ? env('HOMELEDGER_TEST_DB_NAME') : $dbName;
$testDbUser = getenv('HOMELEDGER_TEST_DB_USER') !== false
    ? env('HOMELEDGER_TEST_DB_USER')
    : (string)($config['components']['db']['username'] ?? '');
$testDbPassword = getenv('HOMELEDGER_TEST_DB_PASSWORD') !== false
    ? env('HOMELEDGER_TEST_DB_PASSWORD')
    : (string)($config['components']['db']['password'] ?? '');

$config['id'] = 'homeledger-tests';
$config['components']['request']['cookieValidationKey'] = 'homeledger-functional-tests';
$config['components']['request']['csrfParam'] = '_csrf-homeledger-test';
$config['components']['request']['enableCsrfValidation'] = false;
$config['components']['session']['name'] = 'homeledger-test-session';
$config['components']['user']['identityCookie'] = [
    'name' => '_identity-homeledger-test',
    'httpOnly' => true,
];
$config['components']['mailer']['useFileTransport'] = true;
// Own cache directory: sign-up tests flush it to reset the rate limits (SIP-050).
$config['components']['cache'] = [
    'class' => \yii\caching\FileCache::class,
    'cachePath' => sys_get_temp_dir() . '/homeledger-test-cache',
];
$testAssetPath = sys_get_temp_dir() . '/homeledger-functional-assets';
\yii\helpers\FileHelper::createDirectory($testAssetPath);
$config['components']['assetManager']['basePath'] = $testAssetPath;
$config['components']['db']['dsn'] = sprintf('mysql:host=%s;port=%s;dbname=%s', $testDbHost, $testDbPort, $testDbName);
$config['components']['db']['username'] = $testDbUser;
$config['components']['db']['password'] = $testDbPassword;

return $config;
