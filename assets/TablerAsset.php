<?php

declare(strict_types=1);

namespace app\assets;

/** Tabler provides the base styles; BootstrapPluginAsset is the only JS runtime. */
class TablerAsset extends \yii\bootstrap5\BootstrapAsset
{
    public $sourcePath = null;
    public $basePath = '@webroot/bundles/tabler';
    public $baseUrl = '@web/bundles/tabler';
    public $css = ['tabler.min.css'];
}
