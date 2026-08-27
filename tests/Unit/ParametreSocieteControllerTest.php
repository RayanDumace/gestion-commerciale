<?php

namespace Tests\Unit;

use App\Http\Controllers\ParametreSocieteController;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Tests\TestCase;

class ParametreSocieteControllerTest extends TestCase
{
    public function test_rejected_php_logo_upload_does_not_pass_silently(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'logo-test-');
        file_put_contents($temporaryFile, 'invalid upload placeholder');

        $logo = new UploadedFile(
            $temporaryFile,
            'logo.png',
            'image/png',
            UPLOAD_ERR_INI_SIZE,
            true
        );

        $request = Request::create('/entreprise', 'POST', [], [], ['logo' => $logo]);
        $method = new ReflectionMethod(ParametreSocieteController::class, 'validateLogoFile');

        try {
            $method->invoke(new ParametreSocieteController(), $request);
            $this->fail('Un logo rejete par PHP doit produire une erreur de validation.');
        } catch (\ReflectionException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $validationException = $exception instanceof ValidationException
                ? $exception
                : $exception->getPrevious();

            $this->assertInstanceOf(ValidationException::class, $validationException);
            $this->assertArrayHasKey('logo', $validationException->errors());
        } finally {
            @unlink($temporaryFile);
        }
    }
}
