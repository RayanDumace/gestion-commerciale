<?php

use App\Http\Middleware\PublishDataChanges;
use App\Support\DataChanges;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;

it('resolves an action-specific write set with the touched identifier', function (): void {
    $changes = app(DataChanges::class);

    $tags = $changes->resolve(
        'POST',
        'App\Http\Controllers\ProformaController@convertirEnFacture',
        'proformas/12/convertir',
        ['proforma' => 12],
    );

    expect($tags)
        ->toContain('proformas', 'factures', 'clients', 'creances')
        ->toContain('proformas:12');
});

it('prefers the controller mapping when the action is not listed', function (): void {
    $changes = app(DataChanges::class);

    $tags = $changes->resolve(
        'PUT',
        'App\Http\Controllers\VilleController@update',
        'villes/8',
        ['ville' => 8],
    );

    expect($tags)->toContain('villes')->toContain('villes:8');
});

it('falls back to the path mapping for unmapped actions', function (): void {
    $changes = app(DataChanges::class);

    $tags = $changes->resolve('DELETE', 'Closure', 'clients/9', ['client' => 9]);

    expect($tags)->toContain('clients')->toContain('clients:9');
});

it('includes contextual tags declared by the controller', function (): void {
    $changes = app(DataChanges::class);
    $changes->touch('avoirs');

    $tags = $changes->resolve(
        'POST',
        'App\Http\Controllers\DocumentDuplicationController',
        'documents/avoir/3/dupliquer',
    );

    expect($tags)->toBe(['avoirs']);
});

it('ignores read requests', function (): void {
    $changes = app(DataChanges::class);

    expect($changes->resolve('GET', 'App\Http\Controllers\VilleController@index', 'villes'))->toBe([]);
});

it('publishes the data change header on successful mutations', function (): void {
    $request = Request::create('/clients', 'POST');

    $response = app(PublishDataChanges::class)->handle($request, fn (): Response => new Response('', 201));

    expect($response->headers->get('X-Data-Changed'))->toBe('clients');
});

it('does not publish the header on read requests or failed mutations', function (): void {
    $middleware = app(PublishDataChanges::class);

    $read = $middleware->handle(Request::create('/clients', 'GET'), fn (): Response => new Response('', 200));
    $failed = $middleware->handle(Request::create('/clients', 'POST'), fn (): Response => new Response('', 422));

    expect($read->headers->has('X-Data-Changed'))->toBeFalse()
        ->and($failed->headers->has('X-Data-Changed'))->toBeFalse();
});

it('does not publish the header on a login redirect', function (): void {
    $request = Request::create('/clients', 'POST');

    $response = app(PublishDataChanges::class)->handle(
        $request,
        fn (): RedirectResponse => new RedirectResponse('/login'),
    );

    expect($response->headers->has('X-Data-Changed'))->toBeFalse();
});
