<?php

use App\Http\Controllers\ParametreSocieteController;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('returns a logo validation error when PHP rejects an upload without a temporary file', function (int $uploadError) {
    $logo = new UploadedFile('', 'logo.png', 'image/png', $uploadError, true);
    $request = Request::create('/entreprise', 'POST', [], [], ['logo' => $logo]);
    $method = new ReflectionMethod(ParametreSocieteController::class, 'validateLogoFile');

    try {
        $method->invoke(new ParametreSocieteController, $request);
        test()->fail('Un logo refusé par PHP doit produire une erreur de validation.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('logo');
    }
})->with([UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE, UPLOAD_ERR_PARTIAL, UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION]);

it('accepts a valid PNG logo', function () {
    $request = Request::create('/entreprise', 'POST', [], [], [
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);
    $method = new ReflectionMethod(ParametreSocieteController::class, 'validateLogoFile');

    expect($method->invoke(new ParametreSocieteController, $request))->toBeNull();
});

it('accepts a valid PNG logo transported in JSON', function () {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    $request = Request::create('/entreprise', 'PUT', [
        'logo_data' => 'data:image/png;base64,'.base64_encode($png),
    ]);
    $method = new ReflectionMethod(ParametreSocieteController::class, 'validateLogoFile');

    expect($method->invoke(new ParametreSocieteController, $request))->toBeNull();
});

it('rejects invalid image content transported in JSON', function () {
    $request = Request::create('/entreprise', 'PUT', [
        'logo_data' => 'data:image/png;base64,'.base64_encode('not an image'),
    ]);
    $method = new ReflectionMethod(ParametreSocieteController::class, 'validateLogoFile');

    $method->invoke(new ParametreSocieteController, $request);
})->throws(ValidationException::class);
