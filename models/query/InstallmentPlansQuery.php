<?php

namespace app\models\query;

class InstallmentPlansQuery extends \yii\db\ActiveQuery
{
    public function household(int $householdId)
    {
        return $this->andWhere(['household_id' => $householdId]);
    }
}

