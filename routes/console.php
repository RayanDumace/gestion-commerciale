<?php

use App\Services\DatabaseConfigService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sync:reconcile')
    ->everyFiveMinutes()
    ->when(function (): bool {
        if ((string) config('sync.remote_url') === '' || (string) config('sync.remote_token') === '') {
            return false;
        }

        try {
            $configService = app(DatabaseConfigService::class);
            $config = $configService->getConfig();

            return ($config['sync_mode'] ?? 'manual') === 'automatic'
                && $configService->getActualConnectionType() === 'sqlite';
        } catch (\Throwable) {
            return false;
        }
    })
    ->withoutOverlapping();
