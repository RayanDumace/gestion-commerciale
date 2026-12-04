<?php

use App\Http\Controllers\ActivityLogController;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function createActivityLogForListing(string $action, string $resource, int $minutesAgo): ActivityLog
{
    return ActivityLog::create([
        'action' => $action,
        'resource' => $resource,
        'description' => "{$action} {$resource}",
        'performed_at' => now()->subMinutes($minutesAgo),
    ]);
}

it('paginates activity logs by ten by default', function (): void {
    foreach (range(1, 12) as $index) {
        createActivityLogForListing('created', 'client', $index);
    }

    $response = app(ActivityLogController::class)->index(Request::create('/api/security/activity-logs', 'GET'));

    expect($response->getStatusCode())->toBe(200);

    $payload = $response->getData(true);

    expect($payload['data']['data'])->toHaveCount(10)
        ->and($payload['data']['per_page'])->toBe(10)
        ->and($payload['data']['total'])->toBe(12)
        ->and($payload['data']['last_page'])->toBe(2);
});

it('filters activity logs by action and resource', function (): void {
    createActivityLogForListing('created', 'client', 1);
    createActivityLogForListing('created', 'facture', 2);
    createActivityLogForListing('updated', 'client', 3);

    $response = app(ActivityLogController::class)->index(Request::create(
        '/api/security/activity-logs',
        'GET',
        ['action' => 'created', 'resource' => 'client'],
    ));

    $payload = $response->getData(true);

    expect($payload['data']['data'])->toHaveCount(1)
        ->and($payload['data']['data'][0]['action'])->toBe('created')
        ->and($payload['data']['data'][0]['resource'])->toBe('client');
});
