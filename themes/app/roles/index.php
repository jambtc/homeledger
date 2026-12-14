<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $searchModel app\models\search\RolesSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'Roles');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="roles-index">
    <div class="row">
        <div class="col-lg-12 col-md-12">
            
            <div class="card">
                <div class="card-header w-100">
                    <h3 class="card-title">
                        <i class="fas fa-shield-alt"></i>
                        <?= Html::encode($this->title) ?>
                    </h3>
                    <div class="text-end p-1">
                        <?= Html::a('<button type="button" class="btn btn-primary" title="' . Yii::t('app', 'New') . '">
                                    <i class="fas fa-plus"></i>
                                    </button>', ['create']) ?>
                        
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <?= GridView::widget([
                            'dataProvider' => $dataProvider,
                            'tableOptions' => [
                                'class' => 'table table-hover',
                                'style' => 'border-collapse: collapse;',
                            ],
                            'columns' => [
                                [
                                    'attribute' => 'id',
                                    'label' => '#',

                                ],
                                [
                                    'attribute' => 'description',
                                    'value' => function ($model) {
                                        return $model->description;
                                    },
                                ],
                                [
                                    'attribute' => 'level',
                                    'value' => function ($model) {
                                        return $model->level;
                                    },
                                ],
                                [
                                    'class' => 'yii\grid\ActionColumn',
                                    'template' => '{edit} {delete}',
                                    'contentOptions' => [
                                        'style' => 'width: 100px;',
                                    ],
                                    'buttons' => [
                                        'edit' => function ($url, $model) {
                                            $url = Url::to(['update', 'id' => $model->id]);
                                            return Html::a('<i class="fas fa-pen"></i>', $url, [
                                                'title' => Yii::t('app', 'Update'),
                                                'class' => 'btn-icon text-primary'
                                            ]);
                                        },
                                        'delete' => function ($url, $model) {
                                            $url = Url::to(['delete', 'id' => $model->id]);
                                            return Html::a('<i class="fas fa-trash"></i>', $url, [
                                                'title' => Yii::t('app', 'Delete'),
                                                'class' => 'btn-icon text-danger ms-2', // Stile Bootstrap per il pulsante delete
                                                'data' => [
                                                    'confirm' => Yii::t('app', 'Warning! Do you want to proceed?'),
                                                    'method' => 'post',
                                                ],
                                            ]);
                                        },
                                    ],
                                ],
                            ],
                        ]); ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Search Modal -->
<div class="modal fade" id="searchModal" tabindex="-1" role="dialog" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="searchModalLabel"><?= Yii::t('app', 'Search Roles') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
            </div>
            <div class="modal-body">
                <?php $form = ActiveForm::begin([
                    'method' => 'get',
                    'action' => ['index'],
                ]); ?>
                <div class="row">
                    <div class="col-md-6">
                        <?= $form->field($searchModel, 'description')->textInput(['class' => 'form-control'])->label(Yii::t('app', 'Description')) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($searchModel, 'level')->textInput(['class' => 'form-control'])->label(Yii::t('app', 'Level')) ?>
                    </div>
                </div>
                <div class="form-group">
                    <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
                    <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary', 'id' => 'resetButton']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>

<?php
$script = <<< JS
$('#resetButton').on('click', function() {
    window.location.href = window.location.pathname;
});
JS;
$this->registerJs($script);
?>
