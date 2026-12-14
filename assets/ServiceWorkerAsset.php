<?php

namespace app\assets;

use yii\web\AssetBundle;

class ServiceWorkerAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/sw';
    public $baseUrl = '@web/bundles/sw';
    public $css = [];
    public $js = [
        'src/js/service.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
    ];
}
