<?php

declare(strict_types=1);

use app\models\Transactions;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $household app\models\Households */
/* @var $year int */
/* @var $type string */
/* @var $typeOptions array<string,string> */
/* @var $macroCategoryId int */
/* @var $macroOptions array<int,string> */
/* @var $showAll bool */
/* @var $totalSubcategoriesCount int */
/* @var $visibleSubcategoriesCount int */
/* @var $monthLabels array<int,string> */
/* @var $subcategoriesData array<int,array<string,mixed>> */
/* @var $matrix array<int,array<int,float>> */
/* @var $countMatrix array<int,array<int,int>> */
/* @var $rowTotals array<int,float> */
/* @var $columnTotals array<int,float> */
/* @var $columnCounts array<int,int> */
/* @var $gridTotal float */
/* @var $yearOptions int[] */
/* @var $cellDataUrl string */
/* @var $saveCellUrl string */
/* @var $deleteMovementUrl string */
/* @var $editMovementUrl string */
/* @var $toggleVisibilityUrl string */

$this->title = Yii::t('app', 'Movement grid');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Movements'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$hiddenSubcategoriesCount = max(0, $totalSubcategoriesCount - $visibleSubcategoriesCount);

$gridConfig = [
    'cellDataUrl' => $cellDataUrl,
    'saveCellUrl' => $saveCellUrl,
    'deleteMovementUrl' => $deleteMovementUrl,
    'editMovementUrl' => $editMovementUrl,
    'mergeMovementUrl' => Url::to(['merge']),
    'year' => $year,
    'type' => $type,
    'categoryId' => $macroCategoryId,
    'householdId' => (int)$household->id,
    'showAll' => $showAll ? 1 : 0,
    'currency' => $household->currency,
    'labels' => [
        'selectCell' => Yii::t('app', 'Select one cell to see movements and insert new values.'),
        'loading' => Yii::t('app', 'Loading...'),
        'noMovements' => Yii::t('app', 'No movements in this cell.'),
        'saveError' => Yii::t('app', 'Unable to save movement'),
        'deleteError' => Yii::t('app', 'Unable to delete movement'),
        'deleteConfirm' => Yii::t('app', 'Delete this movement?'),
        'edit' => Yii::t('app', 'Edit'),
        'delete' => Yii::t('app', 'Delete'),
        'merge' => Yii::t('app', 'Merge duplicates'),
        'total' => Yii::t('app', 'Total'),
        'loadError' => Yii::t('app', 'Unable to load movements.'),
        'refreshError' => Yii::t('app', 'Movement saved or deleted, but the grid could not be refreshed. Reload the page before continuing.'),
    ],
];
?>


<div class="transactions-grid-page" id="transactions-grid-page" data-config='<?= Json::htmlEncode($gridConfig) ?>'>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-table me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0 align-items-center">
            <?= Html::a('<i class="fas fa-list me-1"></i>' . Yii::t('app', 'List view'), ['index', 'TransactionsSearch[type]' => $type], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('<i class="fas fa-plus me-1"></i>' . Yii::t('app', 'New movement'), ['create', 'type' => $type], ['class' => 'btn btn-primary btn-sm']) ?>
            <?php if ($showAll): ?>
                <?= Html::a('<i class="fas fa-eye me-1"></i>' . Yii::t('app', 'Show only visible'), ['grid', 'year' => $year, 'type' => $type, 'macro_category_id' => $macroCategoryId, 'show_all' => 0], ['class' => 'btn btn-outline-dark btn-sm']) ?>
            <?php else: ?>
                <?= Html::a('<i class="fas fa-eye-slash me-1"></i>' . Yii::t('app', 'Show all subcategories'), ['grid', 'year' => $year, 'type' => $type, 'macro_category_id' => $macroCategoryId, 'show_all' => 1], ['class' => 'btn btn-outline-dark btn-sm']) ?>
            <?php endif; ?>
            <?php if ($macroCategoryId > 0): ?>
                <span class="badge bg-secondary">
                    <?= Yii::t('app', 'Visible') ?>: <?= (int)$visibleSubcategoriesCount ?>/<?= (int)$totalSubcategoriesCount ?>
                </span>
                <?php if ($hiddenSubcategoriesCount > 0): ?>
                    <span class="badge bg-secondary">
                        <?= Yii::t('app', 'Hidden') ?>: <?= (int)$hiddenSubcategoriesCount ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="get" action="<?= Url::to(['grid']) ?>" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Year') ?></label>
                    <select name="year" class="form-select form-select-sm">
                        <?php foreach ($yearOptions as $yearOption): ?>
                            <option value="<?= (int)$yearOption ?>" <?= $yearOption === $year ? 'selected' : '' ?>><?= (int)$yearOption ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Type') ?></label>
                    <select name="type" class="form-select form-select-sm">
                        <?php foreach ($typeOptions as $typeValue => $typeLabel): ?>
                            <option value="<?= Html::encode($typeValue) ?>" <?= $typeValue === $type ? 'selected' : '' ?>><?= Html::encode($typeLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label mb-1"><?= Yii::t('app', 'Macro area') ?></label>
                    <select name="macro_category_id" class="form-select form-select-sm">
                        <?php foreach ($macroOptions as $id => $label): ?>
                            <option value="<?= (int)$id ?>" <?= (int)$id === $macroCategoryId ? 'selected' : '' ?>><?= Html::encode($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="show_all" value="<?= $showAll ? '1' : '0' ?>">
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button class="btn btn-primary btn-sm w-100"><i class="fas fa-check me-1"></i><?= Yii::t('app', 'Apply') ?></button>
                    <?= Html::a('<i class="fas fa-calendar me-1"></i>' . Yii::t('app', 'Current year'), ['grid', 'year' => (int)date('Y'), 'type' => $type, 'macro_category_id' => $macroCategoryId, 'show_all' => $showAll ? 1 : 0], ['class' => 'btn btn-outline-secondary btn-sm w-100']) ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($macroOptions)): ?>
        <div class="alert alert-warning">
            <?= Yii::t('app', 'No macro areas available for selected type. Create categories first.') ?>
        </div>
    <?php elseif (empty($subcategoriesData)): ?>
        <div class="alert alert-warning">
            <?= $showAll
                ? Yii::t('app', 'No subcategories available for selected macro area.')
                : Yii::t('app', 'No visible subcategories. Use "Show all subcategories" to manage visibility.') ?>
        </div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-body table-responsive">
                <table id="transactions-grid-table" class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if ($showAll): ?>
                                <th class="text-center" style="min-width: 96px;"><?= Yii::t('app', 'View') ?></th>
                            <?php endif; ?>
                            <th style="min-width: 220px;"><?= Yii::t('app', 'Subcategory') ?></th>
                            <?php for ($month = 1; $month <= 12; $month++): ?>
                                <th data-grid-month="<?= $month ?>" class="text-center" style="min-width: 110px;"><?= Html::encode((string)$monthLabels[$month]) ?></th>
                            <?php endfor; ?>
                            <th class="text-end" style="min-width: 120px;"><?= Yii::t('app', 'Total') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subcategoriesData as $subId => $subcategory): ?>
                            <?php
                            $subName = (string)($subcategory['name'] ?? '');
                            $isVisible = (int)($subcategory['grid_visible'] ?? 1) === 1;
                            $toggleLabel = $isVisible ? Yii::t('app', 'Hide') : Yii::t('app', 'Show');
                            $toggleClass = $isVisible ? 'btn-outline-danger' : 'btn-success';
                            ?>
                            <tr>
                                <?php if ($showAll): ?>
                                    <td class="text-center align-middle bg-light">
                                        <?= Html::beginForm($toggleVisibilityUrl, 'post', ['class' => 'm-0']) ?>
                                        <input type="hidden" name="subcategory_id" value="<?= (int)$subId ?>">
                                        <input type="hidden" name="grid_visible" value="<?= $isVisible ? 0 : 1 ?>">
                                        <input type="hidden" name="year" value="<?= (int)$year ?>">
                                        <input type="hidden" name="type" value="<?= Html::encode($type) ?>">
                                        <input type="hidden" name="macro_category_id" value="<?= (int)$macroCategoryId ?>">
                                        <input type="hidden" name="show_all" value="1">
                                        <button type="submit" class="btn btn-xs <?= $toggleClass ?>">
                                            <i class="fas <?= $isVisible ? 'fa-eye-slash' : 'fa-eye' ?> me-1"></i><?= $toggleLabel ?>
                                        </button>
                                        <?= Html::endForm() ?>
                                    </td>
                                <?php endif; ?>
                                <th class="bg-light" data-grid-subcategory="<?= (int)$subId ?>"><?= Html::encode($subName) ?></th>
                                <?php for ($month = 1; $month <= 12; $month++): ?>
                                    <?php
                                    $amount = (float)($matrix[$subId][$month] ?? 0.0);
                                    $count = (int)($countMatrix[$subId][$month] ?? 0);
                                    ?>
                                    <td class="p-0 grid-cell-btn-td"
                                        role="button" tabindex="0" aria-pressed="false"
                                        aria-label="<?= Html::encode($subName . ' - ' . $monthLabels[$month] . ' ' . $year) ?>"
                                        data-subcategory-id="<?= (int)$subId ?>"
                                        data-subcategory-name="<?= Html::encode($subName) ?>"
                                        data-month="<?= $month ?>"
                                        data-month-label="<?= Html::encode((string)$monthLabels[$month]) ?>"
                                        style="cursor:pointer;">
                                        <div class="px-2 py-1 text-end">
                                            <?= $amount != 0.0 ? Yii::$app->formatter->asCurrency($amount, $household->currency) : '-' ?>
                                            <?php if ($count > 0): ?>
                                                <span class="d-block small text-muted"><?= Yii::t('app', '{n} mov.', ['n' => $count]) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endfor; ?>
                                <td data-grid-row-total="<?= (int)$subId ?>" class="text-end fw-bold"><?= Yii::$app->formatter->asCurrency((float)$rowTotals[$subId], $household->currency) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="bg-light">
                            <?php if ($showAll): ?>
                                <th></th>
                            <?php endif; ?>
                            <th><?= Yii::t('app', 'Total') ?></th>
                            <?php for ($month = 1; $month <= 12; $month++): ?>
                                <th class="text-end" data-grid-column-total="<?= $month ?>">
                                    <?= Yii::$app->formatter->asCurrency((float)$columnTotals[$month], $household->currency) ?>
                                    <?php if ((int)$columnCounts[$month] > 0): ?>
                                        <div class="small text-muted"><?= Yii::t('app', '{n} mov.', ['n' => (int)$columnCounts[$month]]) ?></div>
                                    <?php endif; ?>
                                </th>
                            <?php endfor; ?>
                            <th class="text-end" id="grid-grand-total"><?= Yii::$app->formatter->asCurrency($gridTotal, $household->currency) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0" id="grid-cell-title"><?= Yii::t('app', 'Cell details') ?></h3>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3" id="grid-cell-help"><?= Yii::t('app', 'Select one cell to see movements and insert new values.') ?></p>

                <div class="row">
                    <div class="col-lg-7 col-12 mb-3 mb-lg-0">
                        <h4 class="h6 mb-2"><?= Yii::t('app', 'Existing movements') ?></h4>
                        <div id="grid-cell-summary" class="small mb-2" aria-live="polite"></div>
                        <div id="grid-cell-list" class="border rounded p-2" style="min-height: 120px;" aria-live="polite">
                            <div class="text-muted small"><?= Yii::t('app', 'No movements in this cell.') ?></div>
                        </div>
                    </div>
                    <div class="col-lg-5 col-12">
                        <h4 class="h6 mb-2"><?= Yii::t('app', 'Quick add') ?></h4>
                        <form id="grid-cell-form">
                            <input type="hidden" name="type" value="<?= Html::encode($type) ?>">
                            <input type="hidden" name="year" value="<?= (int)$year ?>">
                            <input type="hidden" name="category_id" value="<?= (int)$macroCategoryId ?>">
                            <input type="hidden" name="subcategory_id" value="">
                            <input type="hidden" name="month" value="">

                            <div class="form-group">
                                <label class="form-label mb-1"><?= Yii::t('app', 'Date') ?></label>
                                <input type="date" name="transaction_date" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label mb-1"><?= Yii::t('app', 'Amount') ?></label>
                                <input type="number" min="0.01" step="0.01" name="amount" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label mb-1"><?= Yii::t('app', 'Description') ?></label>
                                <input type="text" name="description" class="form-control form-control-sm">
                            </div>
                            <div class="form-group">
                                <label class="form-label mb-1"><?= Yii::t('app', 'Notes') ?></label>
                                <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm w-100" id="grid-cell-save-btn" disabled>
                                <i class="fas fa-save me-1"></i><?= Yii::t('app', 'Save movement') ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$js = <<<'JS'
(function () {
    const root = document.getElementById('transactions-grid-page');
    if (!root) return;

    const config = JSON.parse(root.dataset.config || '{}');
    const csrfTokenEl = document.querySelector('meta[name="csrf-token"]');
    const csrfParamEl = document.querySelector('meta[name="csrf-param"]');
    const csrfToken = csrfTokenEl ? csrfTokenEl.getAttribute('content') : '';
    const csrfParam = csrfParamEl ? csrfParamEl.getAttribute('content') : '_csrf';

    const titleEl = document.getElementById('grid-cell-title');
    const helpEl = document.getElementById('grid-cell-help');
    const summaryEl = document.getElementById('grid-cell-summary');
    const listEl = document.getElementById('grid-cell-list');
    const formEl = document.getElementById('grid-cell-form');
    const saveBtnEl = document.getElementById('grid-cell-save-btn');
    const cells = () => Array.from(root.querySelectorAll('.grid-cell-btn-td'));

    if (!formEl || !saveBtnEl || cells().length === 0) return;

    let currentCell = null;
    let cellRequest = null;
    let mutating = false;
    let refreshFailed = false;
    const storageKey = 'homeledger:grid:' + [config.householdId, config.year, config.type, config.categoryId, config.showAll].join(':');

    function rememberSelection() {
        if (!currentCell) return;
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                subcategoryId: currentCell.subcategoryId, month: currentCell.month,
                scrollLeft: root.querySelector('.table-responsive').scrollLeft,
            }));
        } catch (e) { /* Storage can be disabled by the browser. */ }
    }

    function highlightSelection() {
        cells().forEach(td => {
            const selected = currentCell && Number(td.dataset.subcategoryId) === currentCell.subcategoryId && Number(td.dataset.month) === currentCell.month;
            td.classList.toggle('grid-cell-selected', Boolean(selected));
            td.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        root.querySelectorAll('[data-grid-month], [data-grid-subcategory]').forEach(th => {
            const selected = currentCell && (Number(th.dataset.gridMonth) === currentCell.month || Number(th.dataset.gridSubcategory) === currentCell.subcategoryId);
            th.classList.toggle('grid-axis-selected', Boolean(selected));
        });
    }

    async function refreshGrid() {
        const response = await fetch(window.location.href, { cache: 'no-store', headers: { Accept: 'text/html' } });
        if (!response.ok || response.redirected) throw new Error('Grid refresh failed');
        const documentCopy = new DOMParser().parseFromString(await response.text(), 'text/html');
        const table = documentCopy.getElementById('transactions-grid-table');
        if (!table) throw new Error('Grid table missing');
        root.querySelector('#transactions-grid-table').replaceWith(table);
        highlightSelection();
        if (currentCell) await loadCell(currentCell.subcategoryId, currentCell.subcategoryName, currentCell.month, currentCell.monthLabel);
    }

    function lockMutations(locked) {
        mutating = locked;
        saveBtnEl.disabled = locked || !currentCell || refreshFailed;
        listEl.querySelectorAll('button').forEach(button => { button.disabled = locked || refreshFailed; });
    }

    async function refreshAfterMutation() {
        try {
            await refreshGrid();
        } catch (e) {
            refreshFailed = true;
            alert(config.labels.refreshError);
        }
    }

    function formatCurrency(value) {
        try {
            return new Intl.NumberFormat('it-IT', { style: 'currency', currency: config.currency || 'EUR' }).format(value || 0);
        } catch (e) {
            return String(value || 0);
        }
    }

    function setLoadingState() {
        summaryEl.innerHTML = '';
        listEl.textContent = config.labels.loading;
    }

    function setDefaultState() {
        helpEl.textContent = config.labels?.selectCell || 'Select one cell.';
        summaryEl.innerHTML = '';
        listEl.textContent = config.labels.noMovements;
    }

    function buildEditButton(itemId) {
        const a = document.createElement('a');
        const url = new URL(config.editMovementUrl, window.location.href);
        Object.entries({ id: itemId, return_to: 'grid', grid_year: config.year, grid_type: config.type,
            grid_category_id: config.categoryId, grid_show_all: config.showAll }).forEach(([key, value]) => url.searchParams.set(key, value));
        a.href = url.href;
        a.className = 'btn btn-outline-secondary btn-xs';
        a.title = config.labels.edit;
        a.setAttribute('aria-label', a.title);
        a.innerHTML = '<i class="fas fa-edit"></i>';
        return a;
    }

    function buildDeleteButton(itemId) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline-danger btn-xs';
        btn.title = config.labels.delete;
        btn.setAttribute('aria-label', btn.title);
        btn.innerHTML = '<i class="fas fa-trash"></i>';
        btn.addEventListener('click', async function () {
            if (mutating || refreshFailed) return;
            if (!confirm(config.labels?.deleteConfirm || 'Delete this movement?')) {
                return;
            }
            const body = new URLSearchParams();
            body.append('id', String(itemId));
            if (csrfToken) {
                body.append(csrfParam, csrfToken);
            }

            lockMutations(true);
            try {
                const response = await fetch(config.deleteMovementUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    },
                    body: body.toString(),
                });
                const data = await response.json();
                if (!response.ok || !data.ok) {
                    alert(data.message || config.labels.deleteError);
                    return;
                }
                await refreshAfterMutation();
            } catch (e) {
                alert(config.labels.deleteError);
            } finally { lockMutations(false); }
        });
        return btn;
    }

    function buildMergeButton(itemId) {
        const a = document.createElement('a');
        a.href = config.mergeMovementUrl + '?id=' + encodeURIComponent(itemId);
        a.className = 'btn btn-outline-secondary btn-xs merge-movement';
        a.title = config.labels.merge;
        a.setAttribute('aria-label', a.title);
        a.innerHTML = '<i class="fas fa-object-group"></i>';
        return a;
    }

    function renderItems(data) {
        summaryEl.textContent = config.labels.total + ': ' + formatCurrency(data.total) + ' - # ' + (data.count || 0);

        if (!Array.isArray(data.items) || data.items.length === 0) {
            listEl.textContent = config.labels.noMovements;
            return;
        }

        listEl.innerHTML = '';
        data.items.forEach(function (item) {
            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-start border-bottom py-1';
            row.dataset.movementId = item.id;

            const left = document.createElement('div');
            left.className = 'small';
            const dateLine = document.createElement('div');
            dateLine.textContent = item.date + ' - ' + formatCurrency(item.amount);
            const descriptionLine = document.createElement('div');
            descriptionLine.className = 'text-muted';
            descriptionLine.textContent = item.description || '';
            left.append(dateLine, descriptionLine);

            const right = document.createElement('div');
            right.className = 'd-flex gap-1';
            right.appendChild(buildMergeButton(item.id));
            if (!item.has_merge) {
                right.appendChild(buildEditButton(item.id));
                right.appendChild(buildDeleteButton(item.id));
            }

            row.appendChild(left);
            row.appendChild(right);
            listEl.appendChild(row);
        });
    }

    async function loadCell(subcategoryId, subcategoryName, month, monthLabel) {
        const changed = !currentCell || currentCell.subcategoryId !== subcategoryId || currentCell.month !== month;
        if (cellRequest) cellRequest.abort();
        const request = new AbortController();
        cellRequest = request;
        currentCell = { subcategoryId, subcategoryName, month, monthLabel };
        highlightSelection();
        rememberSelection();
        saveBtnEl.disabled = true;
        helpEl.textContent = '';
        titleEl.textContent = subcategoryName + ' - ' + monthLabel + ' ' + config.year;
        setLoadingState();

        const params = new URLSearchParams({
            subcategory_id: String(subcategoryId),
            month: String(month),
            year: String(config.year),
            type: String(config.type),
        });

        try {
            const response = await fetch(config.cellDataUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store', signal: request.signal,
            });
            const data = await response.json();
            if (request.signal.aborted) return;
            if (!response.ok || !data.ok) throw new Error('Cell load failed');

            renderItems(data);
            formEl.querySelector('input[name="subcategory_id"]').value = String(subcategoryId);
            formEl.querySelector('input[name="month"]').value = String(month);
            if (changed) formEl.querySelector('input[name="transaction_date"]').value = String(config.year) + '-' + String(month).padStart(2, '0') + '-01';
            saveBtnEl.disabled = mutating || refreshFailed;
        } catch (e) {
            if (request.signal.aborted) return;
            listEl.textContent = config.labels.loadError;
            // A completed mutation must not silently leave stale cell details.
            if (mutating) throw e;
        }
    }

    root.addEventListener('click', function (event) {
        const td = event.target.closest('.grid-cell-btn-td');
        if (!td || !root.contains(td) || mutating || refreshFailed) return;
        loadCell(
            Number(td.dataset.subcategoryId),
            String(td.dataset.subcategoryName || ''),
            Number(td.dataset.month),
            String(td.dataset.monthLabel || '')
        );
    });
    root.addEventListener('keydown', function (event) {
        if (event.target.matches('.grid-cell-btn-td') && ['Enter', ' '].includes(event.key)) {
            event.preventDefault();
            event.target.click();
        }
    });

    formEl.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!currentCell || saveBtnEl.disabled || mutating || refreshFailed) return;

        const formData = new FormData(formEl);
        if (csrfToken) {
            formData.append(csrfParam, csrfToken);
        }

        const body = new URLSearchParams();
        formData.forEach(function (value, key) {
            body.append(key, String(value));
        });

        lockMutations(true);
        try {
            const response = await fetch(config.saveCellUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                },
                body: body.toString(),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) {
                alert(data.message || config.labels.saveError);
                return;
            }

            ['amount', 'description', 'notes'].forEach(name => { formEl.elements[name].value = ''; });
            await refreshAfterMutation();
        } catch (e) {
            alert(config.labels.saveError);
        } finally { lockMutations(false); }
    });

    setDefaultState();
    root.querySelector('.table-responsive').addEventListener('scroll', rememberSelection, { passive: true });
    window.addEventListener('pagehide', rememberSelection);
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey));
        const td = saved && cells().find(cell => Number(cell.dataset.subcategoryId) === saved.subcategoryId && Number(cell.dataset.month) === saved.month);
        if (td) {
            root.querySelector('.table-responsive').scrollLeft = Number(saved.scrollLeft) || 0;
            loadCell(Number(td.dataset.subcategoryId), td.dataset.subcategoryName, Number(td.dataset.month), td.dataset.monthLabel);
        }
    } catch (e) { /* Ignore invalid or unavailable local selection state. */ }
    window.addEventListener('pageshow', async event => {
        if (event.persisted && !mutating) {
            lockMutations(true);
            await refreshAfterMutation();
            lockMutations(false);
        }
    });
})();
JS;

$this->registerJs($js);
?>
