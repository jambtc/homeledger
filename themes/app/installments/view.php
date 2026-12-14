<?php

use app\models\InstallmentPlans;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model InstallmentPlans */
/* @var $transactions app\models\Transactions[] */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Installment Plans'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$currency = $model->household->currency ?? 'EUR';
$generated = count($transactions);
$totalPaid = array_sum(array_map(fn($t) => (float)$t->amount, $transactions));
?>

<div class="row">
    <div class="col-md-8">
        <!-- Plan details -->
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-calendar-alt me-2"></i><?= Html::encode($model->name) ?>
                </h3>
                <?php if ($model->isActive()): ?>
                    <span class="badge bg-success"><?= Yii::t('app', 'Active') ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary"><?= Yii::t('app', 'Closed') ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6 col-md-3">
                        <small class="text-muted"><?= Yii::t('app', 'Amount') ?></small>
                        <div class="fw-bold fs-5"><?= Yii::$app->formatter->asCurrency($model->amount, $currency) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted"><?= Yii::t('app', 'Day of month') ?></small>
                        <div class="fw-bold"><?= $model->day_of_month ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted"><?= Yii::t('app', 'Start date') ?></small>
                        <div><?= Yii::$app->formatter->asDate($model->start_date) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted"><?= Yii::t('app', 'End date') ?></small>
                        <div><?= $model->end_date ? Yii::$app->formatter->asDate($model->end_date) : Yii::t('app', 'Ongoing') ?></div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6 mb-2 mb-md-0">
                        <small class="text-muted"><?= Yii::t('app', 'Category') ?></small>
                        <div>
                            <?= Html::encode($model->category->name ?? '-') ?>
                            <?php if ($model->subcategory): ?>
                                / <?= Html::encode($model->subcategory->name) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted"><?= Yii::t('app', 'Generated') ?></small>
                        <div class="fw-bold"><?= $generated ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted text-nowrap"><?= Yii::t('app', 'Total paid') ?></small>
                        <div class="fw-bold text-nowrap"><?= Yii::$app->formatter->asCurrency($totalPaid, $currency) ?></div>
                    </div>
                </div>

                <?php if ($model->notes): ?>
                    <div class="text-muted small"><?= Html::encode($model->notes) ?></div>
                <?php endif; ?>

                <hr>

                <div class="d-flex flex-wrap gap-2">
                    <?= Html::a('<i class="fas fa-arrow-left"></i> ' . Yii::t('app', 'Back'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                    <?php if ($model->isActive()): ?>
                        <?= Html::a('<i class="fas fa-bolt"></i> ' . Yii::t('app', 'Fill past movements'), ['generate', 'id' => $model->id], [
                            'class' => 'btn btn-success btn-sm',
                            'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Fill all missing movements up to today?')],
                        ]) ?>
                        <?= Html::a('<i class="fas fa-pen"></i> ' . Yii::t('app', 'Edit'), ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a('<i class="fas fa-stop"></i> ' . Yii::t('app', 'Close plan'), ['close', 'id' => $model->id], [
                            'class' => 'btn btn-outline-warning btn-sm',
                            'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Close this plan? No more movements will be generated.')],
                        ]) ?>
                    <?php endif; ?>
                    <?php if ($generated === 0): ?>
                        <?= Html::a('<i class="fas fa-trash"></i> ' . Yii::t('app', 'Delete'), ['delete', 'id' => $model->id], [
                            'class' => 'btn btn-outline-danger btn-sm',
                            'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Delete this plan?')],
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Generated movements -->
        <?php if (!empty($transactions)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list me-2"></i><?= Yii::t('app', 'Generated movements') ?></h3>
                </div>
                <div class="card-body table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th><?= Yii::t('app', 'Date') ?></th>
                                    <th class="text-end"><?= Yii::t('app', 'Amount') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                    <tr>
                                        <td><?= Yii::$app->formatter->asDate($t->transaction_date) ?></td>
                                        <td class="text-end"><?= Yii::$app->formatter->asCurrency($t->amount, $currency) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td><?= Yii::t('app', 'Total') ?></td>
                                    <td class="text-end"><?= Yii::$app->formatter->asCurrency($totalPaid, $currency) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
