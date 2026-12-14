<?php

namespace app\models\search;

use app\models\ImportedTransactions;
use yii\data\ActiveDataProvider;

class ImportedTransactionsSearch extends ImportedTransactions
{
    public function rules()
    {
        return [
            [['household_id', 'imported_email_id', 'category_id', 'subcategory_id'], 'integer'],
            [['status', 'transaction_type', 'description', 'merchant'], 'safe'],
        ];
    }

    public function search(array $params, ?int $householdId = null): ActiveDataProvider
    {
        $query = ImportedTransactions::find()
            ->with(['importedEmail', 'category', 'subcategory'])
            ->andWhere(['status' => [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE]]);

        if ($householdId !== null) {
            $query->household($householdId);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'status' => $this->status,
            'transaction_type' => $this->transaction_type,
            'category_id' => $this->category_id,
            'subcategory_id' => $this->subcategory_id,
        ]);

        $query->andFilterWhere(['like', 'description', $this->description]);
        $query->andFilterWhere(['like', 'merchant', $this->merchant]);

        return $dataProvider;
    }

    public function formName()
    {
        return 'ImportedTransactionsSearch';
    }
}
