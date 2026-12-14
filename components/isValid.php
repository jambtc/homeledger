<?php
namespace app\components;

use Yii;
use yii\base\Component;

class isValid extends Component
{
    public static function date($date, $format = 'Y-m-d'){
        $d = \DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    public static function time($time, $format = 'H:i'){
        $t = \DateTime::createFromFormat($format, $time);
        return $t && $t->format($format) === $time;
    }

    public static function json($string) {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * funzione che verifica se la data è compresa nell'array di controllo permesso
     */
    public static function isPermittedDay($date)
    {
        $day = date("w", strtotime($date));

        if (in_array($day, Yii::$app->params['noCheckDays'])) {
            return false;
        }
        return true;
    }

    /**
     * funzione che verifica se la data è compresa nell'array di controllo permesso
     * per i giorni di malattia
     */
    public static function isPermittedSickDay($date)
    {
        $day = date("w", strtotime($date));

        if (in_array($day, Yii::$app->params['nonMonitoredSickDays'])) {
            return false;
        }
        return true;
    }

}
