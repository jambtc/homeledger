<?php

namespace app\models\query;

/**
 * This is the ActiveQuery class for [[\app\models\Roles]].
 *
 * @see \app\models\Roles
 */
class RolesQuery extends \yii\db\ActiveQuery
{
    public function byLevelLowerThen($level)
    {
        return $this->andWhere('[[level]]<=' . $level);
    }

    public function byLevelUpperThen($levelMin, $levelMax)
    {
        return $this->andWhere(['between', 'level', $levelMin, $levelMax]);
    }

    public function noUser()
    {
        return $this->andWhere('[[level]]>0');
    }

    public function byUser()
    {
        return $this->andWhere('[[level]]=0');
    }

    /**
     * {@inheritdoc}
     * @return \app\models\Roles[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return \app\models\Roles|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
