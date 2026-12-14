<?php
namespace app\models\forms;

use Yii;
use yii\base\Model;
use app\models\Users;
use app\components\Mailer;
use app\components\UserIdentity;
use app\models\PasswordRequests;

/**
 * Password reset request form
 */
class PasswordResetRequestForm extends Model
{
    public $email;


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            // ['email', 'exist',
            //     'targetClass' => '\app\models\Users',
            //     'filter' => ['is_active' => Users::STATUS_ACCOUNT_ACTIVE, 'is_authorized'=> Users::STATUS_AUTH_AUTHORIZED],
            //     'message' => Yii::t('app','There is no user with this email address or your account is disabled.')
            // ],
        ];
    }
    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'email' => Yii::t('app', 'Email'),
        ];
    }

    /**
     * Sends an email with a link, for resetting the password.
     *
     * @return bool whether the email was send
     */
    public function sendEmail()
    {
        $user = Users::findOne([
            'is_active' => Users::STATUS_ACCOUNT_ACTIVE,
            'is_authorized' => Users::STATUS_AUTH_AUTHORIZED,
            'email' => $this->email,
        ]);

        if (!$user) {
            return false;
        }

        if (!Users::isPasswordResetTokenValid($user->activationCode)) {
            $user->generatePasswordResetToken();
            if (!$user->save()) {
                return false;
            }
        }

        $subject = Yii::t('app', 'Password reset');
        $recipients[] = $user->email;
        $body = Mailer::passwordResetToken($user);

        // verifico se l'utente è un supervisore
        if ($user->privilege->level == UserIdentity::SUPERVISOR){
            // salva nella tabella passwordRequests la richiesta
            $datetime = new \DateTime('now');

            $request = new PasswordRequests([
                'user_id' => $user->id,
                'datetime' => $datetime->format('Y-m-d H:i:s'),
                'status' => 0
            ]);

            $user->is_authorized = Users::STATUS_ACCOUNT_INSERTED;
            $user->password = \Yii::$app->getSecurity()->generatePasswordHash(\Yii::$app->security->generateRandomString());
            
            if ($user->save() && $request->save()){
                $body = Mailer::passwordResetTokenToSupervisor($user);
            } else {
                return false;
            }

        }
        // echo "<pre>".print_r($body,true)."</pre>";exit;

        $mailer = new Mailer($subject, $body, $recipients);
        return $mailer->sendMessageHtml();
    }
}

