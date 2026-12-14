<?php

declare(strict_types=1);

namespace app\components;

use app\models\BalanceReferences;
use app\models\Households;
use app\models\Transactions;
use app\models\Users;
use app\models\forms\BalanceReferenceForm;
use yii\db\Expression;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use Yii;

final class AccountBalanceService
{
    public function latest(int $household): ?BalanceReferences
    {
        return BalanceReferences::find()->where(['household_id' => $household])->orderBy(['id' => SORT_DESC])->one();
    }

    /**
     * Reference amount plus incomes minus expenses recorded after it, up to today.
     * Movements dated before the reference day, or entered on that day before it, are already in the amount.
     */
    public function summary(int $household, ?string $today = null): array
    {
        $reference = $this->latest($household);
        if ($reference === null) return ['reference' => null, 'amount' => null];
        if ($reference->currency !== Households::findOne($household)->currency) return ['reference' => $reference, 'amount' => null];
        $today ??= BalanceReferences::now()->format('Y-m-d');
        $day = substr($reference->observed_at, 0, 10);
        $delta = Transactions::find()
            ->select(new Expression("COALESCE(SUM(CASE WHEN [[type]] = 'income' THEN [[amount]] ELSE -[[amount]] END), 0)"))
            ->where(['household_id' => $household])
            ->andWhere(['<=', 'transaction_date', $today])
            ->andWhere(['or', ['>', 'transaction_date', $day], ['and', ['transaction_date' => $day], ['>=', 'created_at', $reference->observedTimestamp]]])
            ->scalar();
        return ['reference' => $reference, 'amount' => bcadd((string)$reference->amount, (string)$delta, 2)];
    }

    public function saveReference(int $household, int $user, BalanceReferenceForm $form): BalanceReferences
    {
        $actor = Users::find()->where(['id' => $user, 'household_id' => $household, 'is_active' => Users::STATUS_ACCOUNT_ACTIVE])->one();
        if ($actor === null || (int)($actor->privilege->level ?? 0) < \app\rbac\PrivilegeRole::HOUSEHOLDER) throw new ForbiddenHttpException();
        if (!$form->validate()) throw new BadRequestHttpException(Yii::t('app', 'Invalid balance reference.'));
        $reference = new BalanceReferences([
            'household_id' => $household, 'amount' => $form->amount, 'currency' => Households::findOne($household)->currency,
            'observed_at' => BalanceReferences::now()->format('Y-m-d H:i:s'), 'created_by' => $user, 'created_at' => time(),
        ]);
        $reference->save(false);
        return $reference;
    }
}
