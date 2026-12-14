<?php

namespace app\assets;

use yii\web\AssetBundle;

class UsersAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/users';
    public $baseUrl = '@web/bundles/users';
    public $css = [
        'profile.css',
    ];
    public $js = [
        'profile-install.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
    ];
}
