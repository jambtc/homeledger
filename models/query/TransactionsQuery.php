<?php

namespace app\models\query;

use app\models\Transactions;

class TransactionsQuery extends \yii\db\ActiveQuery
{
    private bool $includeMerged = false;

    public function withMerged(): self
    {
        $this->includeMerged = true;
        return $this;
    }

    public function prepare($builder)
    {
        if (!$this->includeMerged) {
            [, $alias] = $this->getTableNameAndAlias();
            // Scope at preparation time so where() cannot remove it, without mutating reusable queries.
            $scoped = clone $this;
            $scoped->includeMerged = true;
            $scoped->andWhere([$alias . '.merged_into_id' => null]);
            return $scoped->prepare($builder);
        }
        return parent::prepare($builder);
    }

    /** Everything PaymentEvidence::state() reads, loaded once for the whole list. */
    public function withPaymentState(): self
    {
        return $this->with(['activeMerge', 'payment', 'mergedMovements.payment', 'emailEvidence.importedEmail' => static function ($query) {
            $query->select(['id', 'household_id', 'subject']);
        }]);
    }

    public function household(int $householdId)
    {
        return $this->andWhere(['household_id' => $householdId]);
    }

    public function income()
    {
        return $this->andWhere(['type' => Transactions::TYPE_INCOME]);
    }

    public function expense()
    {
        return $this->andWhere(['type' => Transactions::TYPE_EXPENSE]);
    }
}

