<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $accountBalance array{reference:app\models\BalanceReferences|null,amount:string|null,due:string} */
/* @var $currency string */

$canSetBalance = Yii::$app->privilegeRole->can('householder');
$balanceTag = $canSetBalance ? 'a' : 'div';
$balanceOptions = [
    'id' => 'account-balance-card',
    'class' => 'card hl-summary-card text-decoration-none ' . ($accountBalance['amount'] === null ? 'bg-secondary' : 'bg-blue'),
    'title' => $accountBalance['reference'] === null ? null : Yii::t('app', 'Last update: {date}', ['date' => $accountBalance['reference']->observedLabel]),
];
if ($canSetBalance) $balanceOptions['href'] = Url::to(['/balances/update']);
?>
<?= Html::beginTag($balanceTag, $balanceOptions) ?>
    <div class="card-body d-flex justify-content-between align-items-center py-3">
        <div>
            <div class="h4 mb-0"><?= $accountBalance['amount'] === null
                ? Html::encode($canSetBalance ? Yii::t('app', 'Set balance') : Yii::t('app', 'Not set'))
                : Yii::$app->formatter->asCurrency($accountBalance['amount'], $currency) ?></div>
            <div class="small opacity-75"><?= Yii::t('app', 'Account balance') ?></div>
            <?php if ((float)$accountBalance['due'] > 0): ?>
                <div class="small" id="account-balance-due"><?= Html::encode(Yii::t('app', 'To pay: {amount}', ['amount' => Yii::$app->formatter->asCurrency($accountBalance['due'], $currency)])) ?></div>
            <?php endif; ?>
        </div>
        <i class="fas fa-university fa-2x opacity-50"></i>
    </div>
<?= Html::endTag($balanceTag) ?>
