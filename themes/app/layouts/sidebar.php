<?php

declare(strict_types=1);

use app\components\menu\SidebarMenuBuilder;
use yii\helpers\Html;
use yii\helpers\Url;

$items = SidebarMenuBuilder::build();

/**
 * Render a flat list of sidebar nav items.
 * Items with 'items' key render as a collapsible section.
 */
function renderSidebarItems(array $items, string $prefix = ''): string
{
    $html = '<ul class="nav flex-column">';
    $idx = 0;
    foreach ($items as $item) {
        if (isset($item['visible']) && !$item['visible']) {
            continue;
        }
        $active = ($item['active'] ?? false);
        $icon = $item['icon'] ?? '';
        $iconStyle = $item['iconStyle'] ?? 'fas';
        $label = Html::encode($item['label'] ?? '');

        if (!empty($item['items'])) {
            // Collapsible submenu
            $collapseId = $prefix . 'submenu-' . $idx;
            $expanded = false;
            foreach ($item['items'] as $child) {
                if ($child['active'] ?? false) { $expanded = true; break; }
            }
            $html .= '<li class="nav-item">';
            $html .= '<a class="nav-link sidebar-submenu-toggle" href="#' . $collapseId . '" '
                . 'data-bs-toggle="collapse" aria-expanded="' . ($expanded ? 'true' : 'false') . '">';
            if ($icon) {
                $html .= '<i class="' . $iconStyle . ' fa-' . Html::encode($icon) . '"></i>';
            }
            $html .= ' ' . $label;
            $html .= '<i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>';
            $html .= '</a>';
            $html .= '<div class="collapse' . ($expanded ? ' show' : '') . '" id="' . $collapseId . '">';
            $html .= '<ul class="nav flex-column sidebar-submenu">';
            foreach ($item['items'] as $child) {
                if (isset($child['visible']) && !$child['visible']) continue;
                $childActive = ($child['active'] ?? false);
                $childIcon = $child['icon'] ?? '';
                $childStyle = $child['iconStyle'] ?? 'fas';
                $html .= '<li class="nav-item">';
                $html .= '<a class="nav-link' . ($childActive ? ' active' : '') . '" href="' . Url::to($child['url']) . '">';
                if ($childIcon) {
                    $html .= '<i class="' . $childStyle . ' fa-' . Html::encode($childIcon) . '"></i>';
                }
                $html .= ' ' . Html::encode($child['label'] ?? '') . '</a>';
                $html .= '</li>';
            }
            $html .= '</ul></div></li>';
        } else {
            $html .= '<li class="nav-item">';
            $html .= '<a class="nav-link' . ($active ? ' active' : '') . '" href="' . Url::to($item['url']) . '">';
            if ($icon) {
                $html .= '<i class="' . $iconStyle . ' fa-' . Html::encode($icon) . '"></i>';
            }
            $html .= ' ' . $label . '</a>';
            $html .= '</li>';
        }
        $idx++;
    }
    $html .= '</ul>';
    return $html;
}
?>
<aside class="app-sidebar d-none d-lg-flex flex-column" id="app-sidebar">
    <div class="app-sidebar__brand">
        <?= Html::img('@web/bundles/site/images/logo-homeledger.svg', [
            'alt' => Yii::$app->name,
            'style' => 'height:22px;border-radius:5px;opacity:.9;',
        ]) ?>
    </div>
    <nav class="app-sidebar__nav flex-grow-1">
        <?= renderSidebarItems($items) ?>
    </nav>
</aside>
