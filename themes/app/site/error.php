<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $name string */
/* @var $message string */
/* @var $exception Exception */

$this->title = Yii::t('app', 'Error page');
?>

<div class="d-flex justify-content-center">
    <div class="card mt-4" style="max-width: 560px; width: 100%;">
        <div class="card-body text-center py-4">
            <i class="fas fa-exclamation-triangle text-danger fa-3x mb-3"></i>
            <h1 class="h4 mb-3"><?= Html::encode($name) ?></h1>
            <p class="text-muted"><?= nl2br(Html::encode($message)) ?></p>
            <p class="text-muted small">
                <?= Yii::t('app', 'The above error occurred while the Web server was processing your request. Please contact us if you think this is a server error. Thank you. Meanwhile, you may {link}.', [
                    'link' => Html::a(Yii::t('app', 'return to dashboard'), Yii::$app->homeUrl),
                ]) ?>
            </p>
            <?= Html::a('<i class="fas fa-home"></i> ' . Yii::t('app', 'Home'), Yii::$app->homeUrl, ['class' => 'btn btn-primary mt-2']) ?>
        </div>
    </div>
</div>
