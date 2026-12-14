<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\helpers\Url;

$changeCssModeUrl = Url::to(['/users/change-css-mode']);

$identity = Yii::$app->user->identity;
$displayName = ($identity->first_name ?? 'User') . ' ' . ($identity->last_name ?? '');
?>
<nav class="app-topbar" id="app-topbar">
    <!-- Logo -->
    <a href="<?= Url::to(['/site/index']) ?>" class="app-logo">
        <?= Html::img('@web/bundles/site/images/logo-homeledger.svg', [
            'alt' => Yii::$app->name,
            'style' => 'height:24px;border-radius:5px;',
        ]) ?>
        <span class="d-none d-sm-inline"><?= Html::encode(Yii::$app->name) ?></span>
    </a>

    <div class="app-topbar-right">
        <!-- PWA install -->
        <a class="nav-link d-none" id="pwa-install-btn" href="#"
           onclick="saveOnDesktop(); return false;"
           title="<?= Yii::t('app', 'Install app') ?>">
            <i class="fas fa-download"></i>
        </a>

        <!-- Dark mode toggle -->
        <a class="nav-link" href="#" id="cssmodeSwitch"
           data-url="<?= Html::encode($changeCssModeUrl) ?>"
           title="<?= Yii::t('app', 'Toggle dark mode') ?>">
            <i class="fas fa-adjust"></i>
        </a>

        <!-- User dropdown (desktop only) -->
        <div class="nav-item dropdown d-none d-lg-block">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2"
               href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user-circle fa-lg"></i>
                <span class="d-none d-xl-inline"><?= Html::encode(trim($displayName)) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="<?= Url::to(['/users/me']) ?>">
                        <i class="fas fa-user me-2"></i> <?= Yii::t('app', 'Profile') ?>
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <?= Html::a(
                        '<i class="fas fa-sign-out-alt me-2"></i>' . Yii::t('app', 'Logout'),
                        ['/site/logout'],
                        ['class' => 'dropdown-item', 'data-method' => 'post']
                    ) ?>
                </li>
            </ul>
        </div>
    </div>
</nav>
