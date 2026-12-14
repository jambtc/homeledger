<?php

declare(strict_types=1);

namespace app\components;

use Yii;
use yii\helpers\Json;

final class ApplicationTheme
{
    public static function mode(): string
    {
        $raw = Yii::$app->request->cookies->getValue(Yii::$app->params['darkmodeCookieName'], null);
        if (!is_string($raw)) {
            return 'light';
        }
        try {
            $value = Json::decode($raw, true);
        } catch (\Throwable $exception) {
            return 'light';
        }
        return is_array($value) && ($value['body'] ?? null) === 'dark-mode' ? 'dark' : 'light';
    }
}
