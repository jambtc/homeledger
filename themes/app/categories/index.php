<?php

use app\models\BudgetCategories;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $macros app\models\BudgetCategories[] */

$this->title = Yii::t('app', 'Categories');
$this->params['breadcrumbs'][] = $this->title;

$toggleAjaxUrl = Url::to(['toggle-ajax']);
$csrfParam     = Yii::$app->request->csrfParam;
$csrfToken     = Yii::$app->request->csrfToken;
?>


<div class="container-fluid categories-index">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-tags me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <div class="mt-2 mt-md-0">
            <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New macro area'), ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
        </div>
    </div>

    <?php if (empty($macros)): ?>
        <div class="alert alert-secondary"><?= Yii::t('app', 'No categories available.') ?></div>
    <?php else: ?>
        <?php foreach ($macros as $macro): ?>
            <div class="card mb-3">
                <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div class="mb-2 mb-md-0">
                        <strong><?= Html::encode($macro->name) ?></strong>
                        <span class="badge bg-secondary ms-1"><?= Html::encode(BudgetCategories::getTypeOptions()[$macro->type] ?? $macro->type) ?></span>
                        <span class="badge ms-1 cat-status-badge" data-id="<?= (int)$macro->id ?>"
                            data-active-class="bg-success" data-inactive-class="bg-warning">
                            <?php if ($macro->is_active): ?>
                                <span class="badge bg-success"><?= Yii::t('app', 'Active') ?></span>
                            <?php else: ?>
                                <span class="badge bg-warning"><?= Yii::t('app', 'Inactive') ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex gap-1">
                        <?= Html::a('<i class="fas fa-plus"></i>', ['create', 'parentId' => $macro->id], ['class' => 'btn btn-outline-primary btn-sm', 'title' => Yii::t('app', 'New subcategory')]) ?>
                        <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $macro->id], ['class' => 'btn btn-outline-secondary btn-sm', 'title' => Yii::t('app', 'Edit')]) ?>
                        <button type="button"
                            class="btn btn-sm btn-outline-warning btn-cat-toggle"
                            data-id="<?= (int)$macro->id ?>"
                            data-url="<?= Html::encode($toggleAjaxUrl) ?>"
                            data-csrf-param="<?= Html::encode($csrfParam) ?>"
                            data-csrf-token="<?= Html::encode($csrfToken) ?>"
                            data-is-active="<?= $macro->is_active ? '1' : '0' ?>"
                            title="<?= Html::encode(Yii::t('app', 'Activate/Deactivate')) ?>">
                            <i class="fas fa-power-off"></i>
                        </button>
                        <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $macro->id], ['class' => 'btn btn-outline-danger btn-sm', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Delete this category?')]) ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php $children = $macro->children; ?>
                    <?php if (empty($children)): ?>
                        <div class="p-3 text-muted small"><?= Yii::t('app', 'No subcategories') ?></div>
                    <?php else: ?>
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th><?= Yii::t('app', 'Subcategory') ?></th>
                                        <th><?= Yii::t('app', 'Type') ?></th>
                                        <th><?= Yii::t('app', 'Sort order') ?></th>
                                        <th><?= Yii::t('app', 'Status') ?></th>
                                        <th class="text-end" style="width: 110px;"><?= Yii::t('app', 'Actions') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($children as $child): ?>
                                        <tr>
                                            <td><?= Html::encode($child->name) ?></td>
                                            <td><?= Html::encode(BudgetCategories::getTypeOptions()[$child->type] ?? $child->type) ?></td>
                                            <td><?= (int)$child->sort_order ?></td>
                                            <td>
                                                <span class="cat-status-text" data-id="<?= (int)$child->id ?>">
                                                    <?= $child->is_active ? Yii::t('app', 'Active') : Yii::t('app', 'Inactive') ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex gap-1 justify-content-end">
                                                    <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $child->id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-warning btn-cat-toggle"
                                                        data-id="<?= (int)$child->id ?>"
                                                        data-url="<?= Html::encode($toggleAjaxUrl) ?>"
                                                        data-csrf-param="<?= Html::encode($csrfParam) ?>"
                                                        data-csrf-token="<?= Html::encode($csrfToken) ?>"
                                                        data-is-active="<?= $child->is_active ? '1' : '0' ?>">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                    <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $child->id], ['class' => 'btn btn-outline-danger btn-sm', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Delete this category?')]) ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-md-none p-2">
                            <?php foreach ($children as $child): ?>
                                <div class="dashboard-mobile-item">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong><?= Html::encode($child->name) ?></strong>
                                        <span class="small text-muted">#<?= (int)$child->sort_order ?></span>
                                    </div>
                                    <div class="small mb-2">
                                        <span class="badge bg-secondary"><?= Html::encode(BudgetCategories::getTypeOptions()[$child->type] ?? $child->type) ?></span>
                                        <span class="badge cat-status-badge ms-1" data-id="<?= (int)$child->id ?>">
                                            <span class="<?= $child->is_active ? 'badge bg-success' : 'badge bg-warning' ?>">
                                                <?= $child->is_active ? Yii::t('app', 'Active') : Yii::t('app', 'Inactive') ?>
                                            </span>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $child->id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-warning btn-cat-toggle"
                                            data-id="<?= (int)$child->id ?>"
                                            data-url="<?= Html::encode($toggleAjaxUrl) ?>"
                                            data-csrf-param="<?= Html::encode($csrfParam) ?>"
                                            data-csrf-token="<?= Html::encode($csrfToken) ?>"
                                            data-is-active="<?= $child->is_active ? '1' : '0' ?>">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                        <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $child->id], ['class' => 'btn btn-outline-danger btn-sm', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Delete this category?')]) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
$activeLabel   = Yii::t('app', 'Active');
$inactiveLabel = Yii::t('app', 'Inactive');
$this->registerJs(<<<JS
(function () {
    document.querySelectorAll('.btn-cat-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id      = btn.dataset.id;
            var url     = btn.dataset.url;
            var body    = new URLSearchParams();
            body.append('id', id);
            body.append(btn.dataset.csrfParam, btn.dataset.csrfToken);

            btn.disabled = true;
            fetch(url, { method: 'POST', body: body })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success) { btn.disabled = false; return; }
                    var isActive = data.is_active === 1;
                    btn.dataset.isActive = isActive ? '1' : '0';

                    // update all status badges/texts with matching data-id
                    document.querySelectorAll('.cat-status-badge[data-id="' + id + '"], .cat-status-text[data-id="' + id + '"]').forEach(function (el) {
                        if (el.classList.contains('cat-status-text')) {
                            el.textContent = isActive ? '$activeLabel' : '$inactiveLabel';
                        } else {
                            el.innerHTML = isActive
                                ? '<span class="badge bg-success">$activeLabel</span>'
                                : '<span class="badge bg-warning">$inactiveLabel</span>';
                        }
                    });
                    btn.disabled = false;
                })
                .catch(function () { btn.disabled = false; });
        });
    });
}());
JS);
?>