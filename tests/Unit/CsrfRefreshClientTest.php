<?php

test('le client axios ne déclenche plus d’alerte native et privilégie le cookie CSRF', function () {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/lib/axios.js');

    expect($source)
        ->not->toContain('alert(')
        ->not->toContain('confirm(')
        ->toContain('XSRF-TOKEN')
        ->toContain("config.headers['X-XSRF-TOKEN'] = xsrfToken")
        ->toContain('window.$toast?.warning')
        ->toContain('response.data?.new_token')
        ->toContain("'/api/csrf-token'")
        ->toContain("'/csrf-token'");
});

test('les routes de rafraîchissement CSRF ne régénèrent plus le token renvoyé', function () {
    $apiRoutes = file_get_contents(dirname(__DIR__, 2).'/routes/api.php');
    $webRoutes = file_get_contents(dirname(__DIR__, 2).'/routes/exsafe.php');

    expect($apiRoutes)->not->toContain('session()->regenerateToken();');
    expect($webRoutes)
        ->not->toContain('session()->regenerateToken();')
        ->and(substr_count($webRoutes, "Route::get('/csrf-token'"))->toBe(1);
});
