<?php

use app\components\PaymentEvidence;
use yii\helpers\Html;

if ($status === null) return;
[$label, $color, $icon] = match ($status) {
    PaymentEvidence::COLLECTED => [Yii::t('app', 'Collected'), 'bg-blue', 'fa-arrow-down'],
    PaymentEvidence::PAID => [Yii::t('app', 'Paid'), 'bg-success', 'fa-check-circle'],
    default => [Yii::t('app', 'To pay'), 'bg-warning', 'fa-clock'],
};
?>
<span class="badge <?= $color ?> align-middle" data-payment-status="<?= Html::encode($status) ?>">
    <i class="fas <?= $icon ?> me-1" aria-hidden="true"></i><?= Html::encode($label) ?>
</span>
