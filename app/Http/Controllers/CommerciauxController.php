<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Models\Commercial;
use App\Models\ParametreSociete;
use Barryvdh\DomPDF\Facade\Pdf;

class CommerciauxController extends Controller
{
    public function index(Request $request)
    {
        $query = Commercial::query();
        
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
            'code' => 'nullable|unique:commerciaux,code,' . $commercial->id . '|string|max:20',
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

        return $pdf->download('commerciaux_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Exporter en CSV
     */
    private function exportCSV($commerciaux)
    {
        $filename = 'commerciaux_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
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
                'Réalisation (%)'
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
                    $commercial->realisation_mensuelle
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
        $content = "LISTE DES COMMERCIAUX - " . date('d/m/Y H:i') . "\n";
        $content .= str_repeat("=", 80) . "\n\n";

        foreach ($commerciaux as $index => $commercial) {
            $content .= ($index + 1) . ". {$commercial->nom_complet}\n";
            $content .= "   Code: {$commercial->code}\n";
            $content .= "   Email: {$commercial->email}\n";
            $content .= "   Téléphone: {$commercial->telephone}\n";
            $content .= "   Statut: {$commercial->statut_label}\n";
            $content .= "   Poste: {$commercial->poste}\n";
            $content .= "   Zone: {$commercial->zone_geographique}\n";
            $content .= "   CA Actuel: " . number_format($commercial->chiffre_affaires_actuel, 0, ',', ' ') . " FCFA\n";
            $content .= "   Objectif: " . number_format($commercial->objectif_mensuel, 0, ',', ' ') . " FCFA\n";
            $content .= "   Réalisation: {$commercial->realisation_mensuelle}%\n";
            $content .= "   Commission: " . ($commercial->commission_base + $commercial->commission_supplementaire) . "%\n";
            $content .= "\n";
        }

        $filename = 'commerciaux_' . date('Y-m-d') . '.txt';

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Obtenir le rapport de performance détaillé d'un commercial
     */
    public function rapportPerformance(Commercial $commercial, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        // Statistiques des ventes
        $ventes = $commercial->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalVentes = $ventes->count();
        $totalCA = $ventes->sum('total_ttc');
        $moyenneVente = $totalVentes > 0 ? $totalCA / $totalVentes : 0;

        // Performance par jour
        $performanceQuotidienne = $ventes->groupBy(function ($vente) {
            return $vente->date_facture->format('Y-m-d');
        })->map(function ($ventesJour) {
            return [
                'nombre_ventes' => $ventesJour->count(),
                'ca_jour' => $ventesJour->sum('total_ttc')
            ];
        });

        // Top clients
        $topClients = $ventes->groupBy('client_id')
            ->map(function ($ventesClient) {
                return [
                    'client_id' => $ventesClient->first()->client_id,
                    'client_nom' => $ventesClient->first()->acheteur,
                    'nombre_ventes' => $ventesClient->count(),
                    'ca_total' => $ventesClient->sum('total_ttc')
                ];
            })
            ->sortByDesc('ca_total')
            ->take(10);

        // Calcul des commissions
        $commissionBase = ($totalCA * $commercial->commission_base) / 100;
        $commissionSupplementaire = ($totalCA * $commercial->commission_supplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        // Réalisation des objectifs
        $realisationMensuelle = $commercial->objectif_mensuel > 0 ?
            ($totalCA / $commercial->objectif_mensuel) * 100 : 0;

        return response()->json([
            'commercial' => $commercial,
            'periode' => [
                'debut' => $dateDebut,
                'fin' => $dateFin
            ],
            'statistiques' => [
                'total_ventes' => $totalVentes,
                'total_ca' => $totalCA,
                'moyenne_vente' => $moyenneVente,
                'realisation_objectif' => round($realisationMensuelle, 1)
            ],
            'commissions' => [
                'base' => $commissionBase,
                'supplementaire' => $commissionSupplementaire,
                'totale' => $commissionTotale
            ],
            'performance_quotidienne' => $performanceQuotidienne,
            'top_clients' => $topClients->values()
        ]);
    }

    /**
     * Calculer et mettre à jour les commissions d'un commercial
     */
    public function calculerCommissions(Commercial $commercial, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $ventes = $commercial->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');
        $commissionBase = ($totalCA * $commercial->commission_base) / 100;
        $commissionSupplementaire = ($totalCA * $commercial->commission_supplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        return response()->json([
            'commercial' => $commercial->nom_complet,
            'periode' => [
                'debut' => $dateDebut,
                'fin' => $dateFin
            ],
            'ventes' => [
                'nombre' => $ventes->count(),
                'total_ca' => $totalCA
            ],
            'commissions' => [
                'base' => round($commissionBase, 2),
                'supplementaire' => round($commissionSupplementaire, 2),
                'totale' => round($commissionTotale, 2)
            ],
            'taux' => [
                'base' => $commercial->commission_base,
                'supplementaire' => $commercial->commission_supplementaire
            ]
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
            'commission_supplementaire' => 'nullable|numeric|min:0|max:100'
        ]);

        $commercial->update($request->only([
            'objectif_mensuel',
            'objectif_annuel',
            'commission_base',
            'commission_supplementaire'
        ]));

        return response()->json([
            'message' => 'Objectifs mis à jour avec succès',
            'commercial' => $commercial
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
                    'commission_totale' => $commercial->commission_totale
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
            'message' => "Statut du commercial mis à jour",
            'nouveau_statut' => $nouveauStatut,
            'commercial' => $commercial
        ]);
    }

    /**
     * Obtenir l'historique des ventes d'un commercial
     */
    public function historiqueVentes(Commercial $commercial, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->subMonths(3));
        $dateFin = $request->get('date_fin', now());

        $ventes = $commercial->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->with(['client'])
            ->orderBy('date_facture', 'desc')
            ->paginate($request->get('par_page', 15));

        return response()->json($ventes);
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
            'realisation_globale' => round($realisationGlobale, 1)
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
                    'commission_moyenne_supplementaire' => round($stat->commission_moyenne_supplementaire, 2)
                ];
            });

        return response()->json($stats);
    }
}
