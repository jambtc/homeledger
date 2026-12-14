<?php

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\JqueryAsset;

class SiteDashboardAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $js = [
        'https://cdn.jsdelivr.net/npm/chart.js',
        'bundles/site/dashboard/dashboard.js',
    ];
    public $depends = [
        JqueryAsset::class,
    ];
}
