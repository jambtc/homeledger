<?php

namespace app\models;

use app\models\Users;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property int $household_id
 * @property string $type
 * @property string $transaction_date
 * @property string $amount
 * @property int $category_id
 * @property int|null $subcategory_id
 * @property string|null $description
 * @property string|null $notes
 * @property string $source
 * @property int|null $import_run_id
 * @property int|null $installment_plan_id
 * @property int|null $created_by
 * @property int $created_at
 * @property int|null $updated_at
 * @property int|null $merged_into_id
 * @property int $revision
 */
class Transactions extends \yii\db\ActiveRecord
{
    public function optimisticLock()
    {
        return 'revision';
    }

    public function isMergeLocked(): bool
    {
        if ($this->isNewRecord) return false;
        return self::find()->withMerged()->where(['id' => $this->id])->andWhere(['not', ['merged_into_id' => null]])->exists()
            || TransactionMerges::find()->where(['household_id' => $this->household_id, 'primary_transaction_id' => $this->id, 'undone_at' => null])->exists();
    }

    public function beforeSave($insert)
    {
        if (!$insert && $this->isMergeLocked()) {
            $this->addError('amount', Yii::t('app', 'Undo the merge before changing this movement.'));
            return false;
        }
        return parent::beforeSave($insert);
    }

    public function beforeDelete()
    {
        return !$this->isMergeLocked() && parent::beforeDelete();
    }

    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_IMPORT = 'import';
    public const SOURCE_INSTALLMENT = 'installment';
    public const SOURCE_EMAIL_IMPORT = 'email_import';

    public static function tableName()
    {
        return 'transactions';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [['household_id', 'type', 'transaction_date', 'amount', 'category_id'], 'required'],
            [['household_id', 'category_id', 'subcategory_id', 'import_run_id', 'installment_plan_id', 'created_by'], 'integer'],
            [['transaction_date'], 'date', 'format' => 'php:Y-m-d'],
            [['amount'], 'number', 'min' => 0],
            [['notes'], 'string'],
            [['description'], 'string', 'max' => 255],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['source'], 'in', 'range' => array_keys(self::getSourceOptions())],
            [['source'], 'default', 'value' => self::SOURCE_MANUAL],
            [['household_id'], 'exist', 'skipOnError' => true, 'targetClass' => Households::class, 'targetAttribute' => ['household_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => BudgetCategories::class, 'targetAttribute' => ['category_id' => 'id']],
            [['subcategory_id'], 'exist', 'skipOnError' => true, 'targetClass' => BudgetCategories::class, 'targetAttribute' => ['subcategory_id' => 'id']],
            [['import_run_id'], 'exist', 'skipOnError' => true, 'targetClass' => ImportRuns::class, 'targetAttribute' => ['import_run_id' => 'id']],
            [['installment_plan_id'], 'exist', 'skipOnError' => true, 'targetClass' => InstallmentPlans::class, 'targetAttribute' => ['installment_plan_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => Users::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'household_id' => Yii::t('app', 'Household'),
            'type' => Yii::t('app', 'Type'),
            'transaction_date' => Yii::t('app', 'Date'),
            'amount' => Yii::t('app', 'Amount'),
            'category_id' => Yii::t('app', 'Macro area'),
            'subcategory_id' => Yii::t('app', 'Subcategory'),
            'description' => Yii::t('app', 'Description'),
            'notes' => Yii::t('app', 'Notes'),
            'source' => Yii::t('app', 'Source'),
            'created_by' => Yii::t('app', 'Created by'),
            'created_at' => Yii::t('app', 'Created at'),
            'updated_at' => Yii::t('app', 'Updated at'),
        ];
    }

    public static function getTypeOptions(): array
    {
        return [
            self::TYPE_INCOME => Yii::t('app', 'Income'),
            self::TYPE_EXPENSE => Yii::t('app', 'Expense'),
        ];
    }

    public static function getSourceOptions(): array
    {
        return [
            self::SOURCE_MANUAL => Yii::t('app', 'Manual'),
            self::SOURCE_IMPORT => Yii::t('app', 'Import'),
            self::SOURCE_INSTALLMENT => Yii::t('app', 'Installment'),
            self::SOURCE_EMAIL_IMPORT => Yii::t('app', 'Email Import'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\TransactionsQuery(get_called_class());
    }

    public function getHousehold()
    {
        return $this->hasOne(Households::class, ['id' => 'household_id']);
    }

    public function getActiveMerge()
    {
        return $this->hasOne(TransactionMerges::class, ['primary_transaction_id' => 'id', 'household_id' => 'household_id'])
            ->andWhere(['undone_at' => null]);
    }

    public function getPayment()
    {
        return $this->hasOne(TransactionPayments::class, ['transaction_id' => 'id', 'household_id' => 'household_id']);
    }

    /** Duplicates currently merged into this movement. */
    public function getMergedMovements()
    {
        return $this->hasMany(self::class, ['merged_into_id' => 'id', 'household_id' => 'household_id'])->withMerged();
    }

    public function getEmailEvidence()
    {
        return $this->hasMany(ImportedTransactions::class, ['transaction_id' => 'id', 'household_id' => 'household_id'])
            ->andWhere(['status' => [ImportedTransactions::STATUS_CONFIRMED, ImportedTransactions::STATUS_LINKED]])
            ->with('importedEmail')
            ->orderBy(['confirmed_at' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getCreatedByUser()
    {
        return $this->hasOne(Users::class, ['id' => 'created_by']);
    }

    public function getCategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'category_id']);
    }

    public function getSubcategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'subcategory_id']);
    }
}
