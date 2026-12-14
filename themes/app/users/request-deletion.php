<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\models\Users */

$this->title = Yii::t('app', 'Delete account');
$deletionTime = date('d/m/Y H:i', time() + 86400);
?>

<div class="container-fluid" style="max-width:480px;">
    <h1 class="h4 mb-3"><?= Html::encode($this->title) ?></h1>

    <div class="card border-danger mb-3">
        <div class="card-body">
            <p class="mb-2"><strong><?= Yii::t('app', 'This action will permanently delete:') ?></strong></p>
            <ul class="mb-3">
                <li><?= Yii::t('app', 'Your account') ?></li>
                <li><?= Yii::t('app', 'All your household data (transactions, categories, reports)') ?></li>
                <li><?= Yii::t('app', 'All imported emails and drafts') ?></li>
            </ul>
            <p class="text-muted small mb-0">
                <?= Yii::t('app', 'Deletion scheduled at: {time}', ['time' => $deletionTime]) ?>
            </p>
        </div>
    </div>

    <?= Html::beginForm(['request-deletion'], 'post', ['class' => 'd-grid gap-2']) ?>
        <?= Html::submitButton(
            '<i class="fas fa-trash-alt me-2"></i>' . Yii::t('app', 'Confirm deletion'),
            ['class' => 'btn btn-danger']
        ) ?>
    <?= Html::endForm() ?>

    <?= Html::a(
        Yii::t('app', 'Cancel'),
        ['me'],
        ['class' => 'btn btn-outline-secondary w-100 mt-2']
    ) ?>
</div>
