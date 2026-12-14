<?php
namespace app\models\forms;

use Yii;
use yii\base\Model;
use app\models\Users;
use app\components\Mailer;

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
            'email' => $this->email,
        ]);

        if (!$user) {
            return false;
        }

        if (!Users::isPasswordResetTokenValid($user->activationCode)) {
            $user->generatePasswordResetToken();
            if (!$user->save(false, ['activationCode'])) {
                return false;
            }
        }

        $mailer = new Mailer(
            Yii::t('app', 'Password reset'),
            Mailer::passwordResetToken($user),
            [$user->email]
        );

        return $mailer->sendMessageHtml();
    }
}

