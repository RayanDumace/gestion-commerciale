<?php

namespace App\Http\Controllers;

use App\Models\Caisse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CaisseClotureController extends Controller
{
    private const PAR_PAGE = 10;

    /**
     * Toutes les vues historiques sont conservées, regroupées sans perte.
     *
     * @var array<int, array<string, string>>
     */
    private const SECTIONS = [
        ['cle' => 'synthese', 'titre' => 'Synthèse', 'groupe' => 'Bilan', 'description' => 'Chiffres clés et état global de la journée'],
        ['cle' => 'factures', 'titre' => 'Factures', 'groupe' => 'Bilan', 'description' => 'Ventes directes et factures à terme'],
        ['cle' => 'encaissements', 'titre' => 'Encaissements', 'groupe' => 'Bilan', 'description' => 'Encaissements par mode de paiement'],
        ['cle' => 'decaissements', 'titre' => 'Décaissements', 'groupe' => 'Bilan', 'description' => 'Décaissements par nature'],
        ['cle' => 'mouvements', 'titre' => 'Mouvements', 'groupe' => 'Détails', 'description' => 'Journal complet des mouvements du jour'],
        ['cle' => 'arrete', 'titre' => 'Arrêté caisses', 'groupe' => 'Détails', 'description' => 'Soldes initial et final par caisse'],
        ['cle' => 'rapprochements', 'titre' => 'Rapprochement', 'groupe' => 'Détails', 'description' => 'Rapprochements bancaires et caissiers'],
        ['cle' => 'validation', 'titre' => 'Validation', 'groupe' => 'Contrôle', 'description' => 'Mouvements en attente de décision'],
        ['cle' => 'ecarts', 'titre' => 'Écarts', 'groupe' => 'Contrôle', 'description' => 'Comptage physique et justifications'],
        ['cle' => 'historique', 'titre' => 'Historique', 'groupe' => 'Historique', 'description' => 'Clôtures déjà validées'],
    ];

    /**
     * Résumé léger : une seule requête de contexte, aucune donnée détaillée.
     */
    public function resume(Request $request): JsonResponse
    {
        $date = $this->dateIso($request);
        $parametres = $this->parametresCloture($request);
        $controleur = app(MouvementCaisseController::class);

        $fenetre = $controleur->statutCloture(new Request($parametres))->getData(true);
        $statistiques = $controleur->statistiquesJournee(new Request($parametres))->getData(true);
        $caisseId = $parametres['caisse_id'] ?? null;
        $caisse = $caisseId ? Caisse::find($caisseId) : null;

        return response()->json([
            'date' => $date,
            'date_formatee' => Carbon::parse($date)->format('d/m/Y'),
            'date_serveur' => now()->toDateString(),
            'date_automatique' => true,
            'caisse_id' => $parametres['caisse_id'] ?? null,
            'caisse_uuid' => $parametres['caisse_uuid'] ?? null,
            'caisse_nom' => $caisse?->nom_caisse ?? $caisse?->nom ?? 'Toutes les caisses de l’agence',
            'fenetre' => $fenetre,
            'indicateurs' => [
                'solde_initial' => (float) ($statistiques['solde_initial_journee_brut'] ?? 0),
                'encaissements' => (float) ($statistiques['encaissements_brut'] ?? 0),
                'decaissements' => (float) ($statistiques['decaissements_brut'] ?? 0),
                'solde_final' => (float) ($statistiques['solde_fin_journee_brut'] ?? 0),
                'nombre_mouvements' => (int) ($statistiques['nombre_mouvements'] ?? 0),
            ],
            'sections' => self::SECTIONS,
            'actions' => [
                'ouvrir' => '/cloture-journaliere/ouvrir',
                'fermer' => '/cloture-journaliere/fermer',
                'valider' => '/cloture-journaliere/valider',
                'rapport' => '/cloture-journee/rapport-pdf',
            ],
        ]);
    }

    /**
     * Charge une seule section à la demande, avec pagination serveur à 10.
     */
    public function section(Request $request, string $section): JsonResponse
    {
        $definition = collect(self::SECTIONS)->firstWhere('cle', $section);

        if (! $definition) {
            return response()->json([
                'error' => 'Section de clôture inconnue',
                'sections_disponibles' => array_column(self::SECTIONS, 'cle'),
            ], 404);
        }

        $donnees = match ($section) {
            'synthese' => $this->sectionSynthese($request),
            'factures' => $this->sectionFactures($request),
            'encaissements' => $this->sectionEncaissements($request),
            'decaissements' => $this->sectionDecaissements($request),
            'mouvements' => $this->sectionMouvements($request, false),
            'arrete' => $this->sectionArrete($request),
            'rapprochements' => $this->sectionRapprochements($request),
            'validation' => $this->sectionMouvements($request, true),
            'ecarts' => $this->sectionEcarts($request),
            'historique' => $this->sectionHistorique($request),
        };

        return response()->json(array_merge([
            'section' => $section,
            'titre' => $definition['titre'],
            'groupe' => $definition['groupe'],
            'description' => $definition['description'],
            'genere_le' => now()->toIso8601String(),
        ], $donnees));
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionSynthese(Request $request): array
    {
        $synthese = $this->appeler('etatSynthese', $this->parametresCloture($request));

        return [
            'data' => $synthese,
            'pagination' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionFactures(Request $request): array
    {
        $donnees = $this->appeler('facturesJournee', $this->parametresCloture($request));
        $factures = collect($donnees['vente_direct'] ?? [])
            ->concat($donnees['terme'] ?? [])
            ->values();

        return $this->paginer($factures, $request);
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionEncaissements(Request $request): array
    {
        $modes = $this->appeler('encaissementsParMode', $this->parametresCloture($request));
        $totaux = collect($modes)->map(fn (array $mode): array => [
            'mode_paiement' => $mode['mode_paiement'] ?? 'Non spécifié',
            'montant_total' => (float) ($mode['montant_total'] ?? 0),
            'nombre' => (int) ($mode['nombre'] ?? 0),
        ])->values()->all();

        $lignes = collect($modes)->flatMap(function (array $mode): array {
            return collect($mode['mouvements'] ?? [])
                ->map(fn (array $mouvement): array => array_merge($mouvement, [
                    'mode_paiement' => $mode['mode_paiement'] ?? 'Non spécifié',
                ]))
                ->all();
        })->values();

        return array_merge($this->paginer($lignes, $request), ['totaux' => $totaux]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionDecaissements(Request $request): array
    {
        $natures = $this->appeler('decaissementsParNature', $this->parametresCloture($request));
        $totaux = collect($natures)->map(fn (array $nature): array => [
            'nature' => $nature['nature'] ?? 'Non spécifié',
            'montant_total' => (float) ($nature['montant_total'] ?? 0),
            'nombre' => (int) ($nature['nombre'] ?? 0),
        ])->values()->all();

        $lignes = collect($natures)->flatMap(function (array $nature): array {
            return collect($nature['mouvements'] ?? [])
                ->map(fn (array $mouvement): array => array_merge($mouvement, [
                    'nature' => $nature['nature'] ?? 'Non spécifié',
                ]))
                ->all();
        })->values();

        return array_merge($this->paginer($lignes, $request), ['totaux' => $totaux]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionMouvements(Request $request, bool $enAttente): array
    {
        $date = $this->dateIso($request);
        $parametres = array_merge($this->parametresCloture($request), [
            'date_debut' => $date,
            'date_fin' => $date,
            'per_page' => self::PAR_PAGE,
            'page' => max(1, $request->integer('page', 1)),
        ]);

        if ($enAttente) {
            $parametres['statut'] = 'en_attente';
        }

        $donnees = $this->appeler('listeCaisse', $parametres);

        return [
            'data' => $donnees['data'] ?? [],
            'current_page' => (int) ($donnees['current_page'] ?? 1),
            'last_page' => (int) ($donnees['last_page'] ?? 1),
            'per_page' => (int) ($donnees['per_page'] ?? self::PAR_PAGE),
            'total' => (int) ($donnees['total'] ?? 0),
            'from' => $donnees['from'] ?? null,
            'to' => $donnees['to'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionArrete(Request $request): array
    {
        $arrete = $this->appeler('arreteCaisses', $this->parametresCloture($request));

        return $this->paginer(collect($arrete), $request);
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionRapprochements(Request $request): array
    {
        $rapprochements = $this->appeler('rapprochementsJournee', $this->parametresCloture($request));

        return $this->paginer(collect($rapprochements), $request);
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionEcarts(Request $request): array
    {
        $donnees = $this->appeler('detecterEcarts', $this->parametresCloture($request));

        return [
            'data' => $donnees['ecarts'] ?? [],
            'pagination' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionHistorique(Request $request): array
    {
        $parametres = array_merge($this->parametresCloture($request), [
            'limit' => 100,
        ]);
        $donnees = $this->appeler('historiqueClotures', $parametres);

        return $this->paginer(collect($donnees['historique'] ?? []), $request);
    }

    /**
     * Appelle un endpoint métier existant sans dupliquer sa logique.
     *
     * @param  array<string, mixed>  $parametres
     * @return array<string, mixed>|array<int, mixed>
     */
    private function appeler(string $methode, array $parametres): array
    {
        $reponse = app(MouvementCaisseController::class)->{$methode}(new Request($parametres));
        $donnees = json_decode($reponse->getContent() ?: '[]', true);

        return is_array($donnees) ? $donnees : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function paginer(Collection $elements, Request $request): array
    {
        $page = max(1, $request->integer('page', 1));
        $total = $elements->count();
        $dernierePage = max(1, (int) ceil($total / self::PAR_PAGE));

        if ($page > $dernierePage) {
            $page = $dernierePage;
        }

        return [
            'data' => $elements->forPage($page, self::PAR_PAGE)->values()->all(),
            'current_page' => $page,
            'last_page' => $dernierePage,
            'per_page' => self::PAR_PAGE,
            'total' => $total,
            'from' => $total ? (($page - 1) * self::PAR_PAGE) + 1 : null,
            'to' => $total ? min($page * self::PAR_PAGE, $total) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function parametresCloture(Request $request): array
    {
        $parametres = [
            'date' => $this->dateIso($request),
        ];

        if ($request->input('caisse_id')) {
            $parametres['caisse_id'] = $request->input('caisse_id');
        }

        return $parametres;
    }

    private function dateIso(Request $request): string
    {
        $date = $request->input('date');

        return $date ? Carbon::parse($date)->toDateString() : now()->toDateString();
    }
}
