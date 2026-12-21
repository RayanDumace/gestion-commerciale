<?php

namespace App\Services;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseValidationLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LicenseService
{
    public const GRACE_DAYS = 7;

    /**
     * @return array{license: License, plain_key: string}
     */
    public function createLicense(array $data): array
    {
        $plainKey = $this->generateKey();

        $license = License::query()->create([
            'key_hash' => $this->hashKey($plainKey),
            'key_encrypted' => Crypt::encryptString($plainKey),
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_whatsapp' => $data['customer_whatsapp'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'customer_address' => $data['customer_address'] ?? null,
            'customer_city' => $data['customer_city'] ?? null,
            'type' => $data['type'],
            'starts_at' => $data['starts_at'] ?? now(),
            'expires_at' => $data['type'] === 'annual' ? ($data['expires_at'] ?? now()->addYear()) : null,
            'max_devices' => max(1, (int) ($data['max_devices'] ?? 1)),
            'status' => $data['status'] ?? 'active',
            'notes' => $data['notes'] ?? null,
        ]);

        return ['license' => $license->fresh(), 'plain_key' => $plainKey];
    }

    /**
     * @return array{license: License, plain_key: string}
     */
    public function createLicenseRequest(array $data): array
    {
        $plainKey = $this->generateKey();

        $license = License::query()->create([
            'key_hash' => $this->hashKey($plainKey),
            'key_encrypted' => Crypt::encryptString($plainKey),
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_whatsapp' => $data['customer_whatsapp'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'customer_address' => $data['customer_address'] ?? null,
            'customer_city' => $data['customer_city'] ?? null,
            'type' => 'lifetime',
            'starts_at' => now(),
            'expires_at' => null,
            'max_devices' => 1,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        return ['license' => $license->fresh(), 'plain_key' => $plainKey];
    }

    public function generateKey(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $parts = [];

        for ($p = 0; $p < 5; $p++) {
            $part = '';
            for ($i = 0; $i < 4; $i++) {
                $part .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $parts[] = $part;
        }

        return implode('-', $parts);
    }

    public function hashKey(string $key): string
    {
        return hash('sha256', $this->normalizeKey($key));
    }

    public function normalizeKey(string $key): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $key));
    }

    public function findByKey(string $key): ?License
    {
        return License::query()->where('key_hash', $this->hashKey($key))->first();
    }

    public function revealKey(License $license): ?string
    {
        try {
            return Crypt::decryptString($license->key_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array<string, mixed>
     */
    public function activate(string $key, array $device): array
    {
        $license = $this->findByKey($key);
        $context = $this->deviceContext($device);

        if (! $license) {
            $this->log(null, null, 'activate', 'failed', 'Clé de licence introuvable.', $context);

            return $this->fail('Clé de licence invalide.');
        }

        if (! $license->isActiveStatus()) {
            $this->log($license, null, 'activate', 'failed', 'Licence inactive.', $context);

            return $this->fail('Cette licence n’est pas active.');
        }

        if ($license->isExpired()) {
            $this->log($license, null, 'activate', 'failed', 'Licence expirée.', $context);

            return $this->fail('Cette licence a expiré.');
        }

        $deviceHash = $this->hashDeviceId((string) ($context['device_id'] ?? ''));
        if ($deviceHash === '') {
            $this->log($license, null, 'activate', 'failed', 'Empreinte machine manquante.', $context);

            return $this->fail('Identifiant machine manquant.');
        }

        return DB::transaction(function () use ($license, $context, $deviceHash) {
            $existing = LicenseActivation::query()
                ->where('license_id', $license->id)
                ->where('device_id_hash', $deviceHash)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status === 'revoked') {
                    $this->log($license, $existing, 'activate', 'failed', 'Appareil révoqué.', $context, $deviceHash);

                    return $this->fail('Cet appareil a été révoqué. Contactez l’administrateur.');
                }

                $suspect = $this->detectSuspect($existing, $context);
                $existing->fill($this->activationPayload($context, $deviceHash));
                $existing->status = 'active';
                $existing->last_seen_at = now();
                $existing->last_validated_at = now();
                $existing->revoked_at = null;
                if ($suspect) {
                    $existing->is_suspect = true;
                    $existing->suspect_reason = $suspect;
                }
                $existing->save();

                $this->log($license, $existing, 'activate', $suspect ? 'suspect' : 'success', $suspect ?: 'Réactivation du même appareil.', $context, $deviceHash);
                $license->forceFill(['last_validated_at' => now()])->save();

                return $this->success($license, $existing, 'Activation confirmée.');
            }

            $activeCount = LicenseActivation::query()
                ->where('license_id', $license->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $license->max_devices) {
                $this->log($license, null, 'activate', 'failed', 'Nombre maximal de postes atteint.', $context, $deviceHash);

                return $this->fail('Nombre maximal de postes atteint pour cette licence.');
            }

            $activation = LicenseActivation::query()->create(array_merge(
                $this->activationPayload($context, $deviceHash),
                [
                    'license_id' => $license->id,
                    'device_id_hash' => $deviceHash,
                    'status' => 'active',
                    'activated_at' => now(),
                    'last_seen_at' => now(),
                    'last_validated_at' => now(),
                ]
            ));

            $this->log($license, $activation, 'activate', 'success', 'Nouvel appareil activé.', $context, $deviceHash);
            $license->forceFill(['last_validated_at' => now()])->save();

            return $this->success($license, $activation, 'Licence activée.');
        });
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array<string, mixed>
     */
    public function validate(string $key, array $device): array
    {
        $license = $this->findByKey($key);
        $context = $this->deviceContext($device);
        $deviceHash = $this->hashDeviceId((string) ($context['device_id'] ?? ''));

        if (! $license) {
            $this->log(null, null, 'validate', 'failed', 'Clé de licence introuvable.', $context, $deviceHash);

            return $this->fail('Clé de licence invalide.');
        }

        $activation = LicenseActivation::query()
            ->where('license_id', $license->id)
            ->where('device_id_hash', $deviceHash)
            ->first();

        if (! $activation) {
            $this->log($license, null, 'validate', 'failed', 'Appareil non activé.', $context, $deviceHash);

            return $this->fail('Cet appareil n’est pas activé pour cette licence.');
        }

        if ($activation->status !== 'active') {
            $this->log($license, $activation, 'validate', 'failed', 'Appareil non actif.', $context, $deviceHash);

            return $this->fail('Cet appareil n’est plus autorisé.');
        }

        if (! $license->isActiveStatus()) {
            $this->log($license, $activation, 'validate', 'failed', 'Licence inactive.', $context, $deviceHash);

            return $this->fail('Cette licence n’est pas active.');
        }

        if ($license->isExpired()) {
            $this->log($license, $activation, 'validate', 'failed', 'Licence expirée.', $context, $deviceHash);

            return $this->fail('Cette licence a expiré.');
        }

        $suspect = $this->detectSuspect($activation, $context);
        $activation->fill($this->activationPayload($context, $deviceHash));
        $activation->last_seen_at = now();
        $activation->last_validated_at = now();
        if ($suspect) {
            $activation->is_suspect = true;
            $activation->suspect_reason = $suspect;
        }
        $activation->save();

        $license->forceFill(['last_validated_at' => now()])->save();
        $this->log($license, $activation, 'validate', $suspect ? 'suspect' : 'success', $suspect ?: 'Validation réussie.', $context, $deviceHash);

        return $this->success($license, $activation, $suspect ? 'Validation réussie (signal suspect).' : 'Validation réussie.', $suspect);
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array<string, mixed>
     */
    public function deactivate(string $key, array $device): array
    {
        $license = $this->findByKey($key);
        $context = $this->deviceContext($device);
        $deviceHash = $this->hashDeviceId((string) ($context['device_id'] ?? ''));

        if (! $license) {
            return $this->fail('Clé de licence invalide.');
        }

        $activation = LicenseActivation::query()
            ->where('license_id', $license->id)
            ->where('device_id_hash', $deviceHash)
            ->first();

        if (! $activation) {
            return $this->fail('Appareil non trouvé.');
        }

        $activation->forceFill([
            'status' => 'deactivated',
            'revoked_at' => now(),
        ])->save();

        $this->log($license, $activation, 'deactivate', 'success', 'Appareil désactivé.', $context, $deviceHash);

        return ['ok' => true, 'message' => 'Appareil désactivé.'];
    }

    public function revokeActivation(LicenseActivation $activation, ?string $reason = null): void
    {
        $activation->forceFill([
            'status' => 'revoked',
            'revoked_at' => now(),
            'is_suspect' => true,
            'suspect_reason' => $reason ?: $activation->suspect_reason,
        ])->save();

        $this->log($activation->license, $activation, 'deactivate', 'suspect', $reason ?: 'Activation révoquée par admin.', [
            'device_id' => '',
            'device_name' => $activation->device_name,
            'os_username' => $activation->os_username,
            'os_name' => $activation->os_name,
            'os_version' => $activation->os_version,
            'app_version' => $activation->app_version,
            'ip_address' => $activation->ip_address,
            'user_agent' => $activation->user_agent,
            'timezone' => $activation->timezone,
            'locale' => $activation->locale,
            'machine_info' => $activation->machine_info ?? [],
        ], $activation->device_id_hash);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function detectSuspect(LicenseActivation $activation, array $context): ?string
    {
        $reasons = [];

        if ($activation->device_name && ! empty($context['device_name']) && $activation->device_name !== $context['device_name']) {
            $reasons[] = 'nom de machine différent';
        }
        if ($activation->os_username && ! empty($context['os_username']) && $activation->os_username !== $context['os_username']) {
            $reasons[] = 'utilisateur OS différent';
        }
        if ($activation->os_name && ! empty($context['os_name']) && $activation->os_name !== $context['os_name']) {
            $reasons[] = 'système OS différent';
        }
        if ($activation->app_version && ! empty($context['app_version']) && $activation->app_version !== $context['app_version']) {
            // version change is normal, don't flag by itself
        }

        $lastIp = $activation->ip_address;
        $newIp = $context['ip_address'] ?? null;
        if ($lastIp && $newIp && $lastIp !== $newIp && $activation->last_validated_at && $activation->last_validated_at->gt(now()->subMinutes(10))) {
            $reasons[] = 'IP différente en moins de 10 minutes';
        }

        if ($reasons === []) {
            return null;
        }

        return 'Signal suspect: '.implode(', ', $reasons).'.';
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array<string, mixed>
     */
    private function deviceContext(array $device): array
    {
        return [
            'device_id' => (string) ($device['device_id'] ?? ''),
            'device_name' => $this->nullableString($device['device_name'] ?? null),
            'os_username' => $this->nullableString($device['os_username'] ?? null),
            'os_name' => $this->nullableString($device['os_name'] ?? null),
            'os_version' => $this->nullableString($device['os_version'] ?? null),
            'app_version' => $this->nullableString($device['app_version'] ?? null),
            'ip_address' => $this->nullableString($device['ip_address'] ?? null),
            'user_agent' => $this->nullableString($device['user_agent'] ?? null),
            'timezone' => $this->nullableString($device['timezone'] ?? null),
            'locale' => $this->nullableString($device['locale'] ?? null),
            'machine_info' => is_array($device['machine_info'] ?? null) ? $device['machine_info'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function activationPayload(array $context, string $deviceHash): array
    {
        return [
            'device_id_hash' => $deviceHash,
            'device_name' => $context['device_name'],
            'os_username' => $context['os_username'],
            'os_name' => $context['os_name'],
            'os_version' => $context['os_version'],
            'app_version' => $context['app_version'],
            'ip_address' => $context['ip_address'],
            'user_agent' => $context['user_agent'],
            'timezone' => $context['timezone'],
            'locale' => $context['locale'],
            'machine_info' => $context['machine_info'],
        ];
    }

    private function hashDeviceId(string $deviceId): string
    {
        $deviceId = trim($deviceId);

        return $deviceId === '' ? '' : hash('sha256', $deviceId);
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : Str::limit($value, 255, '');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function log(?License $license, ?LicenseActivation $activation, string $action, string $result, string $message, array $context, ?string $deviceHash = null): void
    {
        if (! $license) {
            return;
        }

        LicenseValidationLog::query()->create([
            'license_id' => $license->id,
            'license_activation_id' => $activation?->id,
            'action' => $action,
            'result' => $result,
            'message' => $message,
            'device_id_hash' => $deviceHash ?: $this->hashDeviceId((string) ($context['device_id'] ?? '')),
            'device_name' => $context['device_name'] ?? null,
            'os_username' => $context['os_username'] ?? null,
            'os_name' => $context['os_name'] ?? null,
            'os_version' => $context['os_version'] ?? null,
            'app_version' => $context['app_version'] ?? null,
            'ip_address' => $context['ip_address'] ?? null,
            'user_agent' => $context['user_agent'] ?? null,
            'timezone' => $context['timezone'] ?? null,
            'locale' => $context['locale'] ?? null,
            'metadata' => $context['machine_info'] ?? [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function success(License $license, LicenseActivation $activation, string $message, ?string $suspect = null): array
    {
        return [
            'ok' => true,
            'message' => $message,
            'suspect' => $suspect,
            'license' => [
                'id' => $license->id,
                'type' => $license->type,
                'status' => $license->status,
                'customer_name' => $license->customer_name,
                'company_name' => $license->company_name,
                'max_devices' => $license->max_devices,
                'expires_at' => optional($license->expires_at)->toIso8601String(),
                'is_lifetime' => $license->isLifetime(),
            ],
            'activation' => [
                'id' => $activation->id,
                'device_name' => $activation->device_name,
                'status' => $activation->status,
                'last_validated_at' => optional($activation->last_validated_at)->toIso8601String(),
                'grace_days' => self::GRACE_DAYS,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}
