<?php

namespace app\assets;

use yii\web\AssetBundle;

class ImapSettingsAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/imap-settings';
    public $baseUrl = '@web/bundles/imap-settings';
    public $js = [
        'imap-settings.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\SharedAsset',
    ];
}
