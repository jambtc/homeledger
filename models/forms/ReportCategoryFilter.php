<?php

declare(strict_types=1);

namespace app\models\forms;

use app\models\BudgetCategories;
use Yii;
use yii\base\Model;

final class ReportCategoryFilter extends Model
{
    public $category_id;
    public $subcategory_id;

    public function rules(): array
    {
        return [[['category_id', 'subcategory_id'], 'validateIdentifier', 'skipOnEmpty' => false]];
    }

    public function validateIdentifier(string $attribute): void
    {
        $value = $this->$attribute;
        if ($value === null || $value === '') {
            $this->$attribute = null;
            return;
        }
        if ((!is_int($value) && !is_string($value)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value)
            || (int)$value > 2147483647) {
            $this->addError($attribute, Yii::t('app', 'Invalid report category selection.'));
            return;
        }
        $this->$attribute = (int)$value;
    }

    public function validateForHousehold(int $householdId): bool
    {
        if (!$this->validate()) return false;
        if ($this->category_id !== null && !BudgetCategories::find()->where([
            'id' => $this->category_id, 'household_id' => $householdId, 'parent_id' => null, 'is_active' => 1,
        ])->exists()) {
            $this->addError('category_id', Yii::t('app', 'Invalid report category selection.'));
        }
        if ($this->subcategory_id !== null && ($this->category_id === null || !BudgetCategories::find()->where([
            'id' => $this->subcategory_id, 'household_id' => $householdId, 'parent_id' => $this->category_id, 'is_active' => 1,
        ])->exists())) {
            $this->addError('subcategory_id', Yii::t('app', 'Invalid report category selection.'));
        }
        return !$this->hasErrors();
    }
}
