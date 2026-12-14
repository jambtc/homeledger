<?php

declare(strict_types=1);

namespace app\models\search;

use app\models\ImportedTransactions;
use app\models\Transactions;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

class EmailReconciliationSearch extends Model
{
    public $q = '';
    public $from;
    public $to;

    public function rules(): array
    {
        return [
            [['q'], 'trim'],
            [['q'], 'string', 'max' => 255],
            [['from', 'to'], 'date', 'format' => 'php:Y-m-d'],
            ['to', 'compare', 'compareAttribute' => 'from', 'operator' => '>=', 'skipOnEmpty' => true],
        ];
    }

    public function search(array $params, ImportedTransactions $draft): ActiveDataProvider
    {
        if ($draft->transaction_date) {
            $date = new \DateTimeImmutable($draft->transaction_date);
            $this->from = $date->modify('-90 days')->format('Y-m-d');
            $this->to = $date->modify('+90 days')->format('Y-m-d');
        }
        $query = Transactions::find()
            // The detected direction may be wrong: the exact amount is the match, same-type movements come first.
            ->where(['household_id' => $draft->household_id, 'amount' => $draft->amount])
            ->with(['category', 'subcategory']);
        $provider = new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 20], 'sort' => false]);
        $this->load($params);
        if (!$this->validate() || $draft->amount === null) {
            $query->andWhere('0=1');
            return $provider;
        }
        $query->andFilterWhere(['>=', 'transaction_date', $this->from])
            ->andFilterWhere(['<=', 'transaction_date', $this->to])
            ->andFilterWhere(['like', 'description', $this->q]);
        $query->addOrderBy(new Expression('CASE WHEN [[type]] = :draftType THEN 0 ELSE 1 END', [':draftType' => $draft->transaction_type]));
        if ($draft->merchant) {
            $query->addOrderBy(new Expression(
                'CASE WHEN LOWER([[description]]) LIKE :merchant THEN 0 ELSE 1 END',
                [':merchant' => '%' . strtr(mb_strtolower($draft->merchant), ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%']
            ));
        }
        if ($draft->transaction_date) {
            $query->addOrderBy(new Expression('ABS(DATEDIFF([[transaction_date]], :draftDate))', [':draftDate' => $draft->transaction_date]));
        }
        $query->addOrderBy(['transaction_date' => SORT_DESC, 'id' => SORT_DESC]);
        return $provider;
    }
}
