<?php

namespace app\assets;

use yii\web\AssetBundle;

class AppThemeAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/app';
    public $baseUrl = '@web/bundles/app';
    public $css = [
        'css/app.css',
    ];
    public $js = [
        'js/app.js',
    ];
    public $depends = [
        \yii\web\YiiAsset::class,
        \yii\bootstrap5\BootstrapAsset::class,
        \yii\bootstrap5\BootstrapPluginAsset::class,
    ];
}
