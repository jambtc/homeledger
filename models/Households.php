<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property string $name
 * @property string $currency
 * @property int $fiscal_year_start_month
 * @property int $created_at
 * @property int|null $updated_at
 */
class Households extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'households';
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
            [['name'], 'required'],
            [['fiscal_year_start_month'], 'integer', 'min' => 1, 'max' => 12],
            [['currency'], 'string', 'length' => 3],
            [['name'], 'string', 'max' => 120],
            [['currency'], 'default', 'value' => 'EUR'],
            [['fiscal_year_start_month'], 'default', 'value' => 1],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'name' => Yii::t('app', 'Household'),
            'currency' => Yii::t('app', 'Currency'),
            'fiscal_year_start_month' => Yii::t('app', 'Fiscal year start month'),
            'created_at' => Yii::t('app', 'Created at'),
            'updated_at' => Yii::t('app', 'Updated at'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\HouseholdsQuery(get_called_class());
    }

    public function getCategories()
    {
        return $this->hasMany(BudgetCategories::class, ['household_id' => 'id']);
    }

    public function getTransactions()
    {
        return $this->hasMany(Transactions::class, ['household_id' => 'id']);
    }
}

