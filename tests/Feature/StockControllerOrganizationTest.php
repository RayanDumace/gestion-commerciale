<?php

use App\Http\Controllers\EntreeStockController;
use App\Http\Controllers\MouvementStockController;
use App\Http\Controllers\SortieStockController;

test('chaque route de stock utilise son controleur dedie', function () {
    $controllersParPrefixe = [
        'entrees-stock' => EntreeStockController::class,
        'sorties-stock' => SortieStockController::class,
        'mouvements-stock' => MouvementStockController::class,
    ];

    $routes = collect(app('router')->getRoutes()->getRoutes());

    foreach ($controllersParPrefixe as $prefixe => $controleurAttendu) {
        $routesDuModule = $routes->filter(
            fn ($route) => $route->uri() === $prefixe || str_starts_with($route->uri(), $prefixe.'/'),
        );

        expect($routesDuModule)->not->toBeEmpty();

        foreach ($routesDuModule as $route) {
            $action = $route->getActionName();

            expect($action)->toStartWith($controleurAttendu.'@');

            [, $methode] = explode('@', $action, 2);
            expect(method_exists($controleurAttendu, $methode))->toBeTrue();
        }
    }
});

test('le controleur entree stock mal orthographie a ete supprime', function () {
    expect(file_exists(app_path('Http/Controllers/EntreStockController.php')))->toBeFalse();
});
