<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;

class InstallmentPlans extends \yii\db\ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    public static function tableName()
    {
        return 'installment_plans';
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
            [['household_id', 'category_id', 'name', 'amount', 'start_date'], 'required'],
            [['household_id', 'category_id', 'subcategory_id', 'day_of_month', 'created_by'], 'integer'],
            [['amount'], 'number', 'min' => 0],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['notes'], 'string'],
            [['name'], 'string', 'max' => 160],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['day_of_month'], 'default', 'value' => 1],
            [['day_of_month'], 'integer', 'min' => 1, 'max' => 31],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'household_id' => Yii::t('app', 'Household'),
            'category_id' => Yii::t('app', 'Macro area'),
            'subcategory_id' => Yii::t('app', 'Subcategory'),
            'name' => Yii::t('app', 'Name'),
            'amount' => Yii::t('app', 'Amount'),
            'start_date' => Yii::t('app', 'Start date'),
            'end_date' => Yii::t('app', 'End date'),
            'day_of_month' => Yii::t('app', 'Day of month'),
            'status' => Yii::t('app', 'Status'),
            'notes' => Yii::t('app', 'Notes'),
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_ACTIVE => Yii::t('app', 'Active'),
            self::STATUS_CLOSED => Yii::t('app', 'Closed'),
        ];
    }

    public function getCategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'category_id']);
    }

    public function getSubcategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'subcategory_id']);
    }

    public function getHousehold()
    {
        return $this->hasOne(Households::class, ['id' => 'household_id']);
    }

    public function getTransactions()
    {
        return $this->hasMany(Transactions::class, ['installment_plan_id' => 'id']);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getGeneratedCount(): int
    {
        return (int)$this->getTransactions()->count();
    }

    public function getNextDueDate(): ?string
    {
        $last = Transactions::find()->withMerged()
            ->where(['installment_plan_id' => $this->id])
            ->orderBy(['transaction_date' => SORT_DESC])
            ->select('transaction_date')
            ->scalar();

        if ($last === false) {
            return $this->start_date;
        }

        $next = date('Y-m-d', strtotime((string)$last . ' +1 month'));
        if ($this->end_date !== null && $next > $this->end_date) {
            return null;
        }

        return $next;
    }

    public static function find()
    {
        return new \app\models\query\InstallmentPlansQuery(get_called_class());
    }
}

