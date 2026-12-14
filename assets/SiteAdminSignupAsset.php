<?php

namespace app\assets;

use yii\web\AssetBundle;

class SiteAdminSignupAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/site/admin-signup';
    public $baseUrl = '@web/bundles/site/admin-signup';
    public $css = [
        'admin-signup.css',
    ];
    public $js = [
        'admin-signup.js',
    ];
    public $depends = [
        'app\assets\SiteLoginPageAsset',
    ];
}
