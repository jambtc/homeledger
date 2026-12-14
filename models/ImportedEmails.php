<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use app\models\Users;

/**
 * @property int $id
 * @property int $household_id
 * @property int|null $user_id
 * @property string $message_id
 * @property string $from_email
 * @property string|null $from_name
 * @property string $subject
 * @property string|null $body_text
 * @property string|null $body_html
 * @property int $received_at
 * @property bool $has_attachments
 * @property string $status
 * @property string|null $error_message
 * @property int $created_at
 * @property int $updated_at
 */
class ImportedEmails extends \yii\db\ActiveRecord
{
    public const STATUS_NEW = 'new';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PARSED = 'parsed';
    public const STATUS_IGNORED = 'ignored';
    public const STATUS_ERROR = 'error';
    public const STATUS_DUPLICATE = 'duplicate';

    public static function tableName()
    {
        return 'imported_emails';
    }

    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    public function rules()
    {
        return [
            [['household_id', 'message_id', 'from_email', 'subject', 'received_at'], 'required'],
            [['household_id', 'received_at'], 'integer'],
            [['has_attachments'], 'boolean'],
            [['body_text', 'body_html', 'error_message'], 'string'],
            [['message_id', 'from_email', 'from_name', 'subject'], 'string', 'max' => 512],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_NEW],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'household_id' => Yii::t('app', 'Household'),
            'message_id' => Yii::t('app', 'Message ID'),
            'from_email' => Yii::t('app', 'From'),
            'from_name' => Yii::t('app', 'Sender name'),
            'subject' => Yii::t('app', 'Subject'),
            'received_at' => Yii::t('app', 'Received at'),
            'status' => Yii::t('app', 'Status'),
            'error_message' => Yii::t('app', 'Error'),
            'created_at' => Yii::t('app', 'Created at'),
            'updated_at' => Yii::t('app', 'Updated at'),
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_NEW => Yii::t('app', 'New'),
            self::STATUS_PROCESSING => Yii::t('app', 'Processing'),
            self::STATUS_PARSED => Yii::t('app', 'Parsed'),
            self::STATUS_IGNORED => Yii::t('app', 'Ignored'),
            self::STATUS_ERROR => Yii::t('app', 'Error'),
            self::STATUS_DUPLICATE => Yii::t('app', 'Duplicate'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\ImportedEmailsQuery(get_called_class());
    }

    public function getHousehold()
    {
        return $this->hasOne(Households::class, ['id' => 'household_id']);
    }

    public function getUser()
    {
        return $this->hasOne(Users::class, ['id' => 'user_id']);
    }

    public function getDrafts()
    {
        return $this->hasMany(ImportedTransactions::class, ['imported_email_id' => 'id']);
    }

    public function getStatusLabel(): string
    {
        return self::getStatusOptions()[$this->status] ?? $this->status;
    }
}
