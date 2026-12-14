<?php

use yii\helpers\Html; // needed for Html::encode in footer link

$hash = '';
if (file_exists(Yii::getAlias('@webroot/commit.txt'))) {
    $hash = trim(file_get_contents(Yii::getAlias('@webroot/commit.txt')));
}
?>
<footer class="app-footer d-none d-lg-block">
    &copy; <?= date('Y') ?>
    <a href="<?= Html::encode(Yii::$app->params['footer_link']) ?>"><?= Html::encode(Yii::$app->params['footer_society']) ?></a>
    <span class="ms-3 text-muted">v<?= Yii::$app->params['version'] ?><?= $hash ? " ({$hash})" : '' ?></span>
    <?= Html::a(Yii::t('app', 'Privacy policy'), ['/site/policy'], ['class' => 'ms-3']) ?>
</footer>
