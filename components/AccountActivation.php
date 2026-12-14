<?php

declare(strict_types=1);

namespace app\components;

use app\models\Users;
use Yii;

/**
 * Activation email for self-registered accounts (SIP-050).
 */
final class AccountActivation
{
    /**
     * Sends the activation link to a pending account, at most once every 10 minutes per address.
     * An expired token is replaced before sending.
     */
    public static function send(Users $user): bool
    {
        if ((int)$user->is_active !== Users::STATUS_ACCOUNT_INSERTED) {
            return false;
        }

        if (!SignupThrottle::allowActivationMail((string)$user->email)) {
            return false;
        }

        if (!Users::isActivationTokenValid($user->activationCode)) {
            $user->generatePasswordResetToken();
            if (!$user->save(false, ['activationCode'])) {
                return false;
            }
        }

        $mailer = new Mailer(
            Yii::t('app', 'Activate your account'),
            Mailer::accountActivationToken($user),
            [$user->email]
        );

        return $mailer->sendMessageHtml();
    }
}
