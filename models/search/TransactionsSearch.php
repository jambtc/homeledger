<?php

namespace app\models\search;

use app\models\Transactions;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class TransactionsSearch extends Transactions
{
    public $date_from;
    public $date_to;
    public $only_mine = false;

    public function rules()
    {
        return [
            [['household_id', 'category_id', 'subcategory_id'], 'integer'],
            [['type', 'source', 'description', 'date_from', 'date_to'], 'safe'],
            ['only_mine', 'boolean'],
        ];
    }

    public function search(array $params, ?int $householdId = null): ActiveDataProvider
    {
        $query = Transactions::find()->with(['activeMerge', 'emailEvidence.importedEmail' => static function ($query) {
            $query->select(['id', 'household_id', 'subject']);
        }]);

        if ($householdId !== null) {
            $query->household($householdId);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['transaction_date' => SORT_DESC, 'id' => SORT_DESC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'household_id' => $this->household_id,
            'type' => $this->type,
            'category_id' => $this->category_id,
            'subcategory_id' => $this->subcategory_id,
            'source' => $this->source,
        ]);

        $query->andFilterWhere(['like', 'description', $this->description]);

        if ($this->date_from) {
            $query->andWhere(['>=', 'transaction_date', $this->date_from]);
        }

        if ($this->date_to) {
            $query->andWhere(['<=', 'transaction_date', $this->date_to]);
        }

        if ($this->only_mine && !Yii::$app->user->isGuest) {
            $query->andWhere(['created_by' => (int)Yii::$app->user->id]);
        }

        return $dataProvider;
    }

    public function formName()
    {
        return 'TransactionsSearch';
    }
}

