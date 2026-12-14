<?php

namespace app\models\query;

use app\models\ImportedTransactions;

class ImportedTransactionsQuery extends \yii\db\ActiveQuery
{
    public function household(int $householdId)
    {
        return $this->andWhere(['household_id' => $householdId]);
    }

    public function toReview()
    {
        return $this->andWhere(['status' => ImportedTransactions::STATUS_TO_REVIEW]);
    }

    public function confirmed()
    {
        return $this->andWhere(['status' => ImportedTransactions::STATUS_CONFIRMED]);
    }
}
