<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property int $household_id
 * @property int|null $parent_id
 * @property string $type
 * @property string $name
 * @property string $slug
 * @property int $sort_order
 * @property int $is_active
 * @property int $grid_visible
 * @property int $created_at
 * @property int|null $updated_at
 */
class BudgetCategories extends \yii\db\ActiveRecord
{
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';
    public const TYPE_BOTH = 'both';

    public static function tableName()
    {
        return 'budget_categories';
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
            [['household_id', 'type', 'name', 'slug'], 'required'],
            [['household_id', 'parent_id', 'sort_order', 'is_active', 'grid_visible'], 'integer'],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['name'], 'string', 'max' => 120],
            [['slug'], 'string', 'max' => 140],
            [['sort_order'], 'default', 'value' => 0],
            [['is_active'], 'default', 'value' => 1],
            [['grid_visible'], 'default', 'value' => 1],
            [['household_id'], 'exist', 'skipOnError' => true, 'targetClass' => Households::class, 'targetAttribute' => ['household_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'household_id' => Yii::t('app', 'Household'),
            'parent_id' => Yii::t('app', 'Macro area'),
            'type' => Yii::t('app', 'Type'),
            'name' => Yii::t('app', 'Name'),
            'slug' => Yii::t('app', 'Slug'),
            'sort_order' => Yii::t('app', 'Sort order'),
            'is_active' => Yii::t('app', 'Active'),
            'grid_visible' => Yii::t('app', 'Visible in grid'),
        ];
    }

    public static function getTypeOptions(): array
    {
        return [
            self::TYPE_INCOME => Yii::t('app', 'Income'),
            self::TYPE_EXPENSE => Yii::t('app', 'Expense'),
            self::TYPE_BOTH => Yii::t('app', 'Both'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\BudgetCategoriesQuery(get_called_class());
    }

    public function getHousehold()
    {
        return $this->hasOne(Households::class, ['id' => 'household_id']);
    }

    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    public function getChildren()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }
}
