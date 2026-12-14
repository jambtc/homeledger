<?php

declare(strict_types=1);

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\JqueryAsset;

class ReportsAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $js = [
        'https://cdn.jsdelivr.net/npm/chart.js',
        'bundles/site/reports/reports.js',
    ];
    public $depends = [
        JqueryAsset::class,
        SharedAsset::class,
    ];
}
