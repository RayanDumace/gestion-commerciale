<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerformancePeriodeRequest;
use App\Models\Commercial;
use App\Models\ParametreSociete;
use App\Models\User;
use App\Services\PerformanceVentesService;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class CommerciauxController extends Controller
{
    public function __construct(
        private readonly PerformanceVentesService $performances,
    ) {}

    public function index(Request $request)
    {
        $relations = ['user:id,name,email,authenticatable_type,authenticatable_uuid'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('commerciaux', 'agence_id') || \Illuminate\Support\Facades\Schema::hasColumn('commerciaux', 'agence_uuid')) {
            $relations[] = 'agence:id,uuid,libelle,identifiant';
        }

        $query = Commercial::query()->with($relations);

        if ($request->boolean('compact')) {
            $select = [
                'id',
                'uuid',
                'code',
                'nom',
                'prenom',
                'email',
                'telephone',
                'telephone_portable',
                'matricule',
                'statut',
                'sexe',
                'date_embauche',
                'objectif_mensuel',
                'chiffre_affaires_actuel',
                'commission_base',
                'commission_supplementaire',
            ];

            foreach (['agence_id', 'agence_uuid'] as $column) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('commerciaux', $column)) {
                    $select[] = $column;
                }
            }

            $query->select($select);
        }

        // Si le paramètre all=true est passé, retourner tous les commerciaux sans filtre d'agence
        // Utile pour les formulaires où on veut sélectionner n'importe quel commercial
        if ($request->get('all') === 'true' || $request->get('all') === true) {
            $commerciaux = $query->orderBy('nom')->orderBy('prenom')->get();

            return response()->json($commerciaux);
        }

        $commerciaux = $query->filterByAgency()
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get();

        return response()->json($commerciaux);
    }

    /**
     * Performances commerciales calculées à la volée sur les factures validées.
     */
    public function performances(PerformancePeriodeRequest $request): JsonResponse
    {
        return response()->json(
            $this->performances->performances('commercial', $request->validated()),
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'nullable|unique:commerciaux,code|string|max:20',
            'nom' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'telephone' => 'nullable|string|max:20',
            'telephone_portable' => 'nullable|string|max:20',
            'matricule' => 'nullable|string|max:50',
            'date_embauche' => 'nullable|date',
            'statut' => 'nullable|in:actif,inactif,en_conge,licencie',
            'poste' => 'nullable|string|max:100',
            'departement' => 'nullable|string|max:100',
            'superviseur' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:500',
            'ville' => 'nullable|string|max:100',
            'pays' => 'nullable|string|max:100',
            'zone_geographique' => 'nullable|string|max:100',
            'agence_id' => 'nullable',
            'agence_uuid' => 'nullable|string',
            'commission_base' => 'nullable|numeric|min:0|max:100',
            'commission_supplementaire' => 'nullable|numeric|min:0|max:100',
            'objectif_mensuel' => 'nullable|numeric|min:0',
            'objectif_annuel' => 'nullable|numeric|min:0',
            'chiffre_affaires_actuel' => 'nullable|numeric|min:0',
            'banque' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:50',
            'code_banque' => 'nullable|string|max:20',
            'numero_cni' => 'nullable|string|max:50',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:100',
            'sexe' => 'nullable|in:M,F',
            'notes' => 'nullable|string|max:1000',
            'competences' => 'nullable|string|max:500',
            'langues_parlees' => 'nullable|string|max:200',
            'vehicule_personnel' => 'nullable|boolean',
            'permis_conduire' => 'nullable|string|max:20',
            'contact_urgence_nom' => 'nullable|string|max:255',
            'contact_urgence_telephone' => 'nullable|string|max:20',
            'contact_urgence_relation' => 'nullable|string|max:100',
            'mot_de_passe' => 'nullable|string|min:6',
        ]);

        $data = $this->donneesCommercial($request);
        $commercial = Commercial::create($data);

        $this->synchroniserMotDePasse($commercial, $request->input('mot_de_passe'));

        return $commercial->load(['agence:id,uuid,libelle,identifiant', 'user:id,name,email,authenticatable_type,authenticatable_uuid']);
    }

    public function update(Request $request, Commercial $commercial)
    {
        $request->validate([
            'code' => 'nullable|unique:commerciaux,code,'.$commercial->id.'|string|max:20',
            'nom' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'telephone' => 'nullable|string|max:20',
            'telephone_portable' => 'nullable|string|max:20',
            'matricule' => 'nullable|string|max:50',
            'date_embauche' => 'nullable|date',
            'statut' => 'nullable|in:actif,inactif,en_conge,licencie',
            'poste' => 'nullable|string|max:100',
            'departement' => 'nullable|string|max:100',
            'superviseur' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:500',
            'ville' => 'nullable|string|max:100',
            'pays' => 'nullable|string|max:100',
            'zone_geographique' => 'nullable|string|max:100',
            'agence_id' => 'nullable',
            'agence_uuid' => 'nullable|string',
            'commission_base' => 'nullable|numeric|min:0|max:100',
            'commission_supplementaire' => 'nullable|numeric|min:0|max:100',
            'objectif_mensuel' => 'nullable|numeric|min:0',
            'objectif_annuel' => 'nullable|numeric|min:0',
            'chiffre_affaires_actuel' => 'nullable|numeric|min:0',
            'banque' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:50',
            'code_banque' => 'nullable|string|max:20',
            'numero_cni' => 'nullable|string|max:50',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:100',
            'sexe' => 'nullable|in:M,F',
            'notes' => 'nullable|string|max:1000',
            'competences' => 'nullable|string|max:500',
            'langues_parlees' => 'nullable|string|max:200',
            'vehicule_personnel' => 'nullable|boolean',
            'permis_conduire' => 'nullable|string|max:20',
            'contact_urgence_nom' => 'nullable|string|max:255',
            'contact_urgence_telephone' => 'nullable|string|max:20',
            'contact_urgence_relation' => 'nullable|string|max:100',
            'mot_de_passe' => 'nullable|string|min:6',
        ]);

        $commercial->update($this->donneesCommercial($request));

        $this->synchroniserMotDePasse($commercial, $request->input('mot_de_passe'));

        return $commercial->load(['agence:id,uuid,libelle,identifiant', 'user:id,name,email,authenticatable_type,authenticatable_uuid']);
    }

    public function destroy(Commercial $commercial)
    {
        $commercial->delete();

        return response()->json(['message' => 'Commercial supprimé avec succès.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesCommercial(Request $request): array
    {
        $data = $request->except(['mot_de_passe', 'mot_de_passe_confirmation']);

        $data['commission_base'] = $data['commission_base'] ?? 0;
        $data['commission_supplementaire'] = $data['commission_supplementaire'] ?? 0;
        $data['objectif_mensuel'] = $data['objectif_mensuel'] ?? 0;
        $data['objectif_annuel'] = $data['objectif_annuel'] ?? 0;
        $data['chiffre_affaires_actuel'] = $data['chiffre_affaires_actuel'] ?? 0;
        $data['vehicule_personnel'] = $request->boolean('vehicule_personnel');
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['pays'] = $data['pays'] ?? 'Cameroun';

        $hasAgenceId = \Illuminate\Support\Facades\Schema::hasColumn('commerciaux', 'agence_id');
        $hasAgenceUuid = \Illuminate\Support\Facades\Schema::hasColumn('commerciaux', 'agence_uuid');
        $agence = $request->input('agence_id');

        if (is_string($agence) && UuidForeignKeyResolver::isUuid($agence)) {
            if ($hasAgenceUuid) {
                $data['agence_uuid'] = $agence;
            }
            if ($hasAgenceId) {
                $data['agence_id'] = UuidForeignKeyResolver::idForUuid('agences', $agence);
            }
        } elseif (filled($agence)) {
            if ($hasAgenceId) {
                $data['agence_id'] = $agence;
            }
            if ($hasAgenceUuid) {
                $data['agence_uuid'] = UuidForeignKeyResolver::uuidForId('agences', $agence);
            }
        } elseif ($request->filled('agence_uuid')) {
            if ($hasAgenceUuid) {
                $data['agence_uuid'] = $request->input('agence_uuid');
            }
            if ($hasAgenceId) {
                $data['agence_id'] = UuidForeignKeyResolver::idForUuid('agences', $request->input('agence_uuid'));
            }
        } else {
            if ($hasAgenceId) {
                $data['agence_id'] = null;
            }
            if ($hasAgenceUuid) {
                $data['agence_uuid'] = null;
            }
        }

        if (! $hasAgenceId) {
            unset($data['agence_id']);
        }
        if (! $hasAgenceUuid) {
            unset($data['agence_uuid']);
        }

        return $data;
    }

    private function synchroniserMotDePasse(Commercial $commercial, ?string $motDePasse): void
    {
        if (! filled($motDePasse)) {
            return;
        }

        $user = $commercial->user;

        if (! $user) {
            $email = $commercial->email;
            if (! $email) {
                return;
            }

            $user = User::query()->where('email', $email)->first();
            if (! $user) {
                $user = User::create(array_merge([
                    'name' => $commercial->nom_complet,
                    'email' => $email,
                    'password' => Hash::make($motDePasse),
                ], User::authenticatableAttributes(Commercial::class, $commercial->id)));

                return;
            }

            $user->fill(User::authenticatableAttributes(Commercial::class, $commercial->id));
        }

        $user->name = $commercial->nom_complet;
        $user->email = $commercial->email ?: $user->email;
        $user->password = Hash::make($motDePasse);
        $user->save();
    }

    public function export($format)
    {
        $commerciaux = Commercial::all();

        switch ($format) {
            case 'pdf':
                return $this->exportPDF($commerciaux);
            case 'csv':
                return $this->exportCSV($commerciaux);
            case 'txt':
                return $this->exportTXT($commerciaux);
            default:
                return response()->json(['error' => 'Format non supporté'], 400);
        }
    }

    /**
     * Exporter en PDF
     */
    private function exportPDF($commerciaux)
    {
        // Récupérer les informations de l'entreprise
        $entreprise = ParametreSociete::first();

        $html = view('exports.commerciaux-pdf', compact('commerciaux', 'entreprise'))->render();

        $pdf = Pdf::loadHTML($html);

        return $pdf->download('commerciaux_'.date('Y-m-d').'.pdf');
    }

    /**
     * Exporter en CSV
     */
    private function exportCSV($commerciaux)
    {
        $filename = 'commerciaux_'.date('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($commerciaux) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Code',
                'Nom',
                'Prénom',
                'Email',
                'Téléphone',
                'Statut',
                'Poste',
                'Département',
                'Zone',
                'CA Actuel',
                'Objectif Mensuel',
                'Commission Base',
                'Commission Supplémentaire',
                'Réalisation (%)',
            ]);

            // Données
            foreach ($commerciaux as $commercial) {
                fputcsv($file, [
                    $commercial->code,
                    $commercial->nom,
                    $commercial->prenom,
                    $commercial->email,
                    $commercial->telephone,
                    $commercial->statut_label,
                    $commercial->poste,
                    $commercial->departement,
                    $commercial->zone_geographique,
                    $commercial->chiffre_affaires_actuel,
                    $commercial->objectif_mensuel,
                    $commercial->commission_base,
                    $commercial->commission_supplementaire,
                    $commercial->realisation_mensuelle,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Exporter en TXT
     */
    private function exportTXT($commerciaux)
    {
        $content = 'LISTE DES COMMERCIAUX - '.date('d/m/Y H:i')."\n";
        $content .= str_repeat('=', 80)."\n\n";

        foreach ($commerciaux as $index => $commercial) {
            $content .= ($index + 1).". {$commercial->nom_complet}\n";
            $content .= "   Code: {$commercial->code}\n";
            $content .= "   Email: {$commercial->email}\n";
            $content .= "   Téléphone: {$commercial->telephone}\n";
            $content .= "   Statut: {$commercial->statut_label}\n";
            $content .= "   Poste: {$commercial->poste}\n";
            $content .= "   Zone: {$commercial->zone_geographique}\n";
            $content .= '   CA Actuel: '.number_format($commercial->chiffre_affaires_actuel, 0, ',', ' ')." FCFA\n";
            $content .= '   Objectif: '.number_format($commercial->objectif_mensuel, 0, ',', ' ')." FCFA\n";
            $content .= "   Réalisation: {$commercial->realisation_mensuelle}%\n";
            $content .= '   Commission: '.($commercial->commission_base + $commercial->commission_supplementaire)."%\n";
            $content .= "\n";
        }

        $filename = 'commerciaux_'.date('Y-m-d').'.txt';

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * Obtenir le rapport de performance détaillé d'un commercial
     */
    public function rapportPerformance(Commercial $commercial, Request $request): JsonResponse
    {
        $rapport = $this->performances->rapport('commercial', $commercial->id, $request->all());

        return response()->json($rapport);
    }

    /**
     * Calculer et mettre à jour les commissions d'un commercial
     */
    public function calculerCommissions(Commercial $commercial, Request $request): JsonResponse
    {
        $rapport = $this->performances->rapport('commercial', $commercial->id, $request->all());

        return response()->json([
            'commercial' => $commercial->nom_complet,
            'periode' => $rapport['periode'],
            'ventes' => [
                'nombre' => $rapport['statistiques']['total_ventes'],
                'total_ca' => $rapport['statistiques']['total_ca'],
            ],
            'commissions' => [
                'base' => $rapport['commissions']['base'],
                'supplementaire' => $rapport['commissions']['supplementaire'],
                'totale' => $rapport['commissions']['totale'],
            ],
            'taux' => [
                'base' => $rapport['commissions']['taux_base'],
                'supplementaire' => $rapport['commissions']['taux_supplementaire'],
            ],
            'statistiques' => $rapport['statistiques'],
            'factures' => $rapport['factures'],
        ]);
    }

    /**
     * Mettre à jour les objectifs d'un commercial
     */
    public function mettreAJourObjectifs(Request $request, Commercial $commercial)
    {
        $request->validate([
            'objectif_mensuel' => 'nullable|numeric|min:0',
            'objectif_annuel' => 'nullable|numeric|min:0',
            'commission_base' => 'nullable|numeric|min:0|max:100',
            'commission_supplementaire' => 'nullable|numeric|min:0|max:100',
        ]);

        $commercial->update($request->only([
            'objectif_mensuel',
            'objectif_annuel',
            'commission_base',
            'commission_supplementaire',
        ]));

        return response()->json([
            'message' => 'Objectifs mis à jour avec succès',
            'commercial' => $commercial,
        ]);
    }

    /**
     * Obtenir le classement des commerciaux par performance
     */
    public function classementPerformance(Request $request)
    {
        $periode = $request->get('periode', 'mois');
        $limite = $request->get('limite', 10);

        $query = Commercial::actifs();

        switch ($periode) {
            case 'mois':
                $query->orderBy('chiffre_affaires_actuel', 'desc');
                break;
        }

        $classement = $query->limit($limite)
            ->get()
            ->map(function ($commercial, $index) {
                return [
                    'rang' => $index + 1,
                    'commercial' => $commercial->nom_complet,
                    'ca_actuel' => $commercial->chiffre_affaires_actuel,
                    'objectif' => $commercial->objectif_mensuel,
                    'realisation' => round($commercial->realisation_mensuelle, 1),
                    'commission_totale' => $commercial->commission_totale,
                ];
            });

        return response()->json($classement);
    }

    /**
     * Rechercher des commerciaux avec filtres avancés
     */
    public function rechercher(Request $request)
    {
        $query = Commercial::query();

        // Filtres
        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('zone_geographique')) {
            $query->where('zone_geographique', $request->zone_geographique);
        }

        if ($request->has('departement')) {
            $query->where('departement', $request->departement);
        }

        if ($request->has('vehicule_personnel')) {
            $query->where('vehicule_personnel', $request->vehicule_personnel);
        }

        if ($request->has('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%")
                    ->orWhere('matricule', 'like', "%{$recherche}%");
            });
        }

        // Tri
        $tri = $request->get('tri', 'nom');
        $ordre = $request->get('ordre', 'asc');
        $query->orderBy($tri, $ordre);

        $commerciaux = $query->paginate($request->get('par_page', 15));

        return response()->json($commerciaux);
    }

    /**
     * Activer/Désactiver un commercial
     */
    public function toggleStatut(Commercial $commercial)
    {
        $nouveauStatut = $commercial->statut === 'actif' ? 'inactif' : 'actif';
        $commercial->update(['statut' => $nouveauStatut]);

        return response()->json([
            'message' => 'Statut du commercial mis à jour',
            'nouveau_statut' => $nouveauStatut,
            'commercial' => $commercial,
        ]);
    }

    /**
     * Obtenir l'historique des ventes d'un commercial
     */
    public function historiqueVentes(Commercial $commercial, Request $request): JsonResponse
    {
        [$dateDebut, $dateFin] = $this->performances->resoudreDates(
            $request->get('date_debut', now()->subMonths(3)),
            $request->get('date_fin', now()),
        );

        $ventes = $this->performances->collecterVentes($dateDebut, $dateFin, 'commercial', $commercial->id);
        $parPage = max(1, min(200, (int) $request->get('par_page', 15)));
        $page = max(1, (int) $request->get('page', 1));

        $paginateur = new LengthAwarePaginator(
            $ventes->forPage($page, $parPage)->values()->all(),
            $ventes->count(),
            $parPage,
            $page,
            ['path' => $request->url()],
        );

        return response()->json($paginateur);
    }

    /**
     * Obtenir les statistiques des commerciaux
     */
    public function statistiques()
    {
        $total = Commercial::count();
        $actifs = Commercial::actifs()->count();
        $inactifs = Commercial::where('statut', 'inactif')->count();
        $enConge = Commercial::where('statut', 'en_conge')->count();
        $licencies = Commercial::where('statut', 'licencie')->count();

        $totalCA = Commercial::sum('chiffre_affaires_actuel');
        $totalObjectif = Commercial::sum('objectif_mensuel');
        $realisationGlobale = $totalObjectif > 0 ? ($totalCA / $totalObjectif) * 100 : 0;

        return response()->json([
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'en_conge' => $enConge,
            'licencies' => $licencies,
            'total_ca' => $totalCA,
            'total_objectif' => $totalObjectif,
            'realisation_globale' => round($realisationGlobale, 1),
        ]);
    }

    /**
     * Obtenir les statistiques par agence
     */
    public function statistiquesAgence()
    {
        $stats = Commercial::selectRaw('
                zone_geographique,
                COUNT(*) as nombre_commerciaux,
                SUM(chiffre_affaires_actuel) as total_ca,
                AVG(commission_base) as commission_moyenne_base,
                AVG(commission_supplementaire) as commission_moyenne_supplementaire,
                SUM(objectif_mensuel) as total_objectif
            ')
            ->whereNotNull('zone_geographique')
            ->groupBy('zone_geographique')
            ->get()
            ->map(function ($stat) {
                $realisation = $stat->total_objectif > 0 ?
                    ($stat->total_ca / $stat->total_objectif) * 100 : 0;

                return [
                    'zone' => $stat->zone_geographique,
                    'nombre_commerciaux' => $stat->nombre_commerciaux,
                    'total_ca' => $stat->total_ca,
                    'total_objectif' => $stat->total_objectif,
                    'realisation' => round($realisation, 1),
                    'commission_moyenne_base' => round($stat->commission_moyenne_base, 2),
                    'commission_moyenne_supplementaire' => round($stat->commission_moyenne_supplementaire, 2),
                ];
            });

        return response()->json($stats);
    }
}
