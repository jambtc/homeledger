<?php

namespace app\assets;

use yii\web\AssetBundle;

class TransactionsAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/transactions';
    public $baseUrl  = '@web/bundles/transactions';
    public $js = [
        'filter.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\SharedAsset',
    ];
}
