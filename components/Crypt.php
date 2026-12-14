<?php

namespace app\components;

use Yii;
use yii\base\Component;

class Crypt extends Component
{
    /**
     * crypta un testo e lo restituisce in formato base64 per salvarlo in mySql
     * @param $text il testo da criptare
     * @return string base64
     */
    public static function encrypt($text): string
    {
        $text = Yii::$app->getSecurity()->encryptByKey($text, Yii::$app->params['secret_hash_key']);
        return \yii\helpers\StringHelper::base64UrlEncode($text);
    }
    
    /**
     * decrypta un testo e lo restituisce in formato originale
     * @param $text il testo da decriptare
     * @return string 
     */
    public static function decrypt($text): string
    {
        $text = \yii\helpers\StringHelper::base64UrlDecode($text);
        return Yii::$app->getSecurity()->decryptByKey($text, Yii::$app->params['secret_hash_key']);
    }

    /**
     * crypta un testo e lo restituisce in formato base64 per salvarlo in mySql
     * @param $text il testo da criptare
     * @return string base64
     */
    public static function sqlEncrypt($text): string
    {
        $text = Yii::$app->getSecurity()->encryptByKey($text, Yii::$app->params['secret_hash_key']);
        return \yii\helpers\StringHelper::base64UrlEncode($text);
    }
    /**
     * decrypta un testo e lo restituisce in formato originale
     * @param $text il testo da decriptare
     * @return string 
     */
    public static function sqlDecrypt($text): string
    {
        $text = \yii\helpers\StringHelper::base64UrlDecode($text);
        return Yii::$app->getSecurity()->decryptByKey($text, Yii::$app->params['secret_hash_key']);
    }
}
