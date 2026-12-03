<?php

test('le rafraîchissement CSRF de l’API renvoie le token courant de la session', function () {
    $response = $this->getJson('/api/csrf-token')->assertOk();

    $token = $response->json('token');

    expect($token)
        ->toBeString()
        ->not->toBeEmpty()
        ->toBe(session('_token'));
});

test('le rafraîchissement CSRF web renvoie le token courant de la session', function () {
    $response = $this->getJson('/csrf-token')->assertOk();

    $token = $response->json('token');

    expect($token)
        ->toBeString()
        ->not->toBeEmpty()
        ->toBe(session('_token'));
});

test('deux rafraîchissements successifs conservent le même token de session', function () {
    $premier = $this->getJson('/api/csrf-token')->assertOk()->json('token');
    $second = $this->getJson('/api/csrf-token')->assertOk()->json('token');

    expect($second)
        ->toBe($premier)
        ->toBe(session('_token'));
});
