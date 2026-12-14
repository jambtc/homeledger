<?php

namespace app\models\query;

class BudgetCategoriesQuery extends \yii\db\ActiveQuery
{
    public function active()
    {
        return $this->andWhere(['is_active' => 1]);
    }

    public function household(int $householdId)
    {
        return $this->andWhere(['household_id' => $householdId]);
    }
}

