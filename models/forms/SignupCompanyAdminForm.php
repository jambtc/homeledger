<?php

namespace app\models\forms;

use app\components\AccountActivation;
use app\components\Log;
use app\models\Households;
use app\models\Roles;
use app\models\Users;
use app\rbac\PrivilegeRole;
use Yii;
use yii\base\Model;

class SignupCompanyAdminForm extends Model
{
    public $first_name;
    public $last_name;
    public $email;
    public $password;
    public $repeat_password;

    /** Honeypot: hidden in the form, only bots fill it (SIP-050). */
    public $website = '';

    public function rules()
    {
        return [
            ['email', 'filter', 'filter' => 'trim'],
            ['email', 'string', 'min' => 6, 'max' => 255],
            [
                'email',
                'match',
                'not' => true,
                'pattern' => '/\b(' . $this->getSpamNamesPattern() . ')\b/i',
                'message' => Yii::t('app', 'You cannot use this email.')
            ],
            ['email', 'email'],
            ['website', 'string', 'max' => 255],
            [['password', 'first_name', 'last_name', 'email', 'repeat_password'], 'required'],
            ['password', 'string', 'min' => 8],
            ['repeat_password', 'compare', 'compareAttribute' => 'password'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'first_name' => Yii::t('app', 'First Name'),
            'last_name' => Yii::t('app', 'Last Name'),
            'email' => Yii::t('app', 'Email'),
            'password' => Yii::t('app', 'Password'),
            'repeat_password' => Yii::t('app', 'Confirm password'),
        ];
    }

    public static function targetRoleLevel(): int
    {
        return PrivilegeRole::HOUSEHOLDER;
    }

    public static function pendingActivationStatus(): int
    {
        return Users::STATUS_ACCOUNT_INSERTED;
    }

    /**
     * Creates a pending account and sends the activation link.
     * Returns true also when nothing is created (honeypot filled, address already registered),
     * so the answer never reveals whether an address is in use.
     */
    public function signup(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        if ((string)$this->website !== '') {
            Yii::info('Sign-up discarded: honeypot filled.', __METHOD__);
            return true;
        }

        $existing = Users::find()
            ->where(['or', ['email' => $this->email], ['username' => $this->email]])
            ->one();
        if ($existing !== null) {
            if ((int)$existing->is_active === Users::STATUS_ACCOUNT_INSERTED) {
                AccountActivation::send($existing);
            }
            return true;
        }

        $connection = Yii::$app->db;
        $transaction = $connection->beginTransaction();

        try {
            if (Users::find()->count() === 0) {
                throw new \RuntimeException(Yii::t('app', 'Initial system setup must be completed before company self-registration.'));
            }

            $role = Roles::find()->where(['level' => self::targetRoleLevel()])->one();
            if ($role === null) {
                throw new \RuntimeException(Yii::t('app', 'User role not found.'));
            }

            $household = $this->resolveHousehold();

            $user = $this->buildUser($household, $role->id);
            if (!$user->save()) {
                throw new \RuntimeException(Yii::t('app', 'Error saving user: ') . implode(', ', $user->getErrorSummary(true)));
            }

            $transaction->commit();

            $message = Yii::t('app', '{user} has registered as standard user.', [
                'user' => $user->username,
            ]);
            Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message);

            AccountActivation::send($user);

            return true;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('warning', $this->exposeErrorMessage(
                $e,
                Yii::t('app', 'Unable to create account right now. Please try again later.')
            ));

            return false;
        }
    }

    protected function resolveHousehold(): Households
    {
        $household = new Households();
        $household->name = $this->first_name . ' ' . $this->last_name;
        $household->currency = 'EUR';
        $household->fiscal_year_start_month = 1;

        if (!$household->save()) {
            throw new \RuntimeException(Yii::t('app', 'Error saving household: ') . implode(', ', $household->getErrorSummary(true)));
        }

        return $household;
    }

    protected function buildUser(Households $household, int $roleId): Users
    {
        $user = new Users();
        $user->username = $this->email;
        $user->password = Yii::$app->getSecurity()->generatePasswordHash($this->password);
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->email = $this->email;
        $user->authKey = Yii::$app->security->generateRandomString();
        $user->generatePasswordResetToken();
        $user->role_id = $roleId;
        $user->household_id = $household->id;
        $user->is_active = self::pendingActivationStatus();
        $user->created_at = time();

        return $user;
    }

    private function getSpamNamesPattern(): string
    {
        return Yii::$app->params['user.spamNames'] ?? 'admin|administrator|root|support';
    }

    private function exposeErrorMessage(\Throwable $e, string $fallback): string
    {
        if (YII_ENV_DEV || YII_DEBUG) {
            return $e->getMessage();
        }

        return $fallback;
    }
}
