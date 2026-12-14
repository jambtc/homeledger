<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int    $id
 * @property int    $user_id
 * @property string $imap_host
 * @property int    $imap_port
 * @property string $imap_user
 * @property string $imap_password
 * @property string $imap_encryption
 * @property string $imap_mailbox
 * @property int    $is_enabled
 * @property int    $created_at
 * @property int    $updated_at
 *
 * @property Users $user
 */
class UserImapSettings extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'user_imap_settings';
    }

    public function behaviors(): array
    {
        return [TimestampBehavior::class];
    }

    public function rules(): array
    {
        return [
            [['imap_host', 'imap_user', 'imap_password'], 'required'],
            [['imap_host', 'imap_user'], 'string', 'max' => 255],
            [['imap_password'], 'string', 'max' => 512],
            [['imap_mailbox'], 'string', 'max' => 100],
            [['imap_port'], 'integer', 'min' => 1, 'max' => 65535],
            [['imap_encryption'], 'in', 'range' => ['ssl', 'tls', 'none']],
            [['is_enabled'], 'boolean'],
            [['imap_mailbox'], 'default', 'value' => 'INBOX'],
            [['imap_port'], 'default', 'value' => 993],
            [['imap_encryption'], 'default', 'value' => 'ssl'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'imap_host'       => Yii::t('app', 'IMAP Host'),
            'imap_port'       => Yii::t('app', 'Port'),
            'imap_user'       => Yii::t('app', 'Email / Username'),
            'imap_password'   => Yii::t('app', 'Password / App Password'),
            'imap_encryption' => Yii::t('app', 'Encryption'),
            'imap_mailbox'    => Yii::t('app', 'Mailbox'),
            'is_enabled'      => Yii::t('app', 'Enable automatic import'),
        ];
    }

    public static function getEncryptionOptions(): array
    {
        return [
            'ssl'  => 'SSL/TLS',
            'tls'  => 'STARTTLS',
            'none' => Yii::t('app', 'None'),
        ];
    }

    public function getUser(): \yii\db\ActiveQuery
    {
        return $this->hasOne(Users::class, ['id' => 'user_id']);
    }

    public static function forUser(int $userId): self
    {
        $model = static::findOne(['user_id' => $userId]);
        if (!$model) {
            $model = new static();
            $model->user_id = $userId;
        }
        return $model;
    }

    public function isConfigured(): bool
    {
        return !empty($this->imap_user) && !empty($this->imap_password);
    }
}
