<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $form app\models\forms\BalanceReferenceForm */
/* @var $household app\models\Households */
/* @var $summary array */

$this->title = Yii::t('app', 'Account balance');
?>
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-wallet"></i> <?= Html::encode($this->title) ?></h3>
            </div>
            <div class="card-body">
                <?php if ($summary['reference'] !== null): ?>
                    <p class="text-secondary"><?= Html::encode(Yii::t('app', 'Last update: {date}', ['date' => $summary['reference']->observedLabel])) ?></p>
                <?php endif; ?>
                <?php $widget = ActiveForm::begin(['id' => 'balance-reference-form']); ?>
                <?= $widget->field($form, 'amount')->textInput(['inputmode' => 'decimal', 'autofocus' => true])->hint(Yii::t('app', 'From now on, incomes and expenses you record update it automatically.'))->label(Yii::t('app', 'Current account balance ({currency})', ['currency' => Html::encode($household->currency)])) ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?= Html::a(Yii::t('app', 'Cancel'), ['/site/dashboard'], ['class' => 'btn btn-outline-secondary']) ?>
                    <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
