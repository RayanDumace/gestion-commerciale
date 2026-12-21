<?php

namespace App\Http\Controllers;

use App\Services\LicenseClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Native\Desktop\Facades\Shell;

class LicenseActivationController extends Controller
{
    public function __construct(private LicenseClientService $licenseClient) {}

    public function show(): Response|RedirectResponse
    {
        $status = $this->licenseClient->status();

        if ($this->licenseClient->isDesktop()) {
            $access = $this->licenseClient->checkAccess();
            if ($access['allowed']) {
                return redirect()->route('home');
            }
            $status['access'] = $access;
        }

        return Inertia::render('LicenseActivation', [
            'status' => $status,
            'flashError' => session('license_error'),
            'flashReason' => session('license_reason'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:255'],
            'server_url' => ['nullable', 'string', 'max:500'],
            'accepted_terms' => ['accepted'],
        ], [
            'accepted_terms.accepted' => 'Veuillez accepter les conditions d’utilisation pour continuer.',
        ]);

        $result = $this->licenseClient->activate($validated['license_key'], $validated['server_url'] ?? null);

        if ($result['ok'] ?? false) {
            return redirect()->route('home')->with('success', $result['message'] ?? 'Licence activée.');
        }

        return back()
            ->withInput()
            ->with('license_error', $result['message'] ?? 'Activation impossible.');
    }

    public function revalidate(): RedirectResponse
    {
        $result = $this->licenseClient->validateRemote();

        if ($result['ok'] ?? false) {
            return redirect()->route('home')->with('success', $result['message'] ?? 'Licence validée.');
        }

        return back()->with('license_error', $result['message'] ?? 'Validation impossible.');
    }

    public function request(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'customer_whatsapp' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_city' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'server_url' => ['nullable', 'string', 'max:500'],
            'accepted_terms' => ['accepted'],
        ], [
            'accepted_terms.accepted' => 'Veuillez accepter les conditions d’utilisation pour continuer.',
        ]);

        $serverUrl = $validated['server_url'] ?? null;
        unset($validated['server_url'], $validated['accepted_terms']);

        $result = $this->licenseClient->requestLicense($validated, $serverUrl);

        if ($result['ok'] ?? false) {
            return back()->with('success', $result['message'] ?? 'Demande envoyée.');
        }

        return back()->withInput()->with('license_error', $result['message'] ?? 'Demande impossible.');
    }

    public function clear(): RedirectResponse
    {
        $this->licenseClient->clearLocalActivation();

        return back()->with('success', 'Activation locale supprimée.');
    }

    public function openTerms(Request $request): JsonResponse|RedirectResponse
    {
        $url = 'https://exceltax.org/digi-360/licence';

        if (config('nativephp-internal.running', false)) {
            Shell::openExternal($url);

            return $request->expectsJson() ? response()->json(['opened' => true]) : back();
        }

        if ($request->expectsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }
}
