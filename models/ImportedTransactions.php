<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property int $household_id
 * @property int $imported_email_id
 * @property string $transaction_type
 * @property string|null $transaction_date
 * @property string|null $amount
 * @property string $currency
 * @property string|null $description
 * @property string|null $merchant
 * @property int|null $category_id
 * @property int|null $subcategory_id
 * @property string|null $raw_extract
 * @property string $status
 * @property int|null $transaction_id
 * @property int|null $confirmed_by
 * @property int|null $confirmed_at
 * @property int $created_at
 * @property int $updated_at
 */
class ImportedTransactions extends \yii\db\ActiveRecord
{
    public const STATUS_TO_REVIEW = 'to_review';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_DUPLICATE = 'duplicate';
    public const STATUS_LINKED = 'linked';

    public static function tableName()
    {
        return 'imported_transactions';
    }

    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    public function rules()
    {
        return [
            [['household_id', 'imported_email_id', 'transaction_type'], 'required'],
            [['household_id', 'imported_email_id', 'category_id', 'subcategory_id', 'transaction_id', 'confirmed_by', 'confirmed_at'], 'integer'],
            [['amount'], 'number', 'min' => 0],
            [['raw_extract'], 'string'],
            [['transaction_date'], 'date', 'format' => 'php:Y-m-d'],
            [['transaction_type'], 'in', 'range' => array_keys(Transactions::getTypeOptions())],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_TO_REVIEW],
            [['currency'], 'string', 'max' => 3],
            [['currency'], 'default', 'value' => 'EUR'],
            [['description', 'merchant'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'household_id' => Yii::t('app', 'Household'),
            'imported_email_id' => Yii::t('app', 'Email'),
            'transaction_type' => Yii::t('app', 'Type'),
            'transaction_date' => Yii::t('app', 'Date'),
            'amount' => Yii::t('app', 'Amount'),
            'currency' => Yii::t('app', 'Currency'),
            'description' => Yii::t('app', 'Description'),
            'merchant' => Yii::t('app', 'Merchant'),
            'category_id' => Yii::t('app', 'Macro area'),
            'subcategory_id' => Yii::t('app', 'Subcategory'),
            'status' => Yii::t('app', 'Status'),
            'confirmed_at' => Yii::t('app', 'Confirmed at'),
            'created_at' => Yii::t('app', 'Created at'),
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_TO_REVIEW => Yii::t('app', 'To review'),
            self::STATUS_CONFIRMED => Yii::t('app', 'Confirmed'),
            self::STATUS_REJECTED => Yii::t('app', 'Rejected'),
            self::STATUS_DUPLICATE => Yii::t('app', 'Duplicate'),
            self::STATUS_LINKED => Yii::t('app', 'Linked to movement'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\ImportedTransactionsQuery(get_called_class());
    }

    public function getImportedEmail()
    {
        return $this->hasOne(ImportedEmails::class, ['id' => 'imported_email_id', 'household_id' => 'household_id']);
    }

    public function getCategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'category_id']);
    }

    public function getSubcategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'subcategory_id']);
    }

    public function getTransaction()
    {
        return $this->hasOne(Transactions::class, ['id' => 'transaction_id']);
    }

    public function getConfirmedByUser()
    {
        return $this->hasOne(Users::class, ['id' => 'confirmed_by']);
    }

    public function getStatusLabel(): string
    {
        return self::getStatusOptions()[$this->status] ?? $this->status;
    }
}
