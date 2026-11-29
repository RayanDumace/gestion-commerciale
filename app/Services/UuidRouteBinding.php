<?php

namespace App\Services;

use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Reflector;
use Illuminate\Support\Str;

class UuidRouteBinding
{
    /**
     * Resolve implicit Eloquent route parameters from UUIDs as well as primary keys.
     */
    public static function register(): void
    {
        RouteFacade::substituteImplicitBindingsUsing(function ($container, Route $route, callable $default): void {
            $parameters = $route->parameters();

            foreach ($route->signatureParameters(['subClass' => UrlRoutable::class]) as $parameter) {
                $name = self::parameterName($parameter->getName(), $parameters);

                if ($name === null) {
                    continue;
                }

                $value = $parameters[$name];
                $class = Reflector::getParameterClassName($parameter);

                if ($class === null || ! is_a($class, \Illuminate\Database\Eloquent\Model::class, true)) {
                    continue;
                }

                if (! UuidForeignKeyResolver::isUuid($value)) {
                    continue;
                }

                $model = UuidForeignKeyResolver::findModel($class, $value);
                if ($model !== null) {
                    $route->setParameter($name, $model);
                }
            }

            $default();
        });
    }

    /**
     * Mirrors Laravel's implicit parameter name resolution.
     *
     * @param  array<string, mixed>  $parameters
     */
    private static function parameterName(string $name, array $parameters): ?string
    {
        if (array_key_exists($name, $parameters)) {
            return $name;
        }

        $snakedName = Str::snake($name);

        return array_key_exists($snakedName, $parameters) ? $snakedName : null;
    }
}
