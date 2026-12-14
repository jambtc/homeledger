<?php
namespace app\components;

use Yii;
use yii\base\Component;
use yii\helpers\Html;

use Aws\Ses\SesClient;
use Aws\Exception\AwsException;
use Aws\Exception\CredentialsException;

class Mailer extends Component
{
    private $subject, $body, $recipients;
        
    function __construct($subject, $body, $recipients) {
        $this->subject = $subject;
        $this->body = $body;
        $this->recipients = $recipients;
    }

    /**
     * 
     * @param string $appname
     * @param string $subject
     * @param string $body
     * @param array $recipients
     * @return boolean
     */
    public function sendMessageHtml(): bool
    {
        $mailer = Yii::$app->mailer->compose()
            ->setFrom([Html::encode(Yii::$app->params['supportEmail']) => Html::encode(Yii::$app->params['webapp_society'])]) // mittente
            ->setTo($this->recipients) // Destinatari | può essere un array
            ->setSubject(Html::encode($this->subject))
            ->setHtmlBody($this->body);

        try {
            return $mailer->send();
        } catch (\Throwable $e) {
            // Transport errors (SMTP login, TLS, relay refusal) must not become a 500 for the user.
            Yii::error('Mail not sent: ' . get_class($e) . ': ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * send essage with attachment
     */
    public function sendMessageHtmlWithAttachment($attachment): bool
    {
        $mailer = Yii::$app->mailer->compose()
            ->setFrom([Html::encode(Yii::$app->params['supportEmail']) => Html::encode(Yii::$app->params['webapp_society'])]) // mittente
            ->setTo($this->recipients) // Destinatari | può essere un array
            ->setSubject(Html::encode($this->subject))
            ->setHtmlBody($this->body)
            ->attachContent($attachment, ['fileName' => 'qrcode.pdf', 'contentType' => 'application/pdf']);

        // echo '<pre>'.print_r($mailer,true);exit;

        // Invia l'email
        if ($mailer->send()) {
            return true;
        } 
        return false;
        
    }

    // link per invio del qrcode sulla richiesta accesso
    public static function sendQrCode($model)
    {
        // do the body
        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'Access authorization') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($model->user->first_name ?? $model->user->username) . "</strong>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'your access request has been authorized.') . "
                    <br>
                    <br>
                    <b>" . Yii::t('app', 'You can download your gate access document from the attachment. Please keep it available for inspection if needed.') . "</b>
                    </p>
                    
                </div>

                <div style='margin-top: 28px;'>
                    
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Cheers,') . "
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";


        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    // link per l'attivazione dell'account per utenti standard
    public static function accountAdminSignup($user, $link)
    {
        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'Account registration') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($user->first_name ?? $user->email) . "</strong>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Someone requested to register a new account.') . "
                    <br>
                    <b>" . Yii::t('app', 'If you did not make this request please ignore this email and do NOT follow the link below') . "</b>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Use the following link to register your administrator account.') . "
                    </p>
                </div>

                <div style='margin-top: 28px;'>
                    <a href='" . $link . "' data-method='POST'>
                        <button type='button' style='padding: 3px 3px 3px 3px;
                            outline: none;
                            cursor: pointer;
                            background-color: blue;
                            color: white;
                            border: none;
                            border-radius: 5px;
                            box-shadow: 0 3px #555;
                            min-width: 100px;
                            min-height: 30px;
                            text-shadow: 1px 1px 2px black;'>
                            " . Yii::t('app', 'Register account') . "
                        </button>
                    </a>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Cheers,') . "
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";

        // test
        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    // link per l'attivazione dell'account per utenti standard
    public static function accountActivationToken($user){
        // do the sign
        $sign = base64_encode(hash_hmac('sha512', hash('sha256', $user->activationCode . $user->authKey, true), base64_decode($user->authKey), true));
        $URL = Yii::$app->urlManager->createAbsoluteUrl(['site/activate','id' => Crypt::encrypt($user->id), 'sign' => $sign]);

        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app','Account registration') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app','Hi') . ", <strong>" . ($user->first_name ?? $user->username) . "</strong>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app','Someone requested to register a new account.') ."
                    <br>
                    <b>" . Yii::t('app','If you did not make this request please ignore this email and do NOT follow the link below') . "</b>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'This is your username: {username}',[
                        'username' => $user->username,
                    ]) . "
                    </p>
                </div>

                <div style='margin-top: 28px;'>
                    <a href='" . $URL . "' data-method='POST'>
                        <button type='button' style='padding: 3px 3px 3px 3px;
                            outline: none;
                            cursor: pointer;
                            background-color: blue;
                            color: white;
                            border: none;
                            border-radius: 5px;
                            box-shadow: 0 3px #555;
                            min-width: 100px;
                            min-height: 30px;
                            text-shadow: 1px 1px 2px black;'>
                            " . Yii::t('app','Activate account') . "
                        </button>
                    </a>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app','Cheers,') . "
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";

        // test
        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    // reset token per gli utenti supervisori, i quali non riceveranno il link, ma solo l'avviso
    static function passwordResetTokenToSupervisor($user)
    {
        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'Reset password request') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($user->first_name ?? $user->username) . "</strong>!</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Please, contact your administrator to receive a new password.') . "
                    <br><br><br>
                    <b>" . Yii::t('app', 'If you did not make this request please ignore this email') . "</b>.</p>
                </div>
                
                <div>
                    
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";

        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }


    // mail con password in chiaro per gli utenti supervisori appena creati
    static function passwordToNewSupervisor($user, $password)
    {
        // do the sign
        $URL = Yii::$app->urlManager->createAbsoluteUrl(['site/login']);

        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'New Account created') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($user->first_name ?? $user->username) . "</strong>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Your account has been created by an administrator. Please use the username and password below to log in to the application.') . "
                    <br><br><br>
                    <b>" . Yii::t('app', 'If you did not make this request please ignore this email and do NOT follow the link below') . "</b>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'This is your username: {username}', [
            'username' => $user->username,
        ]) . "
                    </br>" . Yii::t('app', 'This is your password: {password}', [
            'password' => $password
        ]) . "</p>
                </div>

                <div style='margin-top: 28px;'>
                    <a href='" . $URL . "' data-method='GET'>
                        <button type='button' style='padding: 3px 3px 3px 3px;
                            outline: none;
                            cursor: pointer;
                            background-color: blue;
                            color: white;
                            border: none;
                            border-radius: 5px;
                            box-shadow: 0 3px #555;
                            min-width: 100px;
                            min-height: 30px;
                            text-shadow: 1px 1px 2px black;'>
                            " . Yii::t('app', 'Login') . "
                        </button>
                    </a>
                </div>
                <div>
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";


        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    // mail con password in chiaro per gli utenti supervisori
    static function passwordToSupervisor($user, $password)
    {
        // do the sign
        $URL = Yii::$app->urlManager->createAbsoluteUrl(['site/login']);

        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'Reset password') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($user->first_name ?? $user->username) . "</strong>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'An administrator has changed your password.') . "
                    <br><br><br>
                    <b>" . Yii::t('app', 'If you did not make this request please ignore this email and do NOT follow the link below') . "</b>.</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'This is your username: {username}', [
            'username' => $user->username,
        ]) . "
                    </br>" . Yii::t('app', 'This is your password: {password}', [
            'password' => $password
        ]) . "</p>
                </div>

                <div style='margin-top: 28px;'>
                    <a href='" . $URL . "' data-method='GET'>
                        <button type='button' style='padding: 3px 3px 3px 3px;
                            outline: none;
                            cursor: pointer;
                            background-color: blue;
                            color: white;
                            border: none;
                            border-radius: 5px;
                            box-shadow: 0 3px #555;
                            min-width: 100px;
                            min-height: 30px;
                            text-shadow: 1px 1px 2px black;'>
                            " . Yii::t('app', 'Login') . "
                        </button>
                    </a>
                </div>
                <div>
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";


        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    // reset token per gli utenti standard
    static function passwordResetToken($user)
    {
        $URL = Yii::$app->urlManager->createAbsoluteUrl(['site/reset-password', 'token' => $user->activationCode]);

        $body = "<div>
                    <p style='font-size:34px;color:rgb(57,150,220)'>" . Yii::t('app', 'Reset password request') . "</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Hi') . ", <strong>" . ($user->first_name ?? $user->username) . "</strong>!</p>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Follow the link below to reset your password.') . "
                    <br><br><br>
                    <b>" . Yii::t('app', 'If you did not make this request please ignore this email and do NOT follow the link below') . "</b>.</p>
                </div>
                <div>
                    <a href='" . $URL . "' data-method='POST'>
                        <button type='button' style='padding: 3px 3px 3px 3px;
                            outline: none;
                            cursor: pointer;
                            background-color: blue;
                            color: white;
                            border: none;
                            border-radius: 5px;
                            box-shadow: 0 3px #555;
                            min-width: 100px;
                            min-height: 30px;
                            text-shadow: 1px 1px 2px black;'>
                            " . Yii::t('app', 'Reset password') . "
                        </button>
                    </a>
                </div>
                <div>
                    <p style='margin-top: 28px;font-size: 14px;'>" . Yii::t('app', 'Cheers,') . "
                    <br><strong>" . Yii::$app->params['webapp_society'] . "</strong></p>
                </div>";

        // echo self::setHeader() . $body . self::setFooter();exit;
        return self::setHeader() . $body . self::setFooter();
    }

    

    public static function setHeader(){
        return "<link href='http://fonts.googleapis.com/css?family=Roboto:400,100,100italic,300,300italic,400italic,500,500italic,700,700italic,900italic,900' rel='stylesheet' type='text/css'>
        <table style='font-family:Roboto; border-spacing:0px;padding: 20px; background-color: #F8F9FA; border-collapse:separate;' summary='o_mail_notification' width='100%' cellpadding='0' border='0' bgcolor='#F8F9FA'>
            <tr>
                <td style='min-width: 590px;' align='center'>
                    <table style='border-spacing:0px;width:590px;background:inherit;color:inherit' cellspacing='0' cellpadding='0'>
                        <tbody>
                            <tr>
                                <td style='padding:10px 10px 10px 0px;font-size: 14px' width='200' valign='center'>
                                <img src='https://" . ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost')) . "/bundles/site/images/logo-homeledger.svg' style='padding: 20px; margin: 0px; height: auto; max-width:200px;' alt='" . Yii::$app->name . "' data-original-title='' title=''>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td style='min-width: 590px;' align='center'>
                    <table style='border-spacing:0px;min-width: 590px; background-color: rgb(255, 255, 255); padding: 20px; border-collapse:separate; border-width:1px; border-style:solid; border-color:#e8eaed;' width='590' cellpadding='0' bgcolor='#ffffff'>
                    <tbody>
                        <tr>
                            <td style='font-family:Roboto,Tahoma,Verdana,Segoe,sans-serif; color: #555; font-size: 14px;' valign='top'>";
    }

    public static function setFooter()
    {
        return
        "</td>
                        </tr>
                    </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td style='min-width: 590px;' align='center'>
                    <table style='border-spacing:0px;min-width: 590px; background-color: rgb(248,249,250); padding: 20px; border-collapse:separate;' width='590' cellpadding='0' border='0' bgcolor='#F8F9FA'>
                        <tbody>
                            <tr>
                                <td style='color: #6c737f; padding-top: 10px; padding-bottom: 10px;' valign='middle' align='left'>
                                    <div>
                                        <p style='font-size: 10px;'>" . Yii::t('app', 'You receive this email because you have registered on our site and / or you have used our services and you have given consent to receive email communications from us.') . "
                                        </p>
                                    </div>
                                    <div>
                                        <p style='font-size: 10px;'>---<br><strong>" . Yii::t('app', 'Confidentiality and security of the message') . "</strong><br>" . Yii::t('app', 'The content of the e-mail is reserved and is addressed exclusively to the identified recipient (s). Therefore it is forbidden to read it, copy it, disclose it or use it by anyone except the recipient (s). If you are not the recipient, we invite you to delete the message and any attachments by immediately sending us written communication by e-mail. Although the sender undertakes to take the most appropriate measures to ensure the absence of viruses within any attachments to this e-mail communication, such measures do not constitute an absolute guarantee and therefore we invite you to put in place your antivirus checks before opening any attachment. The sender therefore assumes no responsibility for any damage that you may suffer due to viruses contained in the messages.') . "
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>";
    }
 

}
