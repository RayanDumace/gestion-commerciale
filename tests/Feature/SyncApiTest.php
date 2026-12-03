<?php

it('does not require a csrf token for sync api requests', function () {
    config(['sync.remote_token' => 'expected-sync-token']);

    $response = $this->postJson('/api/sync/push', [
        'device_id' => 'test-device',
        'changes' => [],
    ], [
        'Authorization' => 'Bearer invalid-token',
    ]);

    $response->assertUnauthorized();
});
