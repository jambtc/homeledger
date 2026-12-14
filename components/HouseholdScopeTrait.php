<?php

declare(strict_types=1);

namespace app\components;

use app\models\Households;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\web\NotFoundHttpException;

trait HouseholdScopeTrait
{
    protected function resolveCurrentHousehold(): Households
    {
        $householdId = (int)(Yii::$app->user->identity->household_id ?? 0);
        if ($householdId <= 0) {
            throw new NotFoundHttpException(Yii::t('app', 'No household assigned to your account.'));
        }

        $household = Households::findOne($householdId);
        if ($household === null) {
            throw new NotFoundHttpException(Yii::t('app', 'No household available.'));
        }

        return $household;
    }

    /**
     * @template T of ActiveRecord
     * @param class-string<T> $modelClass
     * @return T
     */
    protected function findHouseholdModel(string $modelClass, int $id, ?int $householdId = null): ActiveRecord
    {
        $householdId ??= (int)$this->resolveCurrentHousehold()->id;

        $model = $modelClass::findOne([
            'id' => $id,
            'household_id' => $householdId,
        ]);

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }

        return $model;
    }

    protected function applyHouseholdScope(ActiveQuery $query, ?int $householdId = null, string $column = 'household_id'): ActiveQuery
    {
        $householdId ??= (int)$this->resolveCurrentHousehold()->id;
        return $query->andWhere([$column => $householdId]);
    }
}
