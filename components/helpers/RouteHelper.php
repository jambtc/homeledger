<?php

declare(strict_types=1);

namespace app\components\helpers;

use Yii;

/**
 * Helper per confronti di route e stato "active" nel menu.
 */
final class RouteHelper
{
    private function __construct() {}

    /**
     * Ritorna controller/action correnti in modo sicuro.
     *
     * @return array{controller:string, action:string, route:string}
     */
    public static function current(): array
    {
        $controller = Yii::$app->controller;
        $controllerId = $controller->id ?? '';
        $actionId = $controller->action->id ?? '';
        $route = $controller->route ?? ($controllerId . '/' . $actionId);

        return [
            'controller' => (string)$controllerId,
            'action'     => (string)$actionId,
            'route'      => (string)$route,
        ];
    }

    /**
     * Active check basato su controller e lista azioni.
     *
     * @param string $controllerId
     * @param string[] $actions Se vuoto => qualunque azione del controller
     */
    public static function is(string $controllerId, array $actions = []): bool
    {
        $cur = self::current();
        if ($cur['controller'] !== $controllerId) {
            return false;
        }
        if ($actions === []) {
            return true;
        }
        return in_array($cur['action'], $actions, true);
    }

    /**
     * Active check basato su route "controller/action".
     * Supporta anche route con prefisso (es: "settings/*").
     *
     * @param string|string[] $routes
     */
    public static function isRoute(string|array $routes): bool
    {
        $curRoute = self::current()['route'];

        $routes = is_array($routes) ? $routes : [$routes];

        foreach ($routes as $route) {
            $route = trim($route);

            if ($route === $curRoute) {
                return true;
            }

            // wildcard "controller/*"
            if (str_ends_with($route, '/*')) {
                $prefix = substr($route, 0, -2);
                if ($prefix !== '' && str_starts_with($curRoute, $prefix . '/')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Active check basato su URL array Yii, es: ['/users/index'] o ['users/index', 'id'=>1].
     * Confronta solo la route normalizzata.
     *
     * @param array $url
     */
    public static function isUrl(array $url): bool
    {
        $route = $url[0] ?? '';
        if (!is_string($route) || $route === '') {
            return false;
        }

        // Normalizza: "/users/index" -> "users/index"
        $route = ltrim($route, '/');

        return self::isRoute($route);
    }
}
