<?php

namespace app\assets;

use yii\web\AssetBundle;

class EmailImportsAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/email-imports';
    public $baseUrl = '@web/bundles/email-imports';
    public $css = [
        'email-imports.css',
    ];
    public $js = [
        'email-imports.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\SharedAsset',
    ];
}
