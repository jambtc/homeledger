<?php

declare(strict_types=1);

namespace app\components;

use app\models\forms\PaymentStatusForm;
use app\models\ImportedTransactions;
use app\models\TransactionPayments;
use app\models\Transactions;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/** Changes to the payment status of an expense made by the user (SIP-051). */
final class MovementPaymentService
{
    public function change(int $household, int $user, PaymentStatusForm $form): void
    {
        if (!$form->validate()) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid payment status.'));
        }
        $movement = Transactions::find()->withPaymentState()->where(['id' => (int)$form->id, 'household_id' => $household])->one();
        if ($movement === null) {
            throw new NotFoundHttpException();
        }
        if ($movement->type !== Transactions::TYPE_EXPENSE) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid payment status.'));
        }
        $automatic = PaymentEvidence::state($movement, false)['status'];
        if ($form->status === $automatic) {
            // Back to the automatic status: later receipts and links keep working.
            TransactionPayments::deleteAll(['transaction_id' => $movement->id, 'household_id' => $household]);
            // A paid choice made on a merged duplicate would still win over the automatic status.
            $movement = Transactions::find()->withPaymentState()->where(['id' => $movement->id])->one();
        }
        if ($form->status !== PaymentEvidence::movement($movement)) {
            $this->store($movement, $user, $form->status, $form->status === PaymentEvidence::PAID ? $form->paid_on : null);
        }
        Yii::info(sprintf('user #%d set movement #%d as %s', $user, $movement->id, $form->status), __METHOD__);
    }

    /** Deleting an email is housekeeping: it must not change the payment status, nor the balance. */
    public function deleteEmailEvidence(int $household, int $user, int $emailId): void
    {
        $ids = ImportedTransactions::find()->select('transaction_id')
            ->where(['imported_email_id' => $emailId, 'household_id' => $household])
            ->andWhere(['not', ['transaction_id' => null]])
            ->column();
        $find = static fn(): array => Transactions::find()->withPaymentState()
            ->where(['id' => $ids, 'household_id' => $household, 'type' => Transactions::TYPE_EXPENSE])
            ->indexBy('id')->all();
        $before = array_map(static fn(Transactions $movement): array => PaymentEvidence::state($movement), $find());
        ImportedTransactions::deleteAll(['imported_email_id' => $emailId, 'household_id' => $household]);
        foreach ($find() as $id => $movement) {
            $after = PaymentEvidence::state($movement);
            if ($after['status'] !== $before[$id]['status'] || $after['date'] !== $before[$id]['date']) {
                $this->store($movement, $user, $before[$id]['status'], $before[$id]['date']);
            }
        }
    }

    private function store(Transactions $movement, int $user, string $status, ?string $paidOn): void
    {
        $values = ['household_id' => $movement->household_id, 'status' => $status, 'paid_on' => $paidOn, 'updated_by' => $user, 'updated_at' => time()];
        Yii::$app->db->createCommand()->upsert(TransactionPayments::tableName(), ['transaction_id' => $movement->id] + $values, $values)->execute();
    }
}
