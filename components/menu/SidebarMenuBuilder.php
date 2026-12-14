<?php

declare(strict_types=1);

namespace app\components\menu;

use app\components\helpers\RouteHelper;
use Yii;

/**
 * Costruisce gli items della sidebar in un unico punto.
 */
final class SidebarMenuBuilder
{
    private function __construct() {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function build(): array
    {
        $isWebmaster = Yii::$app->privilegeRole->isSysadmin();
        $canManageUsers = Yii::$app->privilegeRole->can('tenantAdmin');

        $items = [
            [
                'label' => Yii::t('app', 'Dashboard'),
                'url' => ['/site/index'],
                'iconStyle' => 'fas',
                'icon' => 'tachometer-alt',
                'options' => ['class' => 'nav-item first-submenu'],
                'active' => (RouteHelper::is('site', ['dashboard']) || RouteHelper::isUrl(['/site/index'])),
            ],
            [
                'label' => Yii::t('app', 'Movements'),
                'url' => ['/transactions/index'],
                'iconStyle' => 'fas',
                'icon' => 'exchange-alt',
                'active' => RouteHelper::is('transactions', ['index', 'create', 'update', 'grid']),
            ],
            [
                'label' => Yii::t('app', 'Reports'),
                'url' => ['/reports/annual'],
                'iconStyle' => 'fas',
                'icon' => 'chart-line',
                'active' => RouteHelper::is('reports', ['annual', 'range']),
            ],
            [
                'label' => Yii::t('app', 'Categories'),
                'url' => ['/categories/index'],
                'iconStyle' => 'fas',
                'icon' => 'tags',
                'active' => RouteHelper::is('categories', ['index', 'create', 'update']),
            ],
            [
                'label' => Yii::t('app', 'Installments'),
                'url' => ['/installments/index'],
                'iconStyle' => 'fas',
                'icon' => 'calendar-alt',
                'active' => RouteHelper::is('installments', ['index', 'create', 'update', 'view']),
            ],
            [
                'label' => Yii::t('app', 'Emails'),
                'url' => ['/email-imports/index'],
                'iconStyle' => 'fas',
                'icon' => 'envelope-open-text',
                'active' => RouteHelper::is('email-imports', ['index', 'view', 'history', 'view-email']),
            ],
            [
                'label' => Yii::t('app', 'Users'),
                'url' => ['/users/index'],
                'iconStyle' => 'fas',
                'icon' => 'users',
                'active' => RouteHelper::is('users', ['index', 'create', 'update', 'view']),
                'visible' => $canManageUsers && !$isWebmaster,
            ],
        ];

        if (!$isWebmaster) {
            return $items;
        }

        $items[] = [
            'label' => Yii::t('app', 'Administration'),
            'icon' => 'toolbox',
            'iconClassAdded' => 'text-danger',
            'items' => [
                [
                    'label' => Yii::t('app', 'Roles'),
                    'url' => ['/roles/index'],
                    'icon' => 'shield-alt',
                    'iconClassAdded' => 'ml-2',
                    'active' => RouteHelper::is('roles', ['index', 'view', 'create', 'update']),
                ],
                [
                    'label' => Yii::t('app', 'Users'),
                    'url' => ['/users/index'],
                    'iconStyle' => 'fas',
                    'icon' => 'users',
                    'iconClassAdded' => 'ml-2',
                    'active' => RouteHelper::is('users', ['index', 'create', 'update', 'view']),
                ],
                [
                    'label' => Yii::t('app', 'Settings'),
                    'url' => ['/settings/index'],
                    'icon' => 'cogs',
                    'iconClassAdded' => 'ml-2',
                    'active' => RouteHelper::is('settings', ['index', 'view', 'create', 'update']),
                ],
            ],
        ];

        return $items;
    }
}
