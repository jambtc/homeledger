<?php

namespace app\models;

use app\components\Crypt;
use app\components\UserIdentity;
use Yii;
use yii\helpers\Html;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "users".
 *
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string $email
 * @property string $first_name
 * @property string $last_name
 * @property string|null $authKey
 * @property string|null $accessToken
 * @property string|null $activationCode
 * @property int $role_id
 * @property int|null $household_id
 * @property int $is_active
 * @property int $created_at
 * @property int $created_by
 * @property string|null $telegram_bot_token stored encrypted (SIP-052): read it with getTelegramToken()
 * @property int|null $telegram_chat_id
 * @property int $telegram_enabled
 * @property int|null $deletion_requested_at
 *
 * @property Households $household
 * @property Roles $role
 */
class Users extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    public $searchUser;

    const STATUS_ACCOUNT_INSERTED = 0;
    const STATUS_ACCOUNT_ACTIVE = 1;
    const STATUS_ACCOUNT_BLOCKED = 2;

    public function getStatusList()
    {
        return [
            Yii::t('app', 'To be enabled'), // 0
            Yii::t('app', 'Enabled'), // 1
            Yii::t('app', 'Blocked'), // 2
        ];
    }

    public function getBadgeStatusList()
    {
        return [
            '<span class="badge bg-warning">' . Yii::t('app', 'To be enabled') . '</span>', // 0
            '<span class="badge bg-success">' . Yii::t('app', 'Enabled') . '</span>', // 1
            '<span class="badge bg-danger">' . Yii::t('app', 'Blocked') . '</span>', // 2
        ];
    }

    /**
     * colori delle icone
     */
    public function getColorList()
    {
        return [
            'text-warning', // 0
            'text-success', // Validated 1
            'text-danger', // rejected 2
        ];
    }

    /**
     * icone
     */
    public function getIconList()
    {
        return [
            '<i class="fas fa-hourglass-start"></i>', // to be validated 0
            '<i class="fas fa-check"></i>',   // Validated 1
            '<i class="fas fa-exclamation-circle"></i>',   //2
        ];
    }

    public function isVisitor()
    {
        return $this->privilege && $this->privilege->level === \app\rbac\PrivilegeRole::USER;
    }

    public function isTelegramConfigured(): bool
    {
        return $this->getTelegramToken() !== '' && !empty($this->telegram_chat_id);
    }

    /** Plain bot token, '' when missing or no longer readable. Never render it. */
    public function getTelegramToken(): string
    {
        return Crypt::decrypt($this->telegram_bot_token, 'Telegram bot token of user ' . (int)$this->id) ?? '';
    }

    /** Last 4 characters of the bot token, the only part shown in the pages. */
    public function getTelegramTokenHint(): string
    {
        $token = $this->getTelegramToken();
        return $token === '' ? '' : mb_substr($token, -4);
    }

    /** A token is stored but cannot be decrypted (key missing or changed): it must be entered again. */
    public function hasUnreadableTelegramToken(): bool
    {
        return (string)$this->telegram_bot_token !== ''
            && Crypt::decrypt($this->telegram_bot_token, 'Telegram bot token of user ' . (int)$this->id) === null;
    }

    public function validateEncryptionKey(string $attribute): void
    {
        if ($this->isAttributeChanged($attribute) && (string)$this->$attribute !== '' && !Crypt::isAvailable()) {
            $this->addError($attribute, Crypt::unavailableMessage());
        }
    }

    public function clearTelegram(): void
    {
        $this->telegram_bot_token = null;
        $this->telegram_chat_id   = null;
        $this->telegram_enabled   = 0;
        $this->save(false);
    }
    



    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'users';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['username', 'password', 'email', 'first_name','last_name', 'role_id'], 'required'],
            [['is_active',  'role_id', 'created_by', 'household_id', 'telegram_chat_id', 'telegram_enabled'], 'integer'],
            [['username', 'password', 'first_name', 'last_name', 'email'], 'string', 'max' => 255],
            // Only a newly entered token: the stored one is encrypted and longer (SIP-052)
            [['telegram_bot_token'], 'string', 'max' => 120, 'when' => fn(self $model): bool => $model->isAttributeChanged('telegram_bot_token')],
            [['telegram_bot_token'], 'validateEncryptionKey'],
            [['authKey', 'activationCode'], 'string', ],

            [['role_id'], 'exist', 'skipOnError' => true, 'targetClass' => Roles::class, 'targetAttribute' => ['role_id' => 'id']],
            [['household_id'], 'exist', 'skipOnError' => true, 'targetClass' => Households::class, 'targetAttribute' => ['household_id' => 'id']],

            [['username'], 'email'],
            [
                'username', 'unique', 'targetClass' => '\app\models\Users',
                'message' => Yii::t('app', 'The email entered has already been used.')
            ],

            // per i filtri
            [['searchUser', 'created_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'username' => Yii::t('app', 'Username'),
            'password' => Yii::t('app', 'Password'),
            'email' => Yii::t('app', 'Email'),
            'first_name' => Yii::t('app', 'First Name'),
            'last_name' => Yii::t('app', 'Last Name'),
            'activationCode' => Yii::t('app', 'Activation Code'),
            'authKey' => Yii::t('app', 'Auth Key'),
            'accessToken' => Yii::t('app', 'Access Token'),
            'role_id' => Yii::t('app', 'Role'),
            'household_id' => Yii::t('app', 'Household'),
            'is_active' => Yii::t('app', 'Status'),

            'searchUser' => Yii::t('app', 'User'),
            'created_at' => Yii::t('app', 'Created at'),
            'created_by' => Yii::t('app', 'Created by'),
            'telegram_bot_token' => Yii::t('app', 'Telegram bot token'),
            'telegram_chat_id' => Yii::t('app', 'Telegram chat ID'),
            'telegram_enabled' => Yii::t('app', 'Telegram enabled'),
        ];
    }

    /**
     * Gets query for [[Auths]].
     *
     * @return \yii\db\ActiveQuery|\app\models\query\AuthQuery
     */
    // public function getAuths()
    // {
    //     return $this->hasMany(Auth::className(), ['user_id' => 'id']);
    // }

    /**
     * {@inheritdoc}
     * @return \app\models\query\UsersQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new \app\models\query\UsersQuery(get_called_class());
    }

    /**
     * Gets query for [[Roles]].
     *
     * @return \yii\db\ActiveQuery|\app\models\query\RolesQuery
     */
    public function getPrivilege()
    {
        return $this->hasOne(Roles::class, ['id' => 'role_id']);
    }

    /**
     * Gets query for [[Roles]].
     *
     * @return \yii\db\ActiveQuery|\app\models\query\RolesQuery
     */
    public function getRole()
    {
        return $this->hasOne(Roles::class, ['id' => 'role_id']);
    }

    public function getHousehold()
    {
        return $this->hasOne(Households::class, ['id' => 'household_id']);
    }

  

    /**
     * Abstract classes for IdentityInterface
     */

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return self::findOne($id);
    }

    /**
     * Finds user by username
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        return self::findOne(['username' => $username]);
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->getSecurity()->validatePassword($password, $this->password);
    }

    /**
     * Validates user activation
     *
     * @return bool if status is valid for current user
     */
    public function isActive()
    {
        return $this->is_active == self::STATUS_ACCOUNT_ACTIVE;
    }

    public function hasPendingDeletion(): bool
    {
        return $this->deletion_requested_at !== null;
    }

    public function requestDeletion(): bool
    {
        $this->deletion_requested_at = time();
        return $this->save(false, ['deletion_requested_at']);
    }

    public function cancelDeletion(): bool
    {
        $this->deletion_requested_at = null;
        return $this->save(false, ['deletion_requested_at']);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        // Token authentication is not supported: there is no API.
        return null;
    }



    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->authKey;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->authKey === $authKey;
    }

    /**
     * end of classes for IdentityInterface
     */


     /**
      * Start reset password functions
      */

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }

        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['user.passwordResetTokenExpire'];
        return $timestamp + $expire >= time();
    }

    /**
     * Generates new password reset token
     */
    public function generatePasswordResetToken()
    {
        $this->activationCode = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'activationCode' => $token,
            'is_active' => self::STATUS_ACCOUNT_ACTIVE,
        ]);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password = \Yii::$app->getSecurity()->generatePasswordHash($password);
    }

    /**
     * Removes password reset token
     */
    /**
     * Activation tokens share the reset token format and expire after nonce.timeout (SIP-050).
     */
    public static function isActivationTokenValid($token): bool
    {
        if (empty($token) || strrpos((string)$token, '_') === false) {
            return false;
        }

        $timestamp = (int) substr((string)$token, strrpos((string)$token, '_') + 1);
        return $timestamp + (int)Yii::$app->params['nonce.timeout'] >= time();
    }

    public static function findByActivationToken($token): ?self
    {
        if (!is_string($token) || !static::isActivationTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'activationCode' => $token,
            'is_active' => self::STATUS_ACCOUNT_INSERTED,
        ]);
    }

    public function removePasswordResetToken()
    {
        $this->activationCode = null;
    }

    /**
     * Generates "remember me" authentication key
     */
    public function generateAuthKey()
    {
        $this->authKey = Yii::$app->security->generateRandomString();
    }

    /**
     * Restiruisce il nome completo
     */

    public function getCompleteName()
    {
        return $this->last_name .chr(32). $this->first_name;
    }


 

    public function beforeSave($insert)
    {
        if (!empty($this->birth_date)) {
            $date = \DateTime::createFromFormat('d/m/Y', $this->birth_date);
            if ($date) {
                $this->birth_date = $date->format('Y-m-d');
            }
        }

        if ($this->isAttributeChanged('telegram_bot_token') && (string)$this->telegram_bot_token !== '') {
            // Fail secure: without the key nothing is written, not even with save(false)
            if (!Crypt::isAvailable()) {
                return false;
            }
            $this->telegram_bot_token = Crypt::encrypt((string)$this->telegram_bot_token);
        }

        return parent::beforeSave($insert);
    }

  


}
