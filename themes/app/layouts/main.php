<?php

declare(strict_types=1);

/* @var $this \yii\web\View */
/* @var $content string */

use kartik\dialog\Dialog;
use yii\helpers\Json;

$bsTheme = \app\components\ApplicationTheme::mode();

$yiiOptions = [
    'user_id' => Yii::$app->user->identity->id,
    'spinner' => '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
];
$this->registerJs(
    'var yiiGlobal = ' . Json::htmlEncode($yiiOptions) . ';',
    \yii\web\View::POS_HEAD,
    'yiiGlobal'
);

app\assets\AppThemeAsset::register($this);
app\assets\ServiceWorkerAsset::register($this);

// FontAwesome — reuse local bundle from web/bundles/site/js/font-awesome/
$this->registerJsFile('@web/bundles/site/js/font-awesome/all.js', ['position' => \yii\web\View::POS_HEAD]);

// Per-controller asset bundle
$controllerId = Yii::$app->controller->id;
$camelized = implode('', array_map('ucfirst', explode('-', $controllerId)));
$assetClass = 'app\\assets\\' . $camelized . 'Asset';
if (class_exists($assetClass)) {
    $assetClass::register($this);
}

echo Dialog::widget();
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" data-bs-theme="<?= $bsTheme ?>">
<head>
    <title><?= Yii::$app->name ?> | <?= isset($this->title) ? $this->title : $camelized ?></title>
    <?php
    $this->registerCsrfMetaTags();
    $this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
    $this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1.0, viewport-fit=cover']);
    $this->registerMetaTag(['name' => 'theme-color', 'content' => '#0b2035']);
    $this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description'] ?? '']);
    $this->registerLinkTag(['rel' => 'icon', 'type' => 'image/svg+xml', 'href' => Yii::getAlias('@web/favicon.svg')]);
    $this->registerLinkTag(['rel' => 'manifest', 'href' => '/manifest.json']);
    ?>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<div class="app-shell">
    <?= $this->render('navbar') ?>

    <div class="app-body-row">
        <main class="app-main">
            <?= $this->render('content', ['content' => $content]) ?>
        </main>
    </div>

    <?= $this->render('footer') ?>
</div>

<?php if (!Yii::$app->user->isGuest): ?>
    <?= $this->render('mobile-nav') ?>
<?php endif; ?>

<?= \jambtc\ToastrWidget\Toast::widget() ?>
<?= $this->render('snackbar') ?>


<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
