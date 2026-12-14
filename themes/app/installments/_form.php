<?php

use app\assets\SharedAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\InstallmentPlans */
/* @var $form yii\bootstrap5\ActiveForm */
/* @var $categoryOptions array */
/* @var $subcategoryMap array */

SharedAsset::register($this);

$ajaxUrl   = Html::encode(Url::to(['/categories/create-ajax']));
$csrfParam = Html::encode(Yii::$app->request->csrfParam);
$csrfToken = Html::encode(Yii::$app->request->csrfToken);

$this->registerJs('var hlSubcategoryMap = ' . Json::htmlEncode($subcategoryMap) . ';', \yii\web\View::POS_HEAD, 'hlSubMap');
?>

<div class="installments-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'amount')->textInput(['type' => 'number', 'step' => '0.01', 'min' => '0']) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'day_of_month')->textInput(['type' => 'number', 'min' => 1, 'max' => 31]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label"><?= Yii::t('app', 'Macro area') ?></label>
            <div class="input-group">
                <?= Html::activeDropDownList($model, 'category_id', $categoryOptions, [
                    'prompt' => Yii::t('app', 'Select macro area'),
                    'id'    => 'inst-category',
                    'class' => 'form-select',
                ]) ?>
                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                        data-qac-mode="category"
                        data-qac-category-sel="#inst-category"
                        data-qac-subcategory-sel="#inst-subcategory"
                        data-qac-inline="#qac-inline-inst-category"
                        data-ajax-url="<?= $ajaxUrl ?>"
                        data-csrf-param="<?= $csrfParam ?>"
                        data-csrf-token="<?= $csrfToken ?>"
                        title="<?= Yii::t('app', 'New category') ?>">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div id="qac-inline-inst-category" class="mt-1" style="display:none;">
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control qac-name-input"
                           placeholder="<?= Html::encode(Yii::t('app', 'Category name')) ?>" maxlength="120" autocomplete="off">
                    <button type="button" class="btn btn-primary qac-confirm-btn"><?= Yii::t('app', 'Create') ?></button>
                    <button type="button" class="btn btn-outline-secondary qac-cancel-btn">✕</button>
                </div>
                <div class="qac-error text-danger small mt-1" style="display:none;"></div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label"><?= Yii::t('app', 'Subcategory') ?></label>
            <div class="input-group">
                <?= Html::activeDropDownList($model, 'subcategory_id', [], [
                    'prompt' => Yii::t('app', 'Optional subcategory'),
                    'id'    => 'inst-subcategory',
                    'class' => 'form-select',
                ]) ?>
                <button type="button" class="btn btn-outline-secondary btn-qac-toggle"
                        data-qac-mode="subcategory"
                        data-qac-category-sel="#inst-category"
                        data-qac-subcategory-sel="#inst-subcategory"
                        data-qac-inline="#qac-inline-inst-subcategory"
                        data-ajax-url="<?= $ajaxUrl ?>"
                        data-csrf-param="<?= $csrfParam ?>"
                        data-csrf-token="<?= $csrfToken ?>"
                        title="<?= Yii::t('app', 'New subcategory') ?>">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div id="qac-inline-inst-subcategory" class="mt-1" style="display:none;">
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

    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'start_date')->textInput(['type' => 'date']) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'end_date')->textInput(['type' => 'date']) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'status')->dropDownList(\app\models\InstallmentPlans::getStatusOptions()) ?>
        </div>
    </div>

    <?= $form->field($model, 'notes')->textarea(['rows' => 2]) ?>

    <div class="form-group text-end d-flex justify-content-end gap-2">
        <?= Html::a('<i class="fas fa-times me-1"></i>' . Yii::t('app', 'Cancel'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::submitButton('<i class="fas fa-save me-1"></i>' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<?php
$selectedCat = (int)$model->category_id;
$selectedSub = (int)($model->subcategory_id ?? 0);
$subPrompt   = Json::htmlEncode(Yii::t('app', 'Optional subcategory'));

$this->registerJs(<<<JS
(function(){
    var catSelect = document.getElementById('inst-category');
    var subSelect = document.getElementById('inst-subcategory');
    if (!catSelect || !subSelect) return;
    var subPrompt = $subPrompt;

    function fillSubs(keepId) {
        var catId = catSelect.value;
        var subs  = hlSubcategoryMap[catId] || [];
        while (subSelect.options.length > 0) subSelect.remove(0);
        subSelect.add(new Option(subPrompt, ''));
        for (var i = 0; i < subs.length; i++) {
            var opt = new Option(subs[i].name, subs[i].id, false, subs[i].id == keepId);
            subSelect.add(opt);
        }
        subSelect.disabled = subs.length === 0;
    }

    catSelect.addEventListener('change', function() { fillSubs(0); });
    fillSubs($selectedSub);
})();
JS, \yii\web\View::POS_READY);
?>
