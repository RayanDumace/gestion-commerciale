<?php

namespace App\Providers;

use App\Services\LicenseClientService;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Alert;
use Native\Desktop\Facades\App;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        if (config('nativephp-internal.running')) {
            $this->ensureSystemClockIsValid();
            $this->refreshLicenseOnStartup();
        }

        Window::open()
            ->width(1280)
            ->height(800);
    }

    protected function refreshLicenseOnStartup(): void
    {
        try {
            /** @var LicenseClientService $license */
            $license = app(LicenseClientService::class);
            $license->refreshOnStartup();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function ensureSystemClockIsValid(): void
    {
        try {
            /** @var LicenseClientService $license */
            $license = app(LicenseClientService::class);

            while (true) {
                $issue = $license->clockIssue();

                if ($issue === null) {
                    $license->recordClockSeen();

                    return;
                }

                $choice = Alert::new()
                    ->type('warning')
                    ->title('Date et heure incorrectes')
                    ->detail(($issue['message'] ?? 'Horloge système invalide.')."\n\nRéglez la date et l’heure de votre ordinateur dans les paramètres système, puis cliquez sur « Vérifier à nouveau ».")
                    ->buttons(['Vérifier à nouveau', 'Quitter'])
                    ->defaultId(0)
                    ->cancelId(1)
                    ->show('L’horloge de cet ordinateur doit être correcte avant d’ouvrir l’application.');

                if ($choice !== 0) {
                    App::quit();

                    return;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
        ];
    }
}
