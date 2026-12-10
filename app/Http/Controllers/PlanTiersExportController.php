<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportPlanTiersRequest;
use App\Models\ActivityLog;
use App\Models\ParametreSociete;
use App\Services\PlanTiersExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlanTiersExportController extends Controller
{
    public function __construct(
        private readonly PlanTiersExportService $planTiersExportService,
    ) {}

    public function clients(ExportPlanTiersRequest $request, string $format): Response
    {
        $this->ensurePermission('clients.view', 'clients.action', 'clients.create');

        return $this->export(
            $this->planTiersExportService->build('clients', $this->options($request)),
            $format,
        );
    }

    public function fournisseurs(ExportPlanTiersRequest $request, string $format): Response
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        return $this->export(
            $this->planTiersExportService->build('fournisseurs', $this->options($request)),
            $format,
        );
    }

    private function ensurePermission(string ...$permissions): void
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $allowed = collect($permissions)->contains(
            fn (string $permission): bool => $user->hasPermission($permission),
        );

        abort_unless($allowed, 403, 'Action non autorisée.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function export(array $data, string $format): Response
    {
        $this->journaliser($data, $format);

        return $format === 'csv'
            ? $this->exportCsv($data)
            : $this->exportPdf($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function exportPdf(array $data): Response
    {
        $entreprise = ParametreSociete::query()->first();

        $pdf = Pdf::loadView('pdf.plan-tiers', [
            'data' => $data,
            'entreprise' => $entreprise,
            'date_generation' => now(),
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('margin-top', '10mm');
        $pdf->setOption('margin-bottom', '10mm');
        $pdf->setOption('margin-left', '8mm');
        $pdf->setOption('margin-right', '8mm');

        $filename = 'plan_tiers_'.$data['type'].'_'.date('Y-m-d_His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function exportCsv(array $data): StreamedResponse
    {
        $filename = 'plan_tiers_'.$data['type'].'_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Type de ligne',
                'Mode',
                'Compte collectif',
                'Libellé du compte',
                'Code tiers',
                'Code secondaire',
                'Tiers',
                'NUI',
                'RCCM / SIRET',
                'Téléphone',
                'E-mail',
                'Adresse',
                'Ville',
                'Conditions de paiement',
                'Débit',
                'Crédit',
                'Solde',
                'Statut',
                'Créé le',
            ], ';', '"', '');

            if ($data['mode'] === 'auxiliaire') {
                foreach ($data['groupes'] as $groupe) {
                    foreach ($groupe['tiers'] as $tier) {
                        fputcsv($handle, $this->ligneCsv($tier, $data, 'Tiers'), ';', '"', '');
                    }

                    fputcsv($handle, $this->ligneSousTotalCsv($groupe, $data), ';', '"', '');
                }
            } else {
                foreach ($data['tiers'] as $tier) {
                    fputcsv($handle, $this->ligneCsv($tier, $data, 'Tiers'), ';', '"', '');
                }

                if ($data['ventilation']) {
                    foreach ($data['groupes'] as $groupe) {
                        fputcsv($handle, $this->ligneSousTotalCsv($groupe, $data, 'Ventilation'), ';', '"', '');
                    }
                }
            }

            if ($data['avec_soldes']) {
                fputcsv($handle, [
                    'Total général',
                    $data['mode'],
                    '',
                    '',
                    '',
                    '',
                    $data['total'].' tier(s)',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    $this->montant($data['total_debit']),
                    $this->montant($data['total_credit']),
                    $this->montant($data['total_solde']),
                    '',
                    '',
                ], ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $tier
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function ligneCsv(array $tier, array $data, string $typeLigne): array
    {
        return [
            $typeLigne,
            $data['mode'],
            $tier['compte_collectif'],
            $tier['compte_collectif_libelle'],
            $tier['code'],
            $tier['code_secondaire'],
            $tier['nom'],
            $tier['nui'],
            $tier['rcc'],
            $tier['telephone'],
            $tier['email'],
            $tier['adresse'],
            $tier['ville'],
            $tier['conditions_paiement'],
            $data['avec_soldes'] ? $this->montant($tier['debit']) : '',
            $data['avec_soldes'] ? $this->montant($tier['credit']) : '',
            $data['avec_soldes'] ? $this->montant($tier['solde']) : '',
            $tier['statut'],
            $tier['cree_le'],
        ];
    }

    /**
     * @param  array<string, mixed>  $groupe
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function ligneSousTotalCsv(array $groupe, array $data, string $typeLigne = 'Sous-total'): array
    {
        return [
            $typeLigne,
            $data['mode'],
            $groupe['compte_collectif'],
            $groupe['compte_collectif_libelle'],
            '',
            '',
            $groupe['nombre'].' tier(s)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $data['avec_soldes'] ? $this->montant($groupe['debit']) : '',
            $data['avec_soldes'] ? $this->montant($groupe['credit']) : '',
            $data['avec_soldes'] ? $this->montant($groupe['solde']) : '',
            '',
            '',
        ];
    }

    private function montant(float|int|string|null $montant): string
    {
        return number_format((float) $montant, 2, ',', '');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function journaliser(array $data, string $format): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        ActivityLog::log(
            action: 'exported',
            user: $user,
            description: 'Export '.strtoupper($format).' du '.$data['titre'],
            properties: [
                'format' => $format,
                'type' => $data['type'],
                'mode' => $data['mode'],
                'total_tiers' => $data['total'],
                'inclure_inactifs' => $data['inclure_inactifs'],
                'inclure_solde_zero' => $data['inclure_solde_zero'],
                'exported_at' => now()->toISOString(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function options(ExportPlanTiersRequest $request): array
    {
        return [
            ...$request->validated(),
            'mode' => $request->input('mode', 'auxiliaire'),
            'inclure_inactifs' => $request->boolean('inclure_inactifs'),
            'inclure_solde_zero' => $request->boolean('inclure_solde_zero', true),
            'avec_soldes' => $request->boolean('avec_soldes', true),
            'ventilation' => $request->boolean('ventilation', true),
        ];
    }
}
