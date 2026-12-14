<?php

use app\models\Transactions;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\Transactions */
/* @var $household app\models\Households */
/* @var $categoryOptions array<int,string> */
/* @var $subcategoryMap array<int,array<int,array<string,mixed>>> */

$isExpense = $model->type === Transactions::TYPE_EXPENSE;
$badgeClass = $isExpense ? 'bg-danger' : 'bg-success';
$typeLabel = Transactions::getTypeOptions()[$model->type] ?? $model->type;
$subcategoryJson   = Json::htmlEncode($subcategoryMap);
$subcategoryPrompt = Json::htmlEncode(Yii::t('app', 'Optional subcategory'));
$ajaxUrl   = Html::encode(Url::to(['/categories/create-ajax']));
$csrfParam = Html::encode(Yii::$app->request->csrfParam);
$csrfToken = Html::encode(Yii::$app->request->csrfToken);
?>

<div class="transactions-form">
    <div class="mb-3">
        <span class="badge <?= $badgeClass ?>"><?= Html::encode($typeLabel) ?></span>
    </div>

    <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'type')->hiddenInput()->label(false) ?>
    <?= $form->field($model, 'household_id')->hiddenInput()->label(false) ?>

    <div class="row">
        <div class="col-6">
            <?= $form->field($model, 'transaction_date')->input('date') ?>
        </div>
        <div class="col-6">
            <?= $form->field($model, 'amount')->input('number', ['step' => '0.01', 'min' => '0']) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-md-6 mb-3">
            <label class="form-label"><?= Yii::t('app', 'Macro area') ?></label>
            <div class="input-group">
                <?= Html::activeDropDownList($model, 'category_id', $categoryOptions, ['prompt' => Yii::t('app', 'Select macro area'), 'id' => 'tx-category', 'class' => 'form-select']) ?>
                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                        data-qac-mode="category"
                        data-qac-category-sel="#tx-category"
                        data-qac-subcategory-sel="#tx-subcategory"
                        data-qac-type-sel="#transactions-type"
                        data-qac-inline="#qac-inline-category"
                        data-ajax-url="<?= $ajaxUrl ?>"
                        data-csrf-param="<?= $csrfParam ?>"
                        data-csrf-token="<?= $csrfToken ?>"
                        title="<?= Yii::t('app', 'New category') ?>">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div id="qac-inline-category" class="mt-1" style="display:none;">
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control qac-name-input"
                           placeholder="<?= Html::encode(Yii::t('app', 'Category name')) ?>" maxlength="120" autocomplete="off">
                    <button type="button" class="btn btn-primary qac-confirm-btn"><?= Yii::t('app', 'Create') ?></button>
                    <button type="button" class="btn btn-outline-secondary qac-cancel-btn">✕</button>
                </div>
                <div class="qac-error text-danger small mt-1" style="display:none;"></div>
            </div>
        </div>
        <div class="col-12 col-md-6 mb-3">
            <label class="form-label"><?= Yii::t('app', 'Subcategory') ?></label>
            <div class="input-group">
                <?= Html::activeDropDownList($model, 'subcategory_id', [], ['prompt' => Yii::t('app', 'Optional subcategory'), 'id' => 'tx-subcategory', 'class' => 'form-select']) ?>
                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                        data-qac-mode="subcategory"
                        data-qac-category-sel="#tx-category"
                        data-qac-subcategory-sel="#tx-subcategory"
                        data-qac-inline="#qac-inline-subcategory"
                        data-ajax-url="<?= $ajaxUrl ?>"
                        data-csrf-param="<?= $csrfParam ?>"
                        data-csrf-token="<?= $csrfToken ?>"
                        title="<?= Yii::t('app', 'New subcategory') ?>">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div id="qac-inline-subcategory" class="mt-1" style="display:none;">
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control qac-name-input"
                           placeholder="<?= Html::encode(Yii::t('app', 'Subcategory name')) ?>" maxlength="120" autocomplete="off">
                    <button type="button" class="btn btn-primary qac-confirm-btn"><?= Yii::t('app', 'Create') ?></button>
                    <button type="button" class="btn btn-outline-secondary qac-cancel-btn">✕</button>
                </div>
                <div class="qac-error text-danger small mt-1" style="display:none;"></div>
            </div>
        </div>
    </div>

    <?= $form->field($model, 'description')->textInput(['maxlength' => 255]) ?>

    <?php $hasNotes = trim((string)$model->notes) !== ''; ?>
    <div class="mb-2">
        <button class="btn btn-link btn-sm p-0 text-decoration-none" type="button"
                data-bs-toggle="collapse" data-bs-target="#tx-notes-collapse"
                aria-expanded="<?= $hasNotes ? 'true' : 'false' ?>" aria-controls="tx-notes-collapse">
            <i class="fas fa-plus-circle me-1"></i><?= Yii::t('app', 'Add notes') ?>
        </button>
    </div>
    <div class="collapse <?= $hasNotes ? 'show' : '' ?>" id="tx-notes-collapse">
        <?= $form->field($model, 'notes')->textarea(['rows' => 3]) ?>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <?= Html::a(Yii::t('app', 'Cancel'), $returnRoute ?? ['index', 'type' => $model->type], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php
$selectedSubcategory = (int)($model->subcategory_id ?? 0);
$selectedCategory    = (int)($model->category_id ?? 0);
$this->registerJs(<<<JS
    (function () {
        const map = {$subcategoryJson};
        const category   = document.getElementById('tx-category');
        const subcategory = document.getElementById('tx-subcategory');
        const initialCategory    = {$selectedCategory};
        const initialSubcategory = {$selectedSubcategory};
        const promptLabel = {$subcategoryPrompt};

        if (!category || !subcategory) return;

        function repopulateSubcategories(categoryId, selectedId) {
            const rows = map[String(categoryId)] || map[categoryId] || [];
            subcategory.innerHTML = '';
            const prompt = document.createElement('option');
            prompt.value = '';
            prompt.textContent = promptLabel;
            subcategory.appendChild(prompt);
            rows.forEach(function (row) {
                const opt = document.createElement('option');
                opt.value = String(row.id);
                opt.textContent = row.name;
                if (selectedId && Number(row.id) === Number(selectedId)) opt.selected = true;
                subcategory.appendChild(opt);
            });
        }

        category.addEventListener('change', function () {
            repopulateSubcategories(category.value, 0);
        });

        if (initialCategory > 0) {
            repopulateSubcategories(initialCategory, initialSubcategory);
        } else {
            repopulateSubcategories(category.value, initialSubcategory);
        }
    })();
JS);
?>
