<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use app\components\Crypt;
use yii\widgets\ActiveForm;


/* @var $this yii\web\View */
/* @var $searchModel app\models\search\SettingsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'Settings');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="settings-index">
    <div class="row">
        <div class="col-lg-12 col-md-12">
            
            <div class="card">
                <div class="card-header w-100">
                    <h3 class="card-title">
                        <i class="fas fa-cog"></i>
                        <?= Html::encode($this->title) ?>
                    </h3>
                    <div class="text-end p-1">
                        <?= Html::a('<button type="button" class="btn btn-success" title="' . Yii::t('app', 'New') . '">
                                        <i class="fas fa-plus"></i>
                                        </button>', ['create']) ?>
                        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#searchModal" title="<?= Yii::t('app', 'Search') ?>">
                            <i class="fas fa-search"></i>
                        </button>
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
                                    'attribute' => 'title',
                                    'value' => function ($model) {
                                        return $model->title;
                                    },
                                ],
                                [
                                    'attribute' => 'description',
                                    'value' => function ($model) {
                                        return $model->description;
                                    },
                                ],
                                [
                                    'attribute' => 'value',
                                    'value' => function ($model) {
                                        return $model->value;
                                    },
                                ],
                                [
                                    'class' => 'yii\grid\ActionColumn',
                                    'template' => '{edit}',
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
                <h5 class="modal-title" id="searchModalLabel"><?= Yii::t('app', 'Search Settings') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
            </div>
            <div class="modal-body">
                <?php echo $this->render('_search', ['model' => $searchModel]); ?>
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
