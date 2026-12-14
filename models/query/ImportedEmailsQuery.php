<?php

namespace app\models\query;

use app\models\ImportedEmails;

class ImportedEmailsQuery extends \yii\db\ActiveQuery
{
    public function household(int $householdId)
    {
        return $this->andWhere(['household_id' => $householdId]);
    }

    public function status(string $status)
    {
        return $this->andWhere(['status' => $status]);
    }

    public function pending()
    {
        return $this->andWhere(['status' => [ImportedEmails::STATUS_NEW, ImportedEmails::STATUS_ERROR]]);
    }
}
