<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerformancePeriodeRequest;
use App\Models\Commercial;
use App\Models\ParametreSociete;
use App\Services\PerformanceVentesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CommerciauxController extends Controller
{
    public function __construct(
        private readonly PerformanceVentesService $performances,
    ) {}

    public function index(Request $request)
    {
        $query = Commercial::query();

        if ($request->boolean('compact')) {
            $query->select([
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
            ]);
        }

        // Si le paramètre all=true est passé, retourner tous les commerciaux sans filtre d'agence
        // Utile pour les formulaires où on veut sélectionner n'importe quel commercial
        if ($request->get('all') === 'true' || $request->get('all') === true) {
            // Pas de filtre, retourner tous les commerciaux
            $commerciaux = $query->orderBy('nom')->orderBy('prenom')->get();

            return response()->json($commerciaux);
        }

        // Sinon, appliquer le filtre par agence selon le rôle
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
        ]);

        // Préparation des données avec valeurs par défaut
        $data = $request->all();

        // Valeurs par défaut pour les champs numériques
        $data['commission_base'] = $data['commission_base'] ?? 0;
        $data['commission_supplementaire'] = $data['commission_supplementaire'] ?? 0;
        $data['objectif_mensuel'] = $data['objectif_mensuel'] ?? 0;
        $data['objectif_annuel'] = $data['objectif_annuel'] ?? 0;
        $data['chiffre_affaires_actuel'] = $data['chiffre_affaires_actuel'] ?? 0;
        $data['vehicule_personnel'] = $data['vehicule_personnel'] ?? false;
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['pays'] = $data['pays'] ?? 'Cameroun';

        return Commercial::create($data);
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
        ]);

        // Préparation des données avec valeurs par défaut
        $data = $request->all();

        // Valeurs par défaut pour les champs numériques
        $data['commission_base'] = $data['commission_base'] ?? 0;
        $data['commission_supplementaire'] = $data['commission_supplementaire'] ?? 0;
        $data['objectif_mensuel'] = $data['objectif_mensuel'] ?? 0;
        $data['objectif_annuel'] = $data['objectif_annuel'] ?? 0;
        $data['chiffre_affaires_actuel'] = $data['chiffre_affaires_actuel'] ?? 0;
        $data['vehicule_personnel'] = $data['vehicule_personnel'] ?? false;
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['pays'] = $data['pays'] ?? 'Cameroun';

        $commercial->update($data);

        return $commercial;
    }

    public function destroy(Commercial $commercial)
    {
        $commercial->delete();

        return response()->json(['message' => 'Commercial supprimé avec succès.']);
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
