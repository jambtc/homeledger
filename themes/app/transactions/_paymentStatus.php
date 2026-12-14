<?php

use app\components\PaymentEvidence;
use yii\helpers\Html;

if ($status === null) return;
$paid = $status !== PaymentEvidence::DUE;
$label = match ($status) {
    PaymentEvidence::COLLECTED => Yii::t('app', 'Collected'),
    PaymentEvidence::PAID => Yii::t('app', 'Paid'),
    default => Yii::t('app', 'To pay'),
};
?>
<span class="badge <?= $paid ? 'bg-success' : 'bg-warning' ?> align-middle" data-payment-status="<?= Html::encode($status) ?>">
    <i class="fas <?= $paid ? 'fa-check-circle' : 'fa-clock' ?> me-1" aria-hidden="true"></i><?= Html::encode($label) ?>
</span>
