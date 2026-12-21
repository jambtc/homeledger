<?php

namespace app\assets;

use yii\web\AssetBundle;

class TelegramSettingsAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/telegram-settings';
    public $baseUrl = '@web/bundles/telegram-settings';
    public $js = [
        'telegram-settings.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\SharedAsset',
    ];
}
