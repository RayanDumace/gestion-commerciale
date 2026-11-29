<?php

namespace App\Http\Controllers;

use App\Models\Caissier;
use App\Models\User;
use App\Services\CaisseAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaisseWorkspaceController extends Controller
{
    /**
     * Fournit en un seul appel le contexte complet de l'espace caisse.
     */
    public function contexte(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $peutSuperviser = $this->peutSuperviser($user);
            $access = app(CaisseAccessService::class);

            $caisses = app(CaisseController::class)->caissesActives($request)->getData(true);
            $agences = app(CaisseController::class)->agences($request)->getData(true);
            $caissiers = app(CaisseController::class)->caissiers($request)->getData(true);

            $caissesListe = $this->liste($caisses);
            $agencesListe = $this->liste($agences);
            $caissiersListe = $this->liste($caissiers);

            $aucuneCaisseAttribuee = $access->isRestricted($user) && empty($caissesListe);

            $statutCloture = $aucuneCaisseAttribuee
                ? ['ouverte' => false, 'fermee' => false, 'cloturee' => false, 'statut' => 'indisponible']
                : app(MouvementCaisseController::class)->statutCloture($request)->getData(true);
            $statistiquesJour = $aucuneCaisseAttribuee
                ? []
                : app(MouvementCaisseController::class)->statistiquesJournee($request)->getData(true);
            $nombreEnAttente = $aucuneCaisseAttribuee
                ? 0
                : app(MouvementCaisseController::class)->compterEnAttente($request);

            $premiereAgence = $request->query('agence_id');
            if (! $premiereAgence && $user && ! $user->canViewAllAgencies() && ! $access->isRestricted($user)) {
                $premiereAgence = $user->getAgenceId();
            }
            if (! $premiereAgence && count($caissesListe) > 0) {
                $premiereAgence = $caissesListe[0]['agence_id'] ?? null;
            }

            $caisseActive = collect($caissesListe)->firstWhere('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $premiereAgence)) ?? ($caissesListe[0] ?? null);

            return response()->json([
                'agences' => array_values($agencesListe),
                'caisses' => $caissesListe,
                'caissiers' => $caissiersListe,
                'selection' => [
                    'agence_id' => $premiereAgence,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $premiereAgence),
                    'caisse_id' => $caisseActive['id'] ?? null,
                    'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisseActive['id'] ?? null),
                    'caissier_id' => $caissiersListe[0]['id'] ?? null,
                    'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissiersListe[0]['id'] ?? null),
                ],
                'cloture' => [
                    'ouverte' => (bool) ($statutCloture['ouverte'] ?? true),
                    'fermee' => (bool) ($statutCloture['fermee'] ?? false),
                    'cloturee' => (bool) ($statutCloture['cloturee'] ?? false),
                    'statut' => $statutCloture['statut'] ?? 'ouverte',
                    'date' => $statutCloture['date'] ?? null,
                    'date_iso' => $statutCloture['date_iso'] ?? null,
                    'date_formatee' => $statutCloture['date_formatee'] ?? null,
                    'ouverte_le' => $statutCloture['ouverte_le'] ?? null,
                    'fermee_le' => $statutCloture['fermee_le'] ?? null,
                    'derniere_cloture' => $statutCloture['derniere_cloture'] ?? null,
                    'detail' => $statutCloture['cloture'] ?? null,
                ],
                'stats_jour' => $statistiquesJour,
                'capacites' => [
                    'superviser' => $peutSuperviser,
                    'voir_stats_globales' => $peutSuperviser,
                    'est_caissier' => $user && $user->authenticatable_type === Caissier::class,
                ],
                'nombre_en_attente' => $nombreEnAttente,
                'aucune_caisse_attribuee' => $aucuneCaisseAttribuee,
                'message_acces' => $aucuneCaisseAttribuee ? $access->restrictionMessage() : null,
                'genere_le' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de charger le contexte de la caisse.',
            ], 500);
        }
    }

    /**
     * Normalise une réponse JSON en liste, même en cas d'erreur.
     *
     * @return array<int, mixed>
     */
    private function liste(mixed $donnees): array
    {
        return is_array($donnees) && array_is_list($donnees) ? $donnees : [];
    }

    /**
     * Indique si l'utilisateur peut superviser le module caisse.
     */
    private function peutSuperviser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->hasRole('superviseur_caissier')
            || $user->hasRole('superviseur_caisse');
    }
}
