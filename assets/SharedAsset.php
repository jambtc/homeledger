<?php

namespace app\assets;

use yii\web\AssetBundle;

class SharedAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/shared';
    public $baseUrl  = '@web/bundles/shared';
    public $js = [
        'category-deps.js',
        'category-quick-add.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
    ];
}
