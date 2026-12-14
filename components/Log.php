<?php

namespace app\components;

use Yii;
use yii\base\Component;
use app\models\Logs;
use app\models\Roles;

class Log extends Component
{
    public static function save($controller, $action, $description)
    {
        if ((isset(Yii::$app->user)) && !Yii::$app->user->isGuest) {
            $userId = Yii::$app->user->identity->id;
        } else {
            // cerco l'id del webmaster
            $userId = Roles::find()->select('id')->where(['level' => \app\rbac\PrivilegeRole::ADMINISTRATOR])->scalar();
        }

        $browser = 'localhost';

        if (isset($_SERVER['HTTP_USER_AGENT']))
            $browser = $_SERVER['HTTP_USER_AGENT'];

        \Yii::info(json_encode([
            'timestamp' => time(),
            'user_id' => $userId,
            'controller' => $controller,
            'action' => $action,
            'remote_address' => self::get_client_ip_server(),
            'browser' => $browser,
            'description' => $description,
        ]), 'custom-log');
    }

    // Function to get the client ip address
    private static function get_client_ip_server()
    {
        $ipaddress = '';
        if (array_key_exists('HTTP_CLIENT_IP', $_SERVER))
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        else if (array_key_exists('HTTP_X_FORWARDED_FOR', $_SERVER))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        else if (array_key_exists('HTTP_X_FORWARDED', $_SERVER))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        else if (array_key_exists('HTTP_FORWARDED_FOR', $_SERVER))
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        else if (array_key_exists('HTTP_FORWARDED', $_SERVER))
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        else if (array_key_exists('REMOTE_ADDR', $_SERVER))
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        else
            $ipaddress = 'UNKNOWN';

        return $ipaddress;
    }
}
