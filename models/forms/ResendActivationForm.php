<?php

declare(strict_types=1);

namespace app\models\forms;

use app\components\AccountActivation;
use app\models\Users;
use Yii;
use yii\base\Model;

/**
 * Asks for a new activation link (SIP-050).
 * The caller shows the same answer whether the address exists or not.
 */
class ResendActivationForm extends Model
{
    public $email;

    public function rules()
    {
        return [
            ['email', 'filter', 'filter' => 'trim'],
            ['email', 'required'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'email' => Yii::t('app', 'Email'),
        ];
    }

    public function send(): void
    {
        $user = Users::findOne([
            'email' => $this->email,
            'is_active' => Users::STATUS_ACCOUNT_INSERTED,
        ]);

        if ($user !== null) {
            AccountActivation::send($user);
        }
    }
}
