<?php

use app\assets\TransactionsAsset;
use app\models\Transactions;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $searchModel app\models\search\TransactionsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $categoryByType array */
/* @var $subcategoryByParent array */
/* @var $yearOptions int[] */
/* @var $selectedYear int */
/* @var $householdMemberCount int */

TransactionsAsset::register($this);

$this->title = Yii::t('app', 'Movements');
$this->params['breadcrumbs'][] = $this->title;

$models = $dataProvider->getModels();
$currentType = (string)($searchModel->type ?? '');
?>


<div class="container-fluid transactions-index">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-exchange-alt me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
            <?= Html::a('<i class="fas fa-calendar-alt"></i> ' . Yii::t('app', 'Installments'), ['/installments/index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('<i class="fas fa-table"></i> ' . Yii::t('app', 'Grid'), ['grid', 'type' => $currentType !== '' ? $currentType : Transactions::TYPE_EXPENSE], ['class' => 'btn btn-outline-primary btn-sm']) ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New income'), ['/transactions/create', 'type' => Transactions::TYPE_INCOME], ['class' => 'btn btn-success btn-sm']) ?>
        <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New expense'), ['/transactions/create', 'type' => Transactions::TYPE_EXPENSE], ['class' => 'btn btn-danger btn-sm']) ?>
    </div>

    <?php
    $hasDateRange = !empty($searchModel->date_from) || !empty($searchModel->date_to);
    ?>
    <div class="card mb-3">
        <div class="card-body py-2">
            <form id="tx-filter-form" method="get" action="<?= Url::to(['index']) ?>"
                class="row g-2 align-items-end"
                data-category-by-type="<?= Html::encode(json_encode($categoryByType)) ?>"
                data-subcategory-by-parent="<?= Html::encode(json_encode($subcategoryByParent)) ?>"
                data-selected-category="<?= (int)$searchModel->category_id ?>"
                data-selected-subcategory="<?= (int)$searchModel->subcategory_id ?>">
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Year') ?></label>
                    <select id="tx-year-select" name="year" class="form-select form-select-sm">
                        <option value=""><?= Yii::t('app', 'All') ?></option>
                        <?php foreach ($yearOptions as $year): ?>
                            <option value="<?= (int)$year ?>" <?= ((int)$selectedYear === (int)$year ? 'selected' : '') ?>><?= (int)$year ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex align-items-end">
                    <button type="button" id="tx-range-toggle" class="btn btn-outline-secondary btn-sm w-100<?= $hasDateRange ? ' active' : '' ?>">
                        <?= Yii::t('app', 'Set range') ?>
                    </button>
                </div>
                <div id="tx-date-range" class="col-12 col-md-4 row g-2<?= $hasDateRange ? '' : ' d-none' ?>">
                    <div class="col-6">
                        <label class="form-label mb-1"><?= Yii::t('app', 'From') ?></label>
                        <input type="date" name="TransactionsSearch[date_from]" class="form-control form-control-sm" value="<?= Html::encode((string)$searchModel->date_from) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label mb-1"><?= Yii::t('app', 'To') ?></label>
                        <input type="date" name="TransactionsSearch[date_to]" class="form-control form-control-sm" value="<?= Html::encode((string)$searchModel->date_to) ?>">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Type') ?></label>
                    <select id="tx-filter-type" name="TransactionsSearch[type]" class="form-select form-select-sm">
                        <option value=""><?= Yii::t('app', 'All') ?></option>
                        <?php foreach (Transactions::getTypeOptions() as $type => $label): ?>
                            <option value="<?= Html::encode($type) ?>" <?= $currentType === $type ? 'selected' : '' ?>><?= Html::encode($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Category') ?></label>
                    <select id="tx-filter-category" name="TransactionsSearch[category_id]" class="form-select form-select-sm">
                        <option value=""><?= Yii::t('app', 'All') ?></option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Subcategory') ?></label>
                    <select id="tx-filter-subcategory" name="TransactionsSearch[subcategory_id]" class="form-select form-select-sm">
                        <option value=""><?= Yii::t('app', 'All') ?></option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1" for="tx-filter-status"><?= Yii::t('app', 'Status') ?></label>
                    <?= Html::dropDownList('TransactionsSearch[payment_status]', $searchModel->hasErrors('payment_status') ? null : $searchModel->payment_status, $searchModel::getPaymentStatusOptions(), [
                        'id' => 'tx-filter-status', 'class' => 'form-select form-select-sm', 'prompt' => Yii::t('app', 'All'),
                    ]) ?>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Description') ?></label>
                    <input type="text" name="TransactionsSearch[description]" class="form-control form-control-sm" value="<?= Html::encode((string)$searchModel->description) ?>">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary btn-sm w-100"><?= Yii::t('app', 'Apply') ?></button>
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-secondary btn-sm w-100"><?= Yii::t('app', 'Reset') ?></a>
                </div>
                <?php if ($householdMemberCount > 1): ?>
                    <div class="col-12 col-md-auto">
                        <?php
                        $onlyMine = (bool)$searchModel->only_mine;
                        $toggleParams = Yii::$app->request->queryParams;
                        $toggleParams['TransactionsSearch']['only_mine'] = $onlyMine ? '0' : '1';
                        ?>
                        <a href="<?= Url::to(array_merge(['index'], $toggleParams)) ?>"
                            class="btn btn-sm w-100 <?= $onlyMine ? 'btn-primary' : 'btn-outline-secondary' ?>">
                            <i class="fas fa-user me-1"></i>
                            <?= $onlyMine ? Yii::t('app', 'My entries') : Yii::t('app', 'All entries') ?>
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Date') ?></th>
                            <th><?= Yii::t('app', 'Type') ?></th>
                            <th><?= Yii::t('app', 'Category') ?></th>
                            <th><?= Yii::t('app', 'Description') ?></th>
                            <th><?= Yii::t('app', 'Status') ?></th>
                            <th class="text-end"><?= Yii::t('app', 'Amount') ?></th>
                            <?php if ($householdMemberCount > 1): ?><th style="width:44px;"></th><?php endif; ?>
                            <th class="text-end" style="width: 110px;"><?= Yii::t('app', 'Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="<?= $householdMemberCount > 1 ? 8 : 7 ?>" class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($models as $model): ?>
                                <?php
                                $isExpense = $model->type === Transactions::TYPE_EXPENSE;
                                $signed = $isExpense ? (0 - (float)$model->amount) : (float)$model->amount;
                                $category = trim((string)($model->category->name ?? '') . (($model->subcategory && $model->subcategory->name !== '') ? ' / ' . (string)$model->subcategory->name : ''));
                                $author = $model->createdByUser;
                                $isOwn = $author && (int)$author->id === (int)Yii::$app->user->id;
                                $initials = $author ? mb_strtoupper(mb_substr((string)$author->first_name, 0, 1) . mb_substr((string)$author->last_name, 0, 1)) : '';
                                ?>
                                <tr>
                                    <td><?= Yii::$app->formatter->asDate($model->transaction_date) ?></td>
                                    <td>
                                        <span class="badge <?= $isExpense ? 'bg-danger' : 'bg-success' ?>">
                                            <?= Html::encode(Transactions::getTypeOptions()[$model->type] ?? $model->type) ?>
                                        </span>
                                    </td>
                                    <td><?= Html::encode($category) ?></td>
                                    <td><?= Html::encode((string)$model->description) ?></td>
                                    <td class="text-nowrap"><?= $this->render('_paymentToggle', ['movement' => $model]) ?></td>
                                    <td class="text-end text-nowrap <?= $signed >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= Yii::$app->formatter->asCurrency($signed, $household->currency) ?>
                                    </td>
                                    <?php if ($householdMemberCount > 1): ?>
                                        <td class="text-center">
                                            <?php if ($initials !== ''): ?>
                                                <span class="tx-author-badge <?= $isOwn ? 'tx-author-own' : 'tx-author-other' ?>"
                                                    title="<?= Html::encode((string)$author->first_name . ' ' . (string)$author->last_name) ?>">
                                                    <?= Html::encode($initials) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <?= Html::a('<i class="fas fa-object-group"></i>', ['merge', 'id' => $model->id], ['class' => 'btn btn-outline-secondary merge-movement', 'aria-label' => Yii::t('app', 'Merge duplicates'), 'title' => Yii::t('app', 'Merge duplicates')]) ?>
                                            <?php if ($model->activeMerge === null): ?>
                                            <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary', 'aria-label' => Yii::t('app', 'Edit'), 'title' => Yii::t('app', 'Edit')]) ?>
                                            <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                                'class' => 'btn btn-outline-danger',
                                                'aria-label' => Yii::t('app', 'Delete'),
                                                'title' => Yii::t('app', 'Delete'),
                                                'data-method' => 'post',
                                                'data-confirm' => Yii::t('app', 'Delete this movement?'),
                                            ]) ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-md-none">
                <?php if (empty($models)): ?>
                    <div class="text-center py-3 text-muted"><?= Yii::t('app', 'No data available') ?></div>
                <?php else: ?>
                    <?php foreach ($models as $model): ?>
                        <?php
                        $isExpense = $model->type === Transactions::TYPE_EXPENSE;
                        $signed = $isExpense ? (0 - (float)$model->amount) : (float)$model->amount;
                        $category = trim((string)($model->category->name ?? '') . (($model->subcategory && $model->subcategory->name !== '') ? ' / ' . (string)$model->subcategory->name : ''));
                        $author = $model->createdByUser;
                        $isOwn = $author && (int)$author->id === (int)Yii::$app->user->id;
                        $initials = $author ? mb_strtoupper(mb_substr((string)$author->first_name, 0, 1) . mb_substr((string)$author->last_name, 0, 1)) : '';
                        ?>
                        <div class="dashboard-mobile-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-muted"><?= Yii::$app->formatter->asDate($model->transaction_date) ?></span>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($householdMemberCount > 1 && $initials !== ''): ?>
                                        <span class="tx-author-badge <?= $isOwn ? 'tx-author-own' : 'tx-author-other' ?>"
                                            title="<?= Html::encode((string)$author->first_name . ' ' . (string)$author->last_name) ?>">
                                            <?= Html::encode($initials) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="<?= $signed >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= Yii::$app->formatter->asCurrency($signed, $household->currency) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="small mb-1 d-flex flex-wrap align-items-center gap-2">
                                <span class="badge <?= $isExpense ? 'bg-danger' : 'bg-success' ?>">
                                    <?= Html::encode(Transactions::getTypeOptions()[$model->type] ?? $model->type) ?>
                                </span>
                                <?= $this->render('_paymentToggle', ['movement' => $model]) ?>
                            </div>
                            <div class="small text-muted mb-1"><?= Html::encode($category) ?></div>
                            <div><?= Html::encode((string)$model->description) ?></div>
                            <div class="mt-2 d-flex justify-content-end gap-2">
                                <?= Html::a('<i class="fas fa-object-group"></i>', ['merge', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm merge-movement', 'aria-label' => Yii::t('app', 'Merge duplicates'), 'title' => Yii::t('app', 'Merge duplicates')]) ?>
                                <?php if ($model->activeMerge === null): ?>
                                <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary btn-sm', 'aria-label' => Yii::t('app', 'Edit'), 'title' => Yii::t('app', 'Edit')]) ?>
                                <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                    'class' => 'btn btn-outline-danger btn-sm',
                                    'aria-label' => Yii::t('app', 'Delete'),
                                    'title' => Yii::t('app', 'Delete'),
                                    'data-method' => 'post',
                                    'data-confirm' => Yii::t('app', 'Delete this movement?'),
                                ]) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
