<?php

namespace app\models\query;

use app\components\AppSettings;
use app\models\Users;
use Yii;

/**
 * This is the ActiveQuery class for [[\app\models\Users]].
 *
 * @see \app\models\Users
 */
class UsersQuery extends \yii\db\ActiveQuery
{
    /**
     * Restituisce solo gli scaduti
     *
     * @return EventsQuery
     */
    public function unsubscribed()
    {
        // Date boundaries
        $expiringDays = AppSettings::get('userExpiryDays');
        $in30days = date('Y-m-d', strtotime('+' . $expiringDays . ' days'));

        return $this->andWhere(['>=', 'unsubscribe_date', $in30days]);
    }

    public function isVisitor()
    {
        return $this->joinWith('privilege')->andWhere(['roles.level' => \app\rbac\PrivilegeRole::USER]);
    }

    public function isAdministrator()
    {
        return $this->joinWith('privilege')->andWhere(['roles.level' => \app\rbac\PrivilegeRole::ADMINISTRATOR]);
    }

    public function isWebmaster()
    {
        return $this->joinWith('privilege')->andWhere(['roles.level' => \app\rbac\PrivilegeRole::ADMINISTRATOR]);
    }

    public function active()
    {
        return $this->andWhere([
            'users.is_active' => Users::STATUS_ACCOUNT_ACTIVE
        ]);
    }

    public function isActive()
    {
        return $this->andWhere([
            'users.is_active' => Users::STATUS_ACCOUNT_ACTIVE
        ]);
    }

    // public function isAuthorized()
    // {
    //     return $this->andWhere([
    //         'users.is_authorized' => 1
    //     ]);
    // }

    public function isNotMe()
    {
        return $this->andWhere([
            'not', ['users.id' => Yii::$app->user->identity->id]
        ]);
    }

    
    /**
     * {@inheritdoc}
     * @return \app\models\Users[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return \app\models\Users|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
