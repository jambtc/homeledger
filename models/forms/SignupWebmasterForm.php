<?php
namespace app\models\forms;

use app\components\Log;
use app\models\Households;
use Yii;
use yii\base\Model;
use app\models\Users;
use app\models\Roles;

/**
 * Model representing first-user signup.
 */
class SignupWebmasterForm extends Model
{
    // User fields
    public $first_name;
    public $last_name;
    public $email;
    public $password;
    public $repeat_password;


    /**
     * Returns the validation rules for attributes.
     *
     * @return array
     */
    public function rules()
    {
        return [
            // User validation
            ['email', 'filter', 'filter' => 'trim'],
            ['email', 'string', 'min' => 6, 'max' => 255],
            [
                'email',
                'match',
                'not' => true,
                'pattern' => '/\b(' . Yii::$app->params['user.spamNames'] . ')\b/i',
                'message' => Yii::t('app', 'You cannot use this email.')
            ],
            ['email', 'email'],
            [
                'email',
                'unique',
                'targetClass' => '\app\models\Users',
                'message' => Yii::t('app', 'The email entered has already been used.')
            ],
            [['password', 'first_name', 'last_name', 'email', 'repeat_password'], 'required'],
            ['password', 'string', 'min' => 8],
            ['repeat_password', 'compare', 'compareAttribute' => 'password'],
        ];
    }


    /**
     * Returns the attribute labels.
     *
     * @return array
     */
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

    /**
     * Check if users exist in the system (optimized with count).
     *
     * @return bool
     */
    public static function usersExist()
    {
        return Users::find()->count() > 0;
    }

    /**
     * Signs up the user and creates the company.
     *
     * @return User|null The saved model or null if saving fails.
     */
    public function signup()
    {
        if ($this->validate()) {
            $connection = \Yii::$app->db;
            $transaction = $connection->beginTransaction();

            try {
                // Check if this is the first user (sysadmin)
                $usersCount = Users::find()->count();

                if ($usersCount > 0) {
                    // Users already exist, this form should not be used
                    throw new \Exception(Yii::t('app', 'Users already exist in the system.'));
                }

                $roles = Roles::find()->where(['level' => \app\rbac\PrivilegeRole::ADMINISTRATOR])->one();
                if (!$roles) {
                    throw new \Exception(Yii::t('app', 'Administrator role not found.'));
                }

                $household = $this->ensureDefaultHousehold();

                $model = new Users();
                $model->username = $this->email;
                $model->password = \Yii::$app->getSecurity()->generatePasswordHash($this->password);
                $model->first_name = $this->first_name;
                $model->last_name = $this->last_name;
                $model->email = $this->email;
                $model->authKey = \Yii::$app->security->generateRandomString();
                $model->activationCode = NULL;
                $model->role_id = $roles->id;
                $model->household_id = (int)$household->id;
                $model->is_active = Users::STATUS_ACCOUNT_ACTIVE;
                $model->created_at = time();

                if (!$model->save()) {
                    throw new \Exception(Yii::t('app', 'Error saving user: ') . implode(', ', $model->getErrorSummary(true)));
                }

                $message_log = Yii::t('app', '{user} has registered as installation administrator.', [
                    'user' => $model->username,
                ]);
                Log::save(Yii::$app->controller->id, (Yii::$app->controller->action->id), $message_log);

                $transaction->commit();

                return $model;
            } catch (\Throwable $e) {
                $transaction->rollback();
                Yii::error($e, __METHOD__);
                Yii::$app->session->setFlash('error', $this->exposeErrorMessage(
                    $e,
                    Yii::t('app', 'Unable to complete initial setup right now. Please try again later.')
                ));
                return false;
            }
        }
        return false;
    }

    private function ensureDefaultHousehold(): Households
    {
        $household = Households::find()->orderBy(['id' => SORT_ASC])->one();
        if ($household !== null) {
            return $household;
        }

        $household = new Households();
        $household->name = Yii::t('app', 'Family');
        $household->currency = 'EUR';
        $household->fiscal_year_start_month = 1;

        if (!$household->save()) {
            throw new \RuntimeException(Yii::t('app', 'Error saving household: ') . implode(', ', $household->getErrorSummary(true)));
        }

        return $household;
    }

    private function exposeErrorMessage(\Throwable $e, string $fallback): string
    {
        if (YII_ENV_DEV || YII_DEBUG) {
            return 'Error: ' . $e->getMessage();
        }

        return $fallback;
    }
}
