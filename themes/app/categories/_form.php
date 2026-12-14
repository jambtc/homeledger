<?php

use app\models\BudgetCategories;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\BudgetCategories */
/* @var $parentOptions array<int,string> */
/* @var $typeOptions array<string,string> */
/* @var $parentTypeMap array<string,string> */

$parentTypeMapJson = Json::htmlEncode($parentTypeMap);
?>

<div class="categories-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-12 col-md-7">
            <?= $form->field($model, 'name')->textInput(['maxlength' => 120]) ?>
        </div>
        <div class="col-12 col-md-5">
            <?= $form->field($model, 'slug')->textInput(['maxlength' => 140]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'parent_id')->dropDownList($parentOptions, ['prompt' => Yii::t('app', 'Macro area (empty = macro area)'), 'id' => 'category-parent']) ?>
        </div>
        <div class="col-12 col-md-3">
            <?= $form->field($model, 'type')->dropDownList($typeOptions, ['id' => 'category-type']) ?>
        </div>
        <div class="col-6 col-md-2">
            <?= $form->field($model, 'sort_order')->input('number', ['step' => 1, 'min' => 0]) ?>
        </div>
        <div class="col-6 col-md-1">
            <?= $form->field($model, 'is_active')->dropDownList([1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')]) ?>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php
$this->registerJs(<<<JS
    (function () {
        const parentMap = {$parentTypeMapJson};
        const parentSelect = document.getElementById('category-parent');
        const typeSelect = document.getElementById('category-type');
        if (!parentSelect || !typeSelect) {
            return;
        }

        function syncTypeWithParent() {
            const parentId = parentSelect.value;
            if (parentId && parentMap[parentId]) {
                typeSelect.value = parentMap[parentId];
                typeSelect.setAttribute('disabled', 'disabled');
                return;
            }
            typeSelect.removeAttribute('disabled');
        }

        parentSelect.addEventListener('change', syncTypeWithParent);
        syncTypeWithParent();
    })();
JS);
?>
