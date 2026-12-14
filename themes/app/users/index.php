<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;
use yii\grid\GridView;
use app\models\Roles;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel app\models\search\UsersSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = (Yii::$app->controller->action->id == 'not-validated' ? Yii::t('app', 'Validate Users') : Yii::t('app', 'Users'));
$this->params['breadcrumbs'][] = $this->title;

$icon = (Yii::$app->controller->action->id == 'not-validated' ? 'user-shield' : 'users');

$privilege_list = ArrayHelper::map(Roles::find()->all(), 'id', 'description');
?>
<div class="container-fluid users-index">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h1 class="h4 mb-0"><i class="fas fa-<?= $icon ?> me-2"></i><?= Html::encode($this->title) ?></h1>
        </div>
        <?php if (Yii::$app->privilegeRole->can('tenantAdmin')) : ?>
            <div class="mt-2 mt-md-0">
                <?= Html::a('<i class="fas fa-plus"></i> ' . Yii::t('app', 'New user'), ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
            </div>
        <?php endif; ?>
    </div>
    <?php Pjax::begin(['id' => 'users-pjax']); ?>
    <div class="card mb-3">
        <div class="card-body">
            <?php echo $this->render('_search', ['model' => $searchModel]); ?>
        </div>
    </div>
    <div class="card">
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
                                    'attribute' => 'created_at',
                                    'format' => 'datetime',
                                    'visible' => Yii::$app->privilegeRole->can('tenantAdmin')
                                ],
                                [
                                    'attribute' => 'email',
                                    'format' => 'raw',
                                    'value' => function ($data) {
                                        if (strpos($data->email, '@fakemail.com') === false) {
                                            return Html::a($data->email, Url::toRoute(['/users/view', 'id' => $data->id]));
                                        }
                                    },
                                ],
                                'first_name',
                                'last_name',
                                [
                                    'attribute' => 'privilege',
                                    'label' => Yii::t('app', 'Role'),
                                    'format' => 'raw',
                                    'value' => function ($data) use ($privilege_list) {
                                        return $privilege_list[$data->role_id] ?? Yii::t('app', 'N/A');
                                    },
                                ],
                                [
                                    'attribute' => 'is_active',
                                    'format' => 'raw',
                                    'value' => function ($data) {
                                        return $data->getBadgeStatusList()[$data->is_active];
                                    },
                                ],

                                [
                                    'class' => 'yii\grid\ActionColumn',
                                    'template' => '{view} {delete}',
                                    'contentOptions' => [
                                        'style' => 'width: 65px; text-align: center;'
                                    ],
                                    'buttons' => [
                                        'view' => function ($url, $model) {
                                            $url = Url::to(['view', 'id' => $model->id]);
                                            return Html::a('<i class="fas fa-eye"></i>', $url, [
                                                'title' => Yii::t('app', 'View'),
                                                'class' => 'btn-icon text-primary',
                                                'style' => 'border: none; background: none; padding: 0;'
                                            ]);
                                        },
                                        'delete' => function ($url, $model) {
                                            // Non permettere eliminazione del proprio account
                                            $userId = Yii::$app->user->identity->id ?? null;
                                            if ($userId && $model->id == $userId) {
                                                return Html::tag('span', '<i class="fas fa-trash"></i>', [
                                                    'title' => Yii::t('app', 'You cannot delete your own account'),
                                                    'class' => 'btn-icon text-muted ms-2',
                                                    'style' => 'cursor: not-allowed;',
                                                ]);
                                            }
                                            $url = Url::to(['delete', 'id' => $model->id]);
                                            return Html::a('<i class="fas fa-trash"></i>', $url, [
                                                'title' => Yii::t('app', 'Delete'),
                                                'class' => 'text-danger ms-2',
                                                'data' => [
                                                    'confirm' => Yii::t('app', 'Warning! Do you want to proceed?'),
                                                    'method' => 'post',
                                                ],
                                            ]);
                                        }
                                    ],
                                ],
                            ],
                        ]); ?>
                    </div>
        </div>
    </div>
    <?php Pjax::end(); ?>
</div>
