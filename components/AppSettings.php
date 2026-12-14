<?php

namespace app\components;

use Yii;
use yii\base\Component;
use app\models\Settings;
use yii\helpers\ArrayHelper;

class AppSettings extends Component
{
    /**
     * restiruisce il valore dell'impostazinoe salvata in db
     * @param $settingName la descrizione dell'\impostazione
     * @return mixed
     */
    public static function get($settingName)
    {
        $settings = ArrayHelper::map(Settings::find()->all(), 'description', 'value');
        // echo '<pre>'. print_r($settings,true) .'</pre>' ;exit;
        if (array_key_exists($settingName, $settings)){
            return $settings[$settingName];
        }
        return null;
    }

    public static function isLocalhost($whitelist = ['127.0.0.1', '::1'])
    {
        if (isset($_SERVER['REMOTE_ADDR'])){
            return in_array($_SERVER['REMOTE_ADDR'], $whitelist);
        }
        return true;

    }
    
}
