<?php

use app\models\InstallmentPlans;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $plans InstallmentPlans[] */
/* @var $currentStatus string|null */

$this->title = Yii::t('app', 'Installment Plans');
$this->params['breadcrumbs'][] = $this->title;

$statusOptions = InstallmentPlans::getStatusOptions();
$activePlans = array_filter($plans, fn($p) => $p->isActive());
$closedPlans = array_filter($plans, fn($p) => !$p->isActive());
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-nowrap gap-2">
    <h4 class="mb-0 text-nowrap text-truncate"><i class="fas fa-calendar-alt me-2"></i><?= Html::encode($this->title) ?></h4>
    <?= Html::a('<i class="fas fa-plus"></i><span class="d-none d-md-inline"> ' . Yii::t('app', 'New plan') . '</span>', ['create'], [
        'class' => 'btn btn-primary btn-sm flex-shrink-0',
        'aria-label' => Yii::t('app', 'New plan'),
        'title' => Yii::t('app', 'New plan'),
    ]) ?>
</div>

<div class="d-flex gap-2 mb-3">
    <?= Html::a('<i class="fas fa-list me-1"></i>' . Yii::t('app', 'All'), ['index'], ['class' => 'btn btn-sm ' . ($currentStatus === null ? 'btn-success' : 'btn-outline-success')]) ?>
    <?= Html::a('<i class="fas fa-check-circle me-1"></i>' . Yii::t('app', 'Active'), ['index', 'status' => 'active'], ['class' => 'btn btn-sm ' . ($currentStatus === 'active' ? 'btn-success' : 'btn-outline-success')]) ?>
    <?= Html::a('<i class="fas fa-archive me-1"></i>' . Yii::t('app', 'Closed'), ['index', 'status' => 'closed'], ['class' => 'btn btn-sm ' . ($currentStatus === 'closed' ? 'btn-success' : 'btn-outline-success')]) ?>
</div>

<?php if (empty($plans)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <i class="fas fa-calendar-alt fa-3x mb-3"></i>
            <p><?= Yii::t('app', 'No installment plans yet.') ?></p>
        </div>
    </div>
<?php else: ?>

    <?php if (!empty($activePlans) && $currentStatus !== 'closed'): ?>
        <div class="row">
            <?php foreach ($activePlans as $plan): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card mb-3 border-start border-success border-3 installment-card"
                         data-view-url="<?= Html::encode(Url::to(['view', 'id' => $plan->id])) ?>"
                         role="link"
                         tabindex="0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h6 class="card-title mb-1"><?= Html::encode($plan->name) ?></h6>
                                <span class="badge bg-success"><?= Yii::t('app', 'Active') ?></span>
                            </div>
                            <p class="text-muted small mb-2">
                                <?= Html::encode($plan->category->name ?? '') ?>
                                <?php if ($plan->subcategory): ?>
                                    / <?= Html::encode($plan->subcategory->name) ?>
                                <?php endif; ?>
                            </p>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold"><?= Yii::$app->formatter->asCurrency($plan->amount, $plan->household->currency ?? 'EUR') ?></span>
                                <span class="text-muted small"><?= Yii::t('app', 'Day {day}', ['day' => $plan->day_of_month]) ?></span>
                            </div>
                            <div class="text-muted small mt-1">
                                <?= Yii::$app->formatter->asDate($plan->start_date) ?>
                                <?php if ($plan->end_date): ?>
                                    → <?= Yii::$app->formatter->asDate($plan->end_date) ?>
                                <?php else: ?>
                                    → <?= Yii::t('app', 'ongoing') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($closedPlans) && $currentStatus !== 'active'): ?>
        <?php if (!empty($activePlans) && $currentStatus === null): ?>
            <h6 class="text-muted mt-3 mb-2"><?= Yii::t('app', 'Closed') ?></h6>
        <?php endif; ?>
        <div class="row">
            <?php foreach ($closedPlans as $plan): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card mb-3 border-start border-secondary border-3 installment-card" style="opacity: 0.7;"
                         data-view-url="<?= Html::encode(Url::to(['view', 'id' => $plan->id])) ?>"
                         role="link"
                         tabindex="0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h6 class="card-title mb-1"><?= Html::encode($plan->name) ?></h6>
                                <span class="badge bg-secondary"><?= Yii::t('app', 'Closed') ?></span>
                            </div>
                            <p class="text-muted small mb-2"><?= Html::encode($plan->category->name ?? '') ?></p>
                            <div class="fw-bold"><?= Yii::$app->formatter->asCurrency($plan->amount, $plan->household->currency ?? 'EUR') ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php endif; ?>

<?php
$this->registerCss(<<<'CSS'
.installment-card {
    cursor: pointer;
    transition: box-shadow 0.15s;
}
.installment-card:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,.10);
}
.installment-card:focus {
    outline: 2px solid var(--bs-primary);
    outline-offset: 2px;
}
CSS);

$this->registerJs(<<<'JS'
(function () {
    function isInteractiveTarget(target) {
        return !!target.closest('a, button, input, select, textarea, label, form, [data-bs-toggle], .modal, details, summary');
    }

    function openCard(card) {
        var url = card.dataset.viewUrl;
        if (url) window.location.href = url;
    }

    document.addEventListener('click', function (event) {
        var card = event.target.closest('.installment-card');
        if (!card || isInteractiveTarget(event.target)) return;
        openCard(card);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        if (isInteractiveTarget(event.target)) return;

        var card = event.target.closest('.installment-card');
        if (!card) return;

        event.preventDefault();
        openCard(card);
    });
}());
JS);
?>
