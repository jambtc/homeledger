<?php

declare(strict_types=1);

// Load the existing environment reader before Yii defines its runtime constants.
require_once __DIR__ . '/db.php';

$runtimeEnvironment = (string)env('YII_ENV', env('APP_ENV', 'prod'));
if (!in_array($runtimeEnvironment, ['prod', 'dev', 'test'], true)) {
    $runtimeEnvironment = 'prod';
}
defined('YII_ENV') or define('YII_ENV', $runtimeEnvironment);
defined('YII_DEBUG') or define('YII_DEBUG', filter_var(env('YII_DEBUG', false), FILTER_VALIDATE_BOOLEAN));
