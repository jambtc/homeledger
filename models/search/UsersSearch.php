<?php

namespace app\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Users;

/**
 * UsersSearch represents the model behind the search form of `app\models\Users`.
 */
class UsersSearch extends Users
{
    public $searchUser;

    public $globalSearch;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'is_active', 'role_id'], 'integer'],
            [['username', 'email', 'first_name', 'last_name'], 'safe'],

            // search filters
            [['searchUser', 'globalSearch'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Users::find();

        // add conditions that should always apply here
        // filters: in questo caso usare il nome getter nel model
        $query->joinWith(['role']);

        if (!Yii::$app->privilegeRole->isSysadmin()) {
            $query->andWhere(['users.household_id' => Yii::$app->user->identity->household_id]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'users.is_active' => $this->is_active,
            'users.role_id' => $this->role_id,
        ]);

        $query->andFilterWhere(['like', 'username', $this->username]);

        $query->andFilterWhere(['like', 'email', $this->email]);
        $query->andFilterWhere(['like', 'last_name', $this->last_name]);
        $query->andFilterWhere(['like', 'first_name', $this->first_name]);


        $query->andFilterWhere([
            'or',
            ['like', 'users.first_name', $this->searchUser],
            ['like', 'users.last_name', $this->searchUser]
        ]);


        // globalSearch
        if (!empty($this->globalSearch)) {
            $query->andWhere([
                'or',
                ['like', 'users.first_name', $this->globalSearch],
                ['like', 'users.last_name', $this->globalSearch],
                ['like', 'users.email', $this->globalSearch],
                ['like', 'users.username', $this->globalSearch],
            ]);
        }


        return $dataProvider;
    }
}
