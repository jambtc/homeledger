<?php
namespace app\models\forms;

use Yii;
use yii\base\Model;
use app\models\Households;
use app\models\Users;
use app\components\Log;
use app\components\Mailer;
use app\components\UserIdentity;
use app\models\Roles;

/**
 * Model representing UserAdd Form.
 */
class UserAddAdminForm extends Model
{
    public $first_name;
    public $last_name;
    public $phone;
    public $email;
    public $role_id;
    public $password;

    // holds the password confirmation word
    public $repeat_password;


    /**
     * Returns the validation rules for attributes.
     *
     * @return array
     */
    public function rules()
    {
        return [
            ['email', 'filter', 'filter' => 'trim'],
            ['email', 'string', 'min' => 6, 'max' => 255],
            [
                'email',
                'match',
                'not' => true,
                // we do not want to allow users to pick one of spam/bad usernames
                'pattern' => '/\b(' . Yii::$app->params['user.spamNames'] . ')\b/i',
                'message' => Yii::t('app', 'You cannot use this email.')
            ],

            [['email'], 'email'],



            [
                'email',
                'unique',
                'targetClass' => '\app\models\Users',
                'message' => Yii::t('app', 'The email entered has already been used.')
            ],

            [['first_name', 'last_name', 'email', 'role_id', 'password', 'repeat_password'], 'required'],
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
            'role_id' => Yii::t('app', 'Role'),
            'first_name' => Yii::t('app', 'First Name'),
            'last_name' => Yii::t('app', 'Last Name'),
            'email' => Yii::t('app', 'Email'),
            'password' => Yii::t('app', 'Password'),
            'repeat_password' => Yii::t('app', 'Confirm password'),
        ];
    }

    /**
     * Signs up the user.
     * If scenario is set to "rna" (registration needs activation), this means
     * that user need to activate his account using email confirmation method.
     *
     * @return User|null The saved model or null if saving fails.
     */
    public function signup($is_active = false)
    {
        // echo "<pre>".print_r($_POST,true)."</pre>";
		// exit;
        if ($this->validate()) {
            if (!Yii::$app->privilegeRole->isSysadmin()) {
                $householdId = (int)Yii::$app->user->identity->household_id;
                $memberCount = (int)Users::find()->where(['household_id' => $householdId])->count();
                if ($memberCount >= 5) {
                    $this->addError('email', Yii::t('app', 'Maximum 5 household members reached.'));
                    return null;
                }
            }

            $connection = \Yii::$app->db;
            $transaction = $connection->beginTransaction();

            try {
                // genero l'utente con i privilegi relativi e la copmagnia relativa
                $model = new Users();
                $model->username = $this->email;
                // $model->password = \Yii::$app->getSecurity()->generatePasswordHash(\Yii::$app->security->generateRandomString());
                $model->password = \Yii::$app->getSecurity()->generatePasswordHash($this->password); // genero l'hash della password
                $model->first_name = $this->first_name;
                $model->last_name = $this->last_name;
                $model->email = $this->email;
                $model->authKey = \Yii::$app->security->generateRandomString();
                $model->role_id = $this->role_id;
                if (Yii::$app->privilegeRole->isSysadmin()) {
                    $household = new Households();
                    $household->name = $this->first_name . ' ' . $this->last_name;
                    if (!$household->save()) {
                        throw new \Exception('Errore nel salvataggio del household.');
                    }
                    $model->household_id = $household->id;
                } else {
                    $model->household_id = Yii::$app->user->identity->household_id;
                }
                $model->is_active = Users::STATUS_ACCOUNT_ACTIVE;
                // The welcome email carries a password reset link, so the token must exist.
                $model->generatePasswordResetToken();

                $model->created_at = time();
                $model->created_by = Yii::$app->user->identity->id ?? null;
                
                
                // salvo ora il model altrimenti non ho l'id del model
                if (!$model->save()) {
                    throw new \Exception("Errore nel salvataggio dell'utente.");
                }

                $subject = Yii::t('app', 'Password reset');
                $recipients[] = $model->email;
                $body = Mailer::passwordResetToken($model);

                // il commit può avvenire ora
                $transaction->commit();

                // The user exists even if the email fails: say so instead of rolling back a committed transaction.
                $mailer = new Mailer($subject, $body, $recipients);
                if (!$mailer->sendMessageHtml()) {
                    Yii::$app->session->setFlash('warning', Yii::t('app', 'User created, but the email could not be sent. Ask the user to use "I forgot my password".'));
                }

                return $model;
            } catch (\Throwable $e) {
                $transaction->rollback();
                Yii::error($e, __METHOD__);
                Yii::$app->session->setFlash('warning', (YII_ENV_DEV || YII_DEBUG) ? $e->getMessage() : Yii::t('app', 'Unable to create user right now. Please try again later.'));
            }
        }
        return false;
    }
}
