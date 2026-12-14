<?php

declare(strict_types=1);

use app\components\helpers\RouteHelper;
use yii\helpers\Html;
use yii\helpers\Url;

// SIP-036: only the 5 daily actions in the bottom nav on mobile.
// Categories and Users are reachable from the Profile hub on mobile,
// and stay visible as extra items on desktop (≥992px) where space allows.
$isAdmin = Yii::$app->privilegeRole->can('tenantAdmin');
$desktopItems = $isAdmin ? 7 : 6;
?>
<nav class="mobile-bottom-nav" style="--desktop-nav-items: <?= $desktopItems ?>;" aria-label="<?= Html::encode(Yii::t('app', 'Mobile navigation')) ?>">
    <a href="<?= Url::to(['/site/index']) ?>" class="mobile-bottom-nav__item <?= RouteHelper::is('site', ['index', 'dashboard']) ? 'is-active' : '' ?>">
        <i class="fas fa-home"></i>
        <span><?= Yii::t('app', 'Home') ?></span>
    </a>

    <a href="<?= Url::to(['/transactions/index']) ?>" class="mobile-bottom-nav__item <?= RouteHelper::is('transactions', ['index', 'create', 'update', 'grid']) ? 'is-active' : '' ?>">
        <i class="fas fa-exchange-alt"></i>
        <span><?= Yii::t('app', 'Movements') ?></span>
    </a>

    <a href="<?= Url::to(['/reports/annual']) ?>" class="mobile-bottom-nav__item <?= RouteHelper::is('reports', ['annual', 'range']) ? 'is-active' : '' ?>">
        <i class="fas fa-chart-line"></i>
        <span><?= Yii::t('app', 'Reports') ?></span>
    </a>

    <a href="<?= Url::to(['/email-imports/index']) ?>" class="mobile-bottom-nav__item <?= RouteHelper::is('email-imports', ['index', 'view', 'history', 'view-email']) ? 'is-active' : '' ?>">
        <i class="fas fa-envelope-open-text"></i>
        <span><?= Yii::t('app', 'Emails') ?></span>
    </a>

    <a href="<?= Url::to(['/categories/index']) ?>" class="mobile-bottom-nav__item mobile-bottom-nav__item--desktop <?= RouteHelper::is('categories', ['index', 'create', 'update']) ? 'is-active' : '' ?>">
        <i class="fas fa-tags"></i>
        <span><?= Yii::t('app', 'Categories') ?></span>
    </a>

    <?php if ($isAdmin): ?>
        <a href="<?= Url::to(['/users/index']) ?>" class="mobile-bottom-nav__item mobile-bottom-nav__item--desktop <?= RouteHelper::is('users', ['index', 'create', 'update', 'view']) ? 'is-active' : '' ?>">
            <i class="fas fa-users"></i>
            <span><?= Yii::t('app', 'Users') ?></span>
        </a>
    <?php endif; ?>

    <a href="<?= Url::to(['/users/me']) ?>" class="mobile-bottom-nav__item <?= RouteHelper::is('users', ['me', 'change-password', 'change-name']) ? 'is-active' : '' ?>">
        <i class="fas fa-user"></i>
        <span><?= Yii::t('app', 'Profile') ?></span>
    </a>
</nav>
