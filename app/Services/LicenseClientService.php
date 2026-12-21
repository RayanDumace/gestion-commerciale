<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LicenseClientService
{
    public const GRACE_DAYS = 7;

    public const CLOCK_ROLLBACK_TOLERANCE_SECONDS = 120;

    public const CLOCK_MIN_YEAR = 2025;

    public const CLOCK_MAX_YEAR = 2036;

    public function isDesktop(): bool
    {
        return (bool) config('nativephp-internal.running', false);
    }

    public function activationFilePath(): string
    {
        return storage_path('app/license_activation.json');
    }

    /**
     * @return array<string, mixed>
     */
    public function localState(): array
    {
        $path = $this->activationFilePath();
        if (! is_file($path)) {
            return [];
        }

        try {
            $data = json_decode((string) File::get($path), true);
        } catch (\Throwable) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function saveLocalState(array $state): void
    {
        $path = $this->activationFilePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function deviceId(): string
    {
        $state = $this->localState();
        $deviceId = $state['device_id'] ?? null;
        if (is_string($deviceId) && $this->isUuid($deviceId)) {
            return $deviceId;
        }

        $deviceId = (string) Str::uuid();
        $state['device_id'] = $deviceId;
        $this->saveLocalState($state);

        return $deviceId;
    }

    public function licenseKey(): ?string
    {
        $key = $this->localState()['license_key'] ?? null;

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function hasLocalActivation(): bool
    {
        $state = $this->localState();

        return is_string($state['license_key'] ?? null)
            && trim((string) $state['license_key']) !== ''
            && is_array($state['activation'] ?? null);
    }

    public function lastSuccessfulValidationAt(): ?Carbon
    {
        $value = $this->localState()['last_successful_validation_at'] ?? null;
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function isWithinGracePeriod(): bool
    {
        $last = $this->lastSuccessfulValidationAt();

        return $last !== null && $last->gte(now()->subDays(self::GRACE_DAYS));
    }

    public function needsRemoteValidation(int $hours = 6): bool
    {
        $last = $this->lastSuccessfulValidationAt();

        return $last === null || $last->lt(now()->subHours($hours));
    }

    public function graceEndsAt(): ?Carbon
    {
        $last = $this->lastSuccessfulValidationAt();

        return $last?->copy()->addDays(self::GRACE_DAYS);
    }

    public function lastSeenAt(): ?Carbon
    {
        $value = $this->localState()['last_seen_at'] ?? null;
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function recordClockSeen(): void
    {
        $state = $this->localState();
        $state['last_seen_at'] = now()->toIso8601String();
        $this->saveLocalState($state);
    }

    public function refreshOnStartup(): array
    {
        if (! $this->isDesktop() || ! $this->hasLocalActivation()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Aucune activation locale à rafraîchir.'];
        }

        return $this->validateRemote();
    }

    /**
     * @return array{reason: string, message: string}|null
     */
    public function localLicenseIssue(): ?array
    {
        $state = $this->localState();
        $activation = $state['activation'] ?? null;
        if (! is_array($activation)) {
            return null;
        }

        $license = $activation['license'] ?? null;
        if (! is_array($license)) {
            return null;
        }

        $status = $license['status'] ?? null;
        if (is_string($status) && $status !== '' && $status !== 'active') {
            $label = match ($status) {
                'revoked' => 'révoquée',
                'suspended' => 'suspendue',
                'pending' => 'en attente de validation',
                default => $status,
            };

            return [
                'reason' => 'license_'.$status,
                'message' => "Cette licence est {$label}. Contactez votre fournisseur pour régulariser la situation.",
            ];
        }

        $isLifetime = (bool) ($license['is_lifetime'] ?? ($license['type'] ?? null) === 'lifetime');
        $expiresAt = $license['expires_at'] ?? null;
        if (! $isLifetime && is_string($expiresAt) && trim($expiresAt) !== '') {
            try {
                $expiry = Carbon::parse($expiresAt);
            } catch (\Throwable) {
                $expiry = null;
            }

            if ($expiry !== null && $expiry->isPast()) {
                return [
                    'reason' => 'license_expired',
                    'message' => "Cette licence a expiré le {$expiry->format('d/m/Y à H:i')}. Contactez votre fournisseur pour renouveler votre licence.",
                ];
            }
        }

        return null;
    }

    /**
     * @return array{ok: bool, reason: string, message: string, system_time?: string, reference_time?: string|null}|null
     */
    public function clockIssue(): ?array
    {
        $now = now();
        $year = (int) $now->year;

        if ($year < self::CLOCK_MIN_YEAR || $year > self::CLOCK_MAX_YEAR) {
            return [
                'ok' => false,
                'reason' => 'clock_invalid',
                'message' => "La date/heure de cet ordinateur semble incorrecte ({$now->format('d/m/Y H:i')}). Veuillez régler la date et l’heure du système, puis réessayer.",
                'system_time' => $now->toIso8601String(),
                'reference_time' => null,
            ];
        }

        $reference = $this->lastSuccessfulValidationAt() ?? $this->lastSeenAt();
        if ($reference !== null && $now->lt($reference->copy()->subSeconds(self::CLOCK_ROLLBACK_TOLERANCE_SECONDS))) {
            return [
                'ok' => false,
                'reason' => 'clock_rollback',
                'message' => "L’horloge de cet ordinateur est en retard par rapport à la dernière utilisation connue ({$reference->format('d/m/Y H:i')}). Veuillez remettre la date et l’heure correctes, puis réessayer.",
                'system_time' => $now->toIso8601String(),
                'reference_time' => $reference->toIso8601String(),
            ];
        }

        return null;
    }

    public function serverUrl(): string
    {
        $config = app(\App\Services\DatabaseConfigService::class)->getConfig();
        $url = trim((string) ($config['sync_remote_url'] ?? ''));
        if ($url === '') {
            $url = trim((string) config('sync.remote_url', ''));
        }

        return rtrim($url, '/');
    }

    public function saveServerUrl(string $url): void
    {
        $url = rtrim(trim($url), '/');
        if ($url === '') {
            return;
        }

        $service = app(\App\Services\DatabaseConfigService::class);
        $config = $service->getConfig();
        $config['sync_remote_url'] = $url;
        $service->saveConfig($config);
    }

    /**
     * @return array<string, mixed>
     */
    public function devicePayload(): array
    {
        $user = null;
        try {
            $user = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid()) : null;
        } catch (\Throwable) {
            $user = null;
        }

        $osUsername = get_current_user() ?: ($user['name'] ?? null);
        $hostname = gethostname() ?: null;

        return [
            'device_id' => $this->deviceId(),
            'device_name' => $hostname,
            'os_username' => is_string($osUsername) ? $osUsername : null,
            'os_name' => PHP_OS_FAMILY,
            'os_version' => php_uname('r').' / '.php_uname('v'),
            'app_version' => config('nativephp.version', config('app.version')),
            'timezone' => (string) config('app.timezone', date_default_timezone_get()),
            'locale' => (string) app()->getLocale(),
            'machine_info' => [
                'php_version' => PHP_VERSION,
                'php_sapi' => PHP_SAPI,
                'os' => php_uname(),
                'hostname' => $hostname,
                'machine' => php_uname('m'),
                'arch' => php_uname('m'),
                'user' => $osUsername,
                'laravel_version' => app()->version(),
                'nativephp_running' => $this->isDesktop(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function requestLicense(array $data, ?string $serverUrl = null): array
    {
        if (is_string($serverUrl) && trim($serverUrl) !== '') {
            $this->saveServerUrl($serverUrl);
        }

        $serverUrl = $this->serverUrl();
        if ($serverUrl === '') {
            return ['ok' => false, 'message' => 'URL du serveur de licence non configurée. Renseignez l’URL du serveur distant.'];
        }

        try {
            $response = Http::acceptJson()->timeout(20)->post($serverUrl.'/api/license/request', $data);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Impossible de contacter le serveur: '.$e->getMessage()];
        }

        $data = $response->json();
        if (! is_array($data)) {
            return ['ok' => false, 'message' => 'Réponse invalide du serveur.'];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function activate(string $licenseKey, ?string $serverUrl = null): array
    {
        if (is_string($serverUrl) && trim($serverUrl) !== '') {
            $this->saveServerUrl($serverUrl);
        }

        $serverUrl = $this->serverUrl();
        if ($serverUrl === '') {
            return ['ok' => false, 'message' => 'URL du serveur de licence non configurée. Renseignez l’URL du serveur distant.'];
        }

        $payload = array_merge($this->devicePayload(), [
            'license_key' => trim($licenseKey),
        ]);

        try {
            $response = Http::acceptJson()->timeout(20)->post($serverUrl.'/api/license/activate', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Impossible de contacter le serveur de licence: '.$e->getMessage()];
        }

        $data = $response->json();
        if (! is_array($data)) {
            $data = ['ok' => false, 'message' => 'Réponse invalide du serveur de licence.'];
        }

        if ($response->successful() && ($data['ok'] ?? false)) {
            $state = $this->localState();
            $state['device_id'] = $this->deviceId();
            $state['license_key'] = trim($licenseKey);
            $state['activation'] = $data;
            $state['last_successful_validation_at'] = now()->toIso8601String();
            $state['last_seen_at'] = now()->toIso8601String();
            $state['last_validation_error'] = null;
            $this->saveLocalState($state);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function validateRemote(?string $licenseKey = null): array
    {
        $licenseKey = $licenseKey ?: $this->licenseKey();
        if (! $licenseKey) {
            return ['ok' => false, 'message' => 'Aucune clé de licence enregistrée localement.'];
        }

        $serverUrl = $this->serverUrl();
        if ($serverUrl === '') {
            return ['ok' => false, 'message' => 'URL du serveur de licence non configurée.', 'network_error' => true];
        }

        $payload = array_merge($this->devicePayload(), [
            'license_key' => $licenseKey,
        ]);

        try {
            $response = Http::acceptJson()->timeout(15)->post($serverUrl.'/api/license/validate', $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Serveur de licence injoignable: '.$e->getMessage(), 'network_error' => true];
        }

        $data = $response->json();
        if (! is_array($data)) {
            $data = ['ok' => false, 'message' => 'Réponse invalide du serveur de licence.'];
        }

        $state = $this->localState();
        $state['device_id'] = $this->deviceId();
        $state['license_key'] = $licenseKey;

        if ($response->successful() && ($data['ok'] ?? false)) {
            $state['activation'] = $data;
            $state['last_successful_validation_at'] = now()->toIso8601String();
            $state['last_seen_at'] = now()->toIso8601String();
            $state['last_validation_error'] = null;
            $this->saveLocalState($state);

            return $data;
        }

        $state['last_validation_error'] = $data['message'] ?? 'Validation refusée.';
        $this->saveLocalState($state);
        $data['network_error'] = $response->status() === 0;

        return $data;
    }

    /**
     * @return array{allowed: bool, reason: string, message: string}
     */
    public function checkAccess(bool $forceRemote = false): array
    {
        if (! $this->isDesktop()) {
            return ['allowed' => true, 'reason' => 'not_desktop', 'message' => ''];
        }

        $clockIssue = $this->clockIssue();
        if ($clockIssue !== null) {
            return [
                'allowed' => false,
                'reason' => $clockIssue['reason'],
                'message' => $clockIssue['message'],
            ];
        }

        if (! $this->hasLocalActivation()) {
            $this->recordClockSeen();

            return ['allowed' => false, 'reason' => 'missing', 'message' => 'Aucune activation locale trouvée.'];
        }

        $localIssue = $this->localLicenseIssue();
        if ($localIssue !== null) {
            return [
                'allowed' => false,
                'reason' => $localIssue['reason'],
                'message' => $localIssue['message'],
            ];
        }

        if (! $forceRemote && ! $this->needsRemoteValidation()) {
            $this->recordClockSeen();

            return ['allowed' => true, 'reason' => 'recent_validation', 'message' => ''];
        }

        $remote = $this->validateRemote();

        if ($remote['ok'] ?? false) {
            $this->recordClockSeen();

            return ['allowed' => true, 'reason' => 'validated', 'message' => ''];
        }

        if (($remote['network_error'] ?? false) && $this->isWithinGracePeriod()) {
            $this->recordClockSeen();

            return [
                'allowed' => true,
                'reason' => 'grace',
                'message' => 'Validation en ligne impossible, période de grâce active.',
            ];
        }

        if (($remote['network_error'] ?? false) && ! $this->isWithinGracePeriod()) {
            return [
                'allowed' => false,
                'reason' => 'grace_expired',
                'message' => 'La période de grâce est dépassée. Connexion au serveur requise pour revalider la licence. Dernière validation: '.($this->lastSuccessfulValidationAt()?->toDateTimeString() ?? 'jamais').'.',
            ];
        }

        return [
            'allowed' => false,
            'reason' => 'rejected',
            'message' => (string) ($remote['message'] ?? 'Licence invalide.'),
        ];
    }

    public function clearLocalActivation(): void
    {
        $state = $this->localState();
        unset($state['license_key'], $state['activation'], $state['last_successful_validation_at'], $state['last_validation_error']);
        $this->saveLocalState($state);
    }

    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $state = $this->localState();

        return [
            'is_desktop' => $this->isDesktop(),
            'has_local_activation' => $this->hasLocalActivation(),
            'device_id' => $this->deviceId(),
            'license_key_masked' => $this->maskKey($this->licenseKey()),
            'server_url' => $this->serverUrl(),
            'last_successful_validation_at' => $this->lastSuccessfulValidationAt()?->toIso8601String(),
            'grace_ends_at' => $this->graceEndsAt()?->toIso8601String(),
            'within_grace' => $this->isWithinGracePeriod(),
            'grace_days' => self::GRACE_DAYS,
            'last_error' => $state['last_validation_error'] ?? null,
            'last_seen_at' => $this->lastSeenAt()?->toIso8601String(),
            'clock_issue' => $this->clockIssue(),
            'activation' => $state['activation'] ?? null,
            'device' => $this->devicePayload(),
        ];
    }

    private function maskKey(?string $key): ?string
    {
        if (! $key) {
            return null;
        }

        $key = preg_replace('/[^A-Za-z0-9]/', '', $key);
        $len = strlen($key);
        if ($len <= 4) {
            return '****';
        }

        return str_repeat('*', max(0, $len - 4)).substr($key, -4);
    }

    private function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }
}
