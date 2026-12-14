<?php
/**
 * @link http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license http://www.yiiframework.com/license/
 */

namespace app\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * Upload big files showing a progressbar
 *
 * @author HomeLedger Team
 * @since 2.0
 */
class UploadFileAsset extends AssetBundle
{
    public $basePath = '@webroot/bundles/uploadfiles';
    public $baseUrl = '@web/bundles/uploadfiles';
    public $css = [
        'style.css',
    ];
    public $js = [
        'btn-upload.js',
    ];


    public $depends = [
        'yii\web\YiiAsset',
        'yii\web\JqueryAsset'
    ];
}
