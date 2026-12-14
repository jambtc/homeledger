<?php

namespace app\assets;

use yii\web\AssetBundle;

class AppLoginPageAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/site/login-page';
    public $baseUrl = '@web/bundles/site/login-page';
    public $css = [
        'login-page.css',
    ];
    public $js = [
        'login-page.js',
    ];
    public $depends = [
        AppThemeAsset::class,
    ];
}
