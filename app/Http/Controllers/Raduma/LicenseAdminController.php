<?php

namespace App\Http\Controllers\Raduma;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Services\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LicenseAdminController extends Controller
{
    public function __construct(private LicenseService $licenseService) {}

    public function index(Request $request): Response
    {
        $licenses = License::query()
            ->withCount([
                'activations as active_activations_count' => fn ($q) => $q->where('status', 'active'),
                'activations as suspect_activations_count' => fn ($q) => $q->where('is_suspect', true),
            ])
            ->latest()
            ->get()
            ->map(fn (License $license) => $this->serializeLicense($license));

        return Inertia::render('raduma/Licenses', [
            'licenses' => $licenses,
            'graceDays' => LicenseService::GRACE_DAYS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_whatsapp' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:255'],
            'customer_city' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:lifetime,annual'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'required_if:type,annual'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['nullable', 'in:active,revoked,suspended,pending'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = $this->licenseService->createLicense($validated);

        return redirect()->route('raduma.licenses.show', $result['license']->id)
            ->with('success', 'Licence créée.')
            ->with('generated_license_key', $result['plain_key']);
    }

    public function show(License $license): Response
    {
        $license->load(['activations' => fn ($q) => $q->latest('last_seen_at')]);
        $logs = $license->validationLogs()->with('activation')->latest()->limit(100)->get()->map(fn ($log) => [
            'id' => $log->id,
            'action' => $log->action,
            'result' => $log->result,
            'message' => $log->message,
            'device_id_hash' => $log->device_id_hash,
            'device_name' => $log->device_name,
            'os_username' => $log->os_username,
            'os_name' => $log->os_name,
            'os_version' => $log->os_version,
            'app_version' => $log->app_version,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'timezone' => $log->timezone,
            'locale' => $log->locale,
            'metadata' => $log->metadata,
            'created_at' => optional($log->created_at)->toIso8601String(),
        ]);

        return Inertia::render('raduma/LicenseShow', [
            'license' => $this->serializeLicense($license, true),
            'logs' => $logs,
            'graceDays' => LicenseService::GRACE_DAYS,
            'generatedKey' => session('generated_license_key'),
        ]);
    }

    public function update(Request $request, License $license): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_whatsapp' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:255'],
            'customer_city' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:lifetime,annual'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', 'in:active,revoked,suspended,pending'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validated['type'] === 'lifetime') {
            $validated['expires_at'] = null;
        }

        $license->update($validated);

        return back()->with('success', 'Licence mise à jour.');
    }

    public function revoke(License $license): RedirectResponse
    {
        $license->update(['status' => 'revoked']);

        return back()->with('success', 'Licence révoquée.');
    }

    public function restore(License $license): RedirectResponse
    {
        $license->update(['status' => 'active']);

        return back()->with('success', 'Licence réactivée.');
    }

    public function revokeActivation(License $license, LicenseActivation $activation): RedirectResponse
    {
        abort_unless($activation->license_id === $license->id, 404);

        $this->licenseService->revokeActivation($activation, 'Révoquée par administrateur.');

        return back()->with('success', 'Appareil révoqué.');
    }

    public function reactivateActivation(License $license, LicenseActivation $activation): RedirectResponse
    {
        abort_unless($activation->license_id === $license->id, 404);

        $activation->update([
            'status' => 'active',
            'revoked_at' => null,
            'is_suspect' => false,
            'suspect_reason' => null,
        ]);

        return back()->with('success', 'Appareil réautorisé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLicense(License $license, bool $withRelations = false): array
    {
        $data = [
            'id' => $license->id,
            'key' => $this->licenseService->revealKey($license),
            'customer_name' => $license->customer_name,
            'customer_phone' => $license->customer_phone,
            'customer_whatsapp' => $license->customer_whatsapp,
            'customer_email' => $license->customer_email,
            'company_name' => $license->company_name,
            'customer_address' => $license->customer_address,
            'customer_city' => $license->customer_city,
            'type' => $license->type,
            'starts_at' => optional($license->starts_at)->toDateTimeString(),
            'expires_at' => optional($license->expires_at)->toDateTimeString(),
            'max_devices' => $license->max_devices,
            'status' => $license->status,
            'notes' => $license->notes,
            'last_validated_at' => optional($license->last_validated_at)->toDateTimeString(),
            'created_at' => optional($license->created_at)->toDateTimeString(),
            'active_activations_count' => $license->active_activations_count ?? $license->activations()->where('status', 'active')->count(),
            'suspect_activations_count' => $license->suspect_activations_count ?? $license->activations()->where('is_suspect', true)->count(),
            'is_expired' => $license->isExpired(),
        ];

        if ($withRelations) {
            $data['activations'] = $license->activations->map(fn (LicenseActivation $a) => [
                'id' => $a->id,
                'device_id_hash' => $a->device_id_hash,
                'device_name' => $a->device_name,
                'os_username' => $a->os_username,
                'os_name' => $a->os_name,
                'os_version' => $a->os_version,
                'app_version' => $a->app_version,
                'ip_address' => $a->ip_address,
                'user_agent' => $a->user_agent,
                'timezone' => $a->timezone,
                'locale' => $a->locale,
                'machine_info' => $a->machine_info,
                'status' => $a->status,
                'is_suspect' => $a->is_suspect,
                'suspect_reason' => $a->suspect_reason,
                'activated_at' => optional($a->activated_at)->toDateTimeString(),
                'last_seen_at' => optional($a->last_seen_at)->toDateTimeString(),
                'last_validated_at' => optional($a->last_validated_at)->toDateTimeString(),
                'revoked_at' => optional($a->revoked_at)->toDateTimeString(),
            ])->values();
        }

        return $data;
    }
}
