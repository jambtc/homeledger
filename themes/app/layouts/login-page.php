<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\AppLoginPageAsset;
use app\assets\ServiceWorkerAsset;
use app\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\helpers\Html;

AppLoginPageAsset::register($this);
ServiceWorkerAsset::register($this);

$this->registerJsFile('@web/bundles/site/js/font-awesome/all.js', ['position' => \yii\web\View::POS_HEAD]);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>" data-bs-theme="<?= \app\components\ApplicationTheme::mode() ?>">
<head>
    <title><?= Html::encode($this->title) ?></title>
    <?php
    $this->registerCsrfMetaTags();
    $this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
    $this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1.0']);
    $this->registerMetaTag(['name' => 'theme-color', 'content' => '#000000']);
    if (!empty($this->params['meta_description'])) {
        $this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description']]);
    }
    // Login, sign-up, password and error pages stay out of search engines; only the public landing opts in.
    if (empty($this->params['indexable'])) {
        $this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow'], 'robots');
    }
    $this->registerLinkTag(['rel' => 'icon', 'type' => 'image/svg+xml', 'href' => Yii::getAlias('@web/favicon.svg')]);
    $this->registerLinkTag(['rel' => 'manifest', 'href' => '/manifest.json']);
    ?>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<div class="login-shell">
    <main id="main" class="login-main" role="main">
        <div class="login-stage">
            <?php if (!empty($this->params['breadcrumbs'])): ?>
                <?= Breadcrumbs::widget(['links' => $this->params['breadcrumbs']]) ?>
            <?php endif; ?>

            <?= \jambtc\ToastrWidget\Toast::widget() ?>

            <section class="auth-page-slot">
                <?= Alert::widget() ?>
                <?= $content ?>
            </section>
        </div>
    </main>

    <footer class="app-footer mt-auto py-2 text-center">
        &copy; <?= date('Y') ?>
        <a href="<?= Html::encode(Yii::$app->params['footer_link']) ?>"><?= Html::encode(Yii::$app->params['footer_society']) ?></a>
        &mdash; v<?= Yii::$app->params['version'] ?>
        &mdash; <?= Html::a(Yii::t('app', 'Privacy policy'), ['/site/policy']) ?>
    </footer>

    <?= $this->render('snackbar') ?>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
