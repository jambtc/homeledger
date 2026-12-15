<?php

use app\components\PaymentEvidence;
use app\controllers\TransactionsController;
use app\models\BalanceReferences;
use app\models\Transactions;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $movement Transactions */

$status = PaymentEvidence::movement($movement);
$badge = $this->render('_paymentStatus', ['status' => $status]);
if ($movement->type !== Transactions::TYPE_EXPENSE) {
    echo $badge;
    return;
}
$isDue = $status === PaymentEvidence::DUE;
$today = BalanceReferences::now()->format('Y-m-d');
$filters = array_intersect_key(Yii::$app->request->queryParams, array_flip(TransactionsController::LIST_PARAMS));
?>
<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-link p-0 border-0 payment-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside"
        data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false"
        title="<?= Html::encode(Yii::t('app', 'Change payment status')) ?>"><?= $badge ?></button>
    <div class="dropdown-menu p-3">
        <?= Html::beginForm(['payment'] + $filters, 'post', ['class' => 'payment-form']) ?>
            <?= Html::hiddenInput('PaymentStatusForm[id]', (string)$movement->id) ?>
            <?= Html::hiddenInput('PaymentStatusForm[status]', $isDue ? PaymentEvidence::PAID : PaymentEvidence::DUE) ?>
            <?php if ($isDue): ?>
                <label class="form-label d-block mb-2"><?= Yii::t('app', 'Payment date') ?>
                    <input type="date" name="PaymentStatusForm[paid_on]" class="form-control form-control-sm mt-1" value="<?= $today ?>" max="<?= $today ?>" required>
                </label>
            <?php endif; ?>
            <button type="submit" class="btn btn-sm w-100 <?= $isDue ? 'btn-success' : 'btn-warning' ?>"><?= Yii::t('app', $isDue ? 'Mark as paid' : 'Mark as to pay') ?></button>
        <?= Html::endForm() ?>
    </div>
</div>
