<?php

declare(strict_types=1);

namespace app\components;

use app\rbac\PrivilegeRole;

final class DashboardWidgetAccess
{
    /**
     * @var array<string, array<int, int>>
     */
    private const WIDGET_ROLE_MATRIX = [
        'filter.dateTo' => PrivilegeRole::ACTIVE_ROLES,
        'filter.onlyIncomplete' => PrivilegeRole::ACTIVE_ROLES,
        'filter.alertThreshold' => [PrivilegeRole::ADMINISTRATOR, PrivilegeRole::ADMINISTRATOR],
        'cards.alertSummary' => [PrivilegeRole::ADMINISTRATOR, PrivilegeRole::ADMINISTRATOR],
        'cards.totalBudget' => PrivilegeRole::ACTIVE_ROLES,
        'cards.totalCommit' => PrivilegeRole::ACTIVE_ROLES,
        'cards.totalPaid' => PrivilegeRole::ACTIVE_ROLES,
        'table.projectOverview' => PrivilegeRole::ACTIVE_ROLES,
        'table.actions' => [PrivilegeRole::ADMINISTRATOR, PrivilegeRole::ADMINISTRATOR],
        'charts.topProjects' => [PrivilegeRole::ADMINISTRATOR, PrivilegeRole::ADMINISTRATOR],
        'charts.expenseByType' => [PrivilegeRole::ADMINISTRATOR, PrivilegeRole::ADMINISTRATOR],
    ];

    /**
     * @return array<string, bool>
     */
    public static function resolveVisibility(int $roleLevel): array
    {
        $normalizedRoleLevel = self::normalizeRoleLevel($roleLevel);
        $visibility = [];

        foreach (self::WIDGET_ROLE_MATRIX as $widgetKey => $allowedRoles) {
            $visibility[$widgetKey] = $normalizedRoleLevel !== null
                && in_array($normalizedRoleLevel, $allowedRoles, true);
        }

        return $visibility;
    }

    /**
     * @return array<string, array<int, int>>
     */
    public static function matrix(): array
    {
        return self::WIDGET_ROLE_MATRIX;
    }

    public static function canView(string $widgetKey, int $roleLevel): bool
    {
        $visibility = self::resolveVisibility($roleLevel);
        return (bool)($visibility[$widgetKey] ?? false);
    }

    private static function normalizeRoleLevel(int $roleLevel): ?int
    {
        $activeRoles = PrivilegeRole::ACTIVE_ROLES;
        rsort($activeRoles, SORT_NUMERIC);

        foreach ($activeRoles as $activeRoleLevel) {
            if ($roleLevel >= $activeRoleLevel) {
                return $activeRoleLevel;
            }
        }

        return null;
    }
}

