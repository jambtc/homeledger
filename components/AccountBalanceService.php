<?php

declare(strict_types=1);

namespace app\components;

use app\models\BalanceReferences;
use app\models\Households;
use app\models\ImportedTransactions;
use app\models\TransactionPayments;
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
     * Expenses still to pay are left out and reported as `due`; a paid bill counts from its payment day (SIP-051).
     *
     * @return array{reference:BalanceReferences|null,amount:string|null,due:string}
     */
    public function summary(int $household, ?string $today = null): array
    {
        $reference = $this->latest($household);
        if ($reference === null) return ['reference' => null, 'amount' => null, 'due' => '0.00'];
        if ($reference->currency !== Households::findOne($household)->currency) return ['reference' => $reference, 'amount' => null, 'due' => '0.00'];
        $today ??= BalanceReferences::now()->format('Y-m-d');
        $day = substr($reference->observed_at, 0, 10);
        $delta = Transactions::find()
            ->select(new Expression("COALESCE(SUM(CASE WHEN [[type]] = 'income' THEN [[amount]] ELSE -[[amount]] END), 0)"))
            ->where(['household_id' => $household])
            ->andWhere(['<=', 'transaction_date', $today])
            ->andWhere(['or', ['>', 'transaction_date', $day], ['and', ['transaction_date' => $day], ['>=', 'created_at', $reference->observedTimestamp]]])
            ->andWhere(['not', $this->needsPaymentState($household)])
            ->scalar();
        $amount = bcadd((string)$reference->amount, (string)$delta, 2);

        $counts = static fn(string $date, int $since): bool => $date <= $today
            && ($date > $day || ($date === $day && $since >= $reference->observedTimestamp));
        $due = '0.00';
        $movements = Transactions::find()->withPaymentState()->where(['household_id' => $household])->andWhere($this->needsPaymentState($household));
        foreach ($movements->each() as $movement) {
            $state = PaymentEvidence::state($movement);
            if ($state['status'] === PaymentEvidence::DUE) {
                if ($counts($movement->transaction_date, $state['since'])) $due = bcadd($due, (string)$movement->amount, 2);
            } elseif ($counts((string)$state['date'], $state['since'])) {
                $amount = bcsub($amount, (string)$movement->amount, 2);
            }
        }
        return ['reference' => $reference, 'amount' => $amount, 'due' => $due];
    }

    /** Expenses that may be unpaid, or paid on a day other than their own; all the others are summed in SQL. */
    private function needsPaymentState(int $household): array
    {
        $evidence = ImportedTransactions::find()->select('transaction_id')
            ->where(['household_id' => $household])->andWhere(['not', ['transaction_id' => null]]);
        $chosen = Transactions::find()->withMerged()->alias('m')
            ->select(new Expression('COALESCE([[m.merged_into_id]], [[m.id]])'))
            ->innerJoin(['p' => TransactionPayments::tableName()], '[[p.transaction_id]] = [[m.id]]')
            ->where(['m.household_id' => $household]);
        return ['and', ['type' => Transactions::TYPE_EXPENSE],
            ['or', ['source' => Transactions::SOURCE_EMAIL_IMPORT], ['in', 'id', $evidence], ['in', 'id', $chosen]]];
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
