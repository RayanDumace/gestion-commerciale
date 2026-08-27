<?php

namespace App\Http\Controllers;

use App\Models\Vendeur;
use App\Models\ParametreSociete;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

class VendeurController extends Controller
{
    /**
     * Afficher la liste des vendeurs
     */
    public function index(Request $request)
    {
        $query = Vendeur::with('agence');
        
        // Si le paramètre all=true est passé, retourner tous les vendeurs actifs sans filtre d'agence
        // Utile pour les formulaires où on veut sélectionner n'importe quel vendeur
        if ($request->get('all') === 'true' || $request->get('all') === true) {
            // Retourner tous les vendeurs actifs, mais exclure ceux des agences en construction si possible
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('agence_id', $validAgencyIds);
            }
            // Sinon, si aucune agence valide n'est trouvée, retourner quand même tous les vendeurs actifs
            // (utile pour les formulaires même si certaines agences sont en construction)
            
            // Filtrer seulement les vendeurs actifs
            $query->where(function($q) {
                $q->where('statut', 'actif')
                  ->orWhereNull('statut')
                  ->orWhere('statut', '');
            });
            return $query->orderBy('nom')->orderBy('prenom')->get();
        }
        
        // Sinon, appliquer le filtre par agence selon le rôle
        // Exclure les vendeurs des agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        
        $query->filterByAgency(); // Filtre automatique par agence selon le rôle
        
        if (!empty($validAgencyIds)) {
            $query->whereIn('agence_id', $validAgencyIds);
        } else {
            $query->whereRaw('1 = 0');
        }
        
        $vendeurs = $query->orderBy('nom')->orderBy('prenom')->get();
        return response()->json($vendeurs);
    }

    /**
     * Afficher un vendeur spécifique
     */
    public function show(Vendeur $vendeur)
    {
        return response()->json($vendeur->load('agence'));
    }

    /**
     * Créer un nouveau vendeur
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'nullable|string|max:20|unique:vendeurs,code',
            'nom' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'required|email|max:255|unique:vendeurs,email',
            'telephone' => 'nullable|string|max:20',
            'telephone_portable' => 'nullable|string|max:20',
            'matricule' => 'nullable|string|max:50',
            'date_embauche' => 'nullable|date',
            'statut' => 'nullable|in:actif,inactif,en_conge,licencie',
            'poste' => 'nullable|string|max:100',
            'departement' => 'nullable|string|max:100',
            'superviseur' => 'nullable|string|max:100',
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
            'competences' => 'nullable|string|max:1000',
            'langues_parlees' => 'nullable|string|max:200',
            'vehicule_personnel' => 'nullable|boolean',
            'permis_conduire' => 'nullable|string|max:50',
            'contact_urgence_nom' => 'nullable|string|max:100',
            'contact_urgence_telephone' => 'nullable|string|max:20',
            'contact_urgence_relation' => 'nullable|string|max:50',
            'agence_id' => 'required|exists:agences,id',
            'actif' => 'nullable|boolean'
        ]);

        $data = $request->all();

        // Valeurs par défaut pour les champs numériques
        $data['commission_base'] = $data['commission_base'] ?? 0;
        $data['commission_supplementaire'] = $data['commission_supplementaire'] ?? 0;
        $data['objectif_mensuel'] = $data['objectif_mensuel'] ?? 0;
        $data['objectif_annuel'] = $data['objectif_annuel'] ?? 0;
        $data['chiffre_affaires_actuel'] = $data['chiffre_affaires_actuel'] ?? 0;
        $data['vehicule_personnel'] = $data['vehicule_personnel'] ?? false;
        $data['actif'] = $data['actif'] ?? true;
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['pays'] = $data['pays'] ?? 'Cameroun';

        $vendeur = Vendeur::create($data);

        return response()->json($vendeur->load('agence'), 201);
    }

    /**
     * Mettre à jour un vendeur
     */
    public function update(Request $request, Vendeur $vendeur): JsonResponse
    {
        $request->validate([
            'code' => 'nullable|string|max:20|unique:vendeurs,code,' . $vendeur->id,
            'nom' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'required|email|max:255|unique:vendeurs,email,' . $vendeur->id,
            'telephone' => 'nullable|string|max:20',
            'telephone_portable' => 'nullable|string|max:20',
            'matricule' => 'nullable|string|max:50',
            'date_embauche' => 'nullable|date',
            'statut' => 'nullable|in:actif,inactif,en_conge,licencie',
            'poste' => 'nullable|string|max:100',
            'departement' => 'nullable|string|max:100',
            'superviseur' => 'nullable|string|max:100',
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
            'competences' => 'nullable|string|max:1000',
            'langues_parlees' => 'nullable|string|max:200',
            'vehicule_personnel' => 'nullable|boolean',
            'permis_conduire' => 'nullable|string|max:50',
            'contact_urgence_nom' => 'nullable|string|max:100',
            'contact_urgence_telephone' => 'nullable|string|max:20',
            'contact_urgence_relation' => 'nullable|string|max:50',
            'agence_id' => 'required|exists:agences,id',
            'actif' => 'nullable|boolean'
        ]);

        $data = $request->all();

        // Valeurs par défaut pour les champs numériques
        $data['commission_base'] = $data['commission_base'] ?? 0;
        $data['commission_supplementaire'] = $data['commission_supplementaire'] ?? 0;
        $data['objectif_mensuel'] = $data['objectif_mensuel'] ?? 0;
        $data['objectif_annuel'] = $data['objectif_annuel'] ?? 0;
        $data['chiffre_affaires_actuel'] = $data['chiffre_affaires_actuel'] ?? 0;
        $data['vehicule_personnel'] = $data['vehicule_personnel'] ?? false;
        $data['actif'] = $data['actif'] ?? true;
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['pays'] = $data['pays'] ?? 'Cameroun';

        $vendeur->update($data);

        return response()->json($vendeur->load('agence'));
    }

    /**
     * Supprimer un vendeur
     */
    public function destroy(Vendeur $vendeur): JsonResponse
    {
        // Supprimer le vendeur de la base de données
        // L'observer VendeurObserver supprimera automatiquement le User associé
        $vendeur->delete();
        return response()->json(['message' => 'Vendeur supprimé avec succès']);
    }

    /**
     * Exporter les vendeurs dans différents formats
     */
    public function export(Request $request, $format)
    {
        $query = Vendeur::with('agence');

        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $query->filterByAgency();

        if (!empty($validAgencyIds)) {
            $query->whereIn('agence_id', $validAgencyIds);
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('code', 'like', "%{$recherche}%")
                    ->orWhere('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('telephone', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('agence_id')) {
            $query->where('agence_id', $request->agence_id);
        }

        $vendeurs = $query->orderBy('nom')->orderBy('prenom')->get();

        switch ($format) {
            case 'pdf':
                return $this->exportPDF($vendeurs);
            case 'csv':
                return $this->exportCSV($vendeurs);
            case 'txt':
                return $this->exportTXT($vendeurs);
            default:
                return response()->json(['error' => 'Format non supporté'], 400);
        }
    }

    /**
     * Exporter en PDF
     */
    private function exportPDF($vendeurs)
    {
        // Récupérer les informations de l'entreprise
        $entreprise = ParametreSociete::first();
        
        $html = view('exports.vendeurs-pdf', compact('vendeurs', 'entreprise'))->render();

        $filename = 'vendeurs_' . date('Y-m-d_H-i-s') . '.pdf';

        return response($html)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Exporter en CSV
     */
    private function exportCSV($vendeurs)
    {
        $filename = 'vendeurs_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($vendeurs) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Code',
                'Nom',
                'Prénom',
                'Email',
                'Téléphone',
                'Téléphone Portable',
                'Matricule',
                'Date Embauche',
                'Statut',
                'Poste',
                'Département',
                'Superviseur',
                'Adresse',
                'Ville',
                'Pays',
                'Zone Géographique',
                'Commission Base (%)',
                'Commission Supplémentaire (%)',
                'Objectif Mensuel (FCFA)',
                'Objectif Annuel (FCFA)',
                'Chiffre Affaires Actuel (FCFA)',
                'Banque',
                'Numéro Compte',
                'Code Banque',
                'Numéro CNI',
                'Date Naissance',
                'Lieu Naissance',
                'Sexe',
                'Notes',
                'Compétences',
                'Langues Parlées',
                'Véhicule Personnel',
                'Permis Conduire',
                'Contact Urgence Nom',
                'Contact Urgence Téléphone',
                'Contact Urgence Relation',
                'Agence',
                'Actif'
            ]);

            // Données
            foreach ($vendeurs as $vendeur) {
                fputcsv($file, [
                    $vendeur->code,
                    $vendeur->nom,
                    $vendeur->prenom,
                    $vendeur->email,
                    $vendeur->telephone,
                    $vendeur->telephone_portable,
                    $vendeur->matricule,
                    $vendeur->date_embauche,
                    $vendeur->statut_label,
                    $vendeur->poste,
                    $vendeur->departement,
                    $vendeur->superviseur,
                    $vendeur->adresse,
                    $vendeur->ville,
                    $vendeur->pays,
                    $vendeur->zone_geographique,
                    $vendeur->commission_base,
                    $vendeur->commission_supplementaire,
                    $vendeur->objectif_mensuel,
                    $vendeur->objectif_annuel,
                    $vendeur->chiffre_affaires_actuel,
                    $vendeur->banque,
                    $vendeur->numero_compte,
                    $vendeur->code_banque,
                    $vendeur->numero_cni,
                    $vendeur->date_naissance,
                    $vendeur->lieu_naissance,
                    $vendeur->sexe_label,
                    $vendeur->notes,
                    $vendeur->competences,
                    $vendeur->langues_parlees,
                    $vendeur->vehicule_personnel ? 'Oui' : 'Non',
                    $vendeur->permis_conduire,
                    $vendeur->contact_urgence_nom,
                    $vendeur->contact_urgence_telephone,
                    $vendeur->contact_urgence_relation,
                    $vendeur->agence ? $vendeur->agence->libelle : 'Non assignée',
                    $vendeur->actif ? 'Oui' : 'Non'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Exporter en TXT
     */
    private function exportTXT($vendeurs)
    {
        $content = "LISTE DES VENDEURS\n";
        $content .= "==================\n\n";
        $content .= "Date d'export : " . date('d/m/Y H:i:s') . "\n";
        $content .= "Total vendeurs : " . $vendeurs->count() . "\n\n";

        foreach ($vendeurs as $index => $vendeur) {
            $content .= ($index + 1) . ". " . str_repeat("=", 50) . "\n";
            $content .= "Code : " . $vendeur->code . "\n";
            $content .= "Nom complet : " . $vendeur->nom_complet . "\n";
            $content .= "Email : " . ($vendeur->email ?: 'Non renseigné') . "\n";
            $content .= "Téléphone : " . ($vendeur->telephone ?: 'Non renseigné') . "\n";
            $content .= "Statut : " . $vendeur->statut_label . "\n";
            $content .= "Poste : " . ($vendeur->poste ?: 'Non défini') . "\n";
            $content .= "Département : " . ($vendeur->departement ?: 'Non défini') . "\n";
            $content .= "Agence : " . ($vendeur->agence ? $vendeur->agence->libelle : 'Non assignée') . "\n";
            $content .= "Commission base : " . $vendeur->commission_base . "%\n";
            $content .= "Objectif mensuel : " . number_format($vendeur->objectif_mensuel, 0, ',', ' ') . " FCFA\n";
            $content .= "CA actuel : " . number_format($vendeur->chiffre_affaires_actuel, 0, ',', ' ') . " FCFA\n";
            $content .= "Réalisation : " . number_format($vendeur->realisation_mensuelle, 1) . "%\n";
            $content .= "\n";
        }

        $filename = 'vendeurs_' . date('Y-m-d_H-i-s') . '.txt';

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Obtenir les statistiques des vendeurs
     */
    public function statistiques()
    {
        // Exclure les vendeurs des agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $vendeursQuery = Vendeur::query();
        if (!empty($validAgencyIds)) {
            $vendeursQuery->whereIn('agence_id', $validAgencyIds);
        } else {
            $vendeursQuery->whereRaw('1 = 0');
        }
        
        $total = (clone $vendeursQuery)->count();
        $actifs = (clone $vendeursQuery)->actifs()->count();
        $inactifs = (clone $vendeursQuery)->where('statut', 'inactif')->count();
        $enConge = (clone $vendeursQuery)->where('statut', 'en_conge')->count();
        $licencies = (clone $vendeursQuery)->where('statut', 'licencie')->count();

        $totalCA = (clone $vendeursQuery)->sum('chiffre_affaires_actuel');
        $totalObjectif = (clone $vendeursQuery)->sum('objectif_mensuel');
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
     * Obtenir le rapport de performance détaillé d'un vendeur
     */
    public function rapportPerformance(Vendeur $vendeur, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        // Statistiques des ventes
        $ventes = $vendeur->factures()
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
        $commissionBase = ($totalCA * $vendeur->commission_base) / 100;
        $commissionSupplementaire = ($totalCA * $vendeur->commission_supplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        // Réalisation des objectifs
        $realisationMensuelle = $vendeur->objectif_mensuel > 0 ?
            ($totalCA / $vendeur->objectif_mensuel) * 100 : 0;

        return response()->json([
            'vendeur' => $vendeur->load('agence'),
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
     * Calculer et mettre à jour les commissions d'un vendeur
     */
    public function calculerCommissions(Vendeur $vendeur, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $ventes = $vendeur->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');
        $commissionBase = ($totalCA * $vendeur->commission_base) / 100;
        $commissionSupplementaire = ($totalCA * $vendeur->commission_supplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        return response()->json([
            'vendeur' => $vendeur->nom_complet,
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
                'base' => $vendeur->commission_base,
                'supplementaire' => $vendeur->commission_supplementaire
            ]
        ]);
    }

    /**
     * Mettre à jour les objectifs d'un vendeur
     */
    public function mettreAJourObjectifs(Request $request, Vendeur $vendeur)
    {
        $request->validate([
            'objectif_mensuel' => 'nullable|numeric|min:0',
            'objectif_annuel' => 'nullable|numeric|min:0',
            'commission_base' => 'nullable|numeric|min:0|max:100',
            'commission_supplementaire' => 'nullable|numeric|min:0|max:100'
        ]);

        $vendeur->update($request->only([
            'objectif_mensuel',
            'objectif_annuel',
            'commission_base',
            'commission_supplementaire'
        ]));

        return response()->json([
            'message' => 'Objectifs mis à jour avec succès',
            'vendeur' => $vendeur->load('agence')
        ]);
    }

    /**
     * Réinitialiser le chiffre d'affaires de tous les vendeurs (fin de mois)
     */
    public function reinitialiserChiffreAffaires()
    {
        Vendeur::query()->update(['chiffre_affaires_actuel' => 0]);

        return response()->json([
            'message' => 'Chiffre d\'affaires de tous les vendeurs réinitialisé'
        ]);
    }

    /**
     * Obtenir le classement des vendeurs par performance
     */
    public function classementPerformance(Request $request)
    {
        $periode = $request->get('periode', 'mois'); // mois, trimestre, annee
        $limite = $request->get('limite', 10);

        $query = Vendeur::actifs();

        switch ($periode) {
            case 'mois':
                $query->orderBy('chiffre_affaires_actuel', 'desc');
                break;
            case 'trimestre':
                // Logique pour calculer le CA du trimestre
                break;
            case 'annee':
                // Logique pour calculer le CA de l'année
                break;
        }

        $classement = $query->with('agence')
            ->limit($limite)
            ->get()
            ->map(function ($vendeur, $index) {
                return [
                    'rang' => $index + 1,
                    'vendeur' => $vendeur->nom_complet,
                    'agence' => $vendeur->agence ? $vendeur->agence->libelle : 'Non assignée',
                    'ca_actuel' => $vendeur->chiffre_affaires_actuel,
                    'objectif' => $vendeur->objectif_mensuel,
                    'realisation' => round($vendeur->realisation_mensuelle, 1),
                    'commission_totale' => $vendeur->commission_totale
                ];
            });

        return response()->json($classement);
    }

    /**
     * Obtenir les statistiques par agence
     */
    public function statistiquesParAgence()
    {
        // Exclure les vendeurs des agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $query = Vendeur::with('agence')
            ->selectRaw('
                agence_id,
                COUNT(*) as nombre_vendeurs,
                COUNT(CASE WHEN statut = "actif" THEN 1 END) as vendeurs_actifs,
                SUM(chiffre_affaires_actuel) as total_ca,
                SUM(objectif_mensuel) as total_objectif,
                AVG(commission_base) as commission_moyenne
            ');
        
        if (!empty($validAgencyIds)) {
            $query->whereIn('agence_id', $validAgencyIds);
        } else {
            $query->whereRaw('1 = 0');
        }
        
        $stats = $query
            ->groupBy('agence_id')
            ->get()
            ->map(function ($stat) {
                $realisation = $stat->total_objectif > 0 ?
                    ($stat->total_ca / $stat->total_objectif) * 100 : 0;

                return [
                    'agence' => $stat->agence ? $stat->agence->libelle : 'Non assignée',
                    'nombre_vendeurs' => $stat->nombre_vendeurs,
                    'vendeurs_actifs' => $stat->vendeurs_actifs,
                    'total_ca' => $stat->total_ca,
                    'total_objectif' => $stat->total_objectif,
                    'realisation' => round($realisation, 1),
                    'commission_moyenne' => round($stat->commission_moyenne, 2)
                ];
            });

        return response()->json($stats);
    }

    /**
     * Rechercher des vendeurs avec filtres avancés
     */
    public function rechercher(Request $request)
    {
        $query = Vendeur::with('agence');

        // Filtres
        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('agence_id')) {
            $query->where('agence_id', $request->agence_id);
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

        $vendeurs = $query->paginate($request->get('par_page', 15));

        return response()->json($vendeurs);
    }

    /**
     * Importer des vendeurs depuis un fichier CSV
     */
    public function importer(Request $request)
    {
        $request->validate([
            'fichier' => 'required|file|mimes:csv,txt|max:2048'
        ]);

        try {
            $fichier = $request->file('fichier');
            $chemin = $fichier->getRealPath();

            $vendeursCrees = 0;
            $erreurs = [];

            if (($handle = fopen($chemin, "r")) !== FALSE) {
                // Ignorer l'en-tête
                fgetcsv($handle, 1000, ",");

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    try {
                        $vendeurData = [
                            'code' => $data[0] ?? null,
                            'nom' => $data[1] ?? '',
                            'prenom' => $data[2] ?? null,
                            'email' => $data[3] ?? null,
                            'telephone' => $data[4] ?? null,
                            'agence_id' => $data[5] ?? null,
                            'statut' => $data[6] ?? 'actif',
                            'commission_base' => $data[7] ?? 0,
                            'objectif_mensuel' => $data[8] ?? 0
                        ];

                        Vendeur::create($vendeurData);
                        $vendeursCrees++;
                    } catch (\Exception $e) {
                        $erreurs[] = "Ligne " . ($vendeursCrees + 2) . ": " . $e->getMessage();
                    }
                }
                fclose($handle);
            }

            return response()->json([
                'message' => "Import terminé",
                'vendeurs_crees' => $vendeursCrees,
                'erreurs' => $erreurs
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de l\'import: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Activer/Désactiver un vendeur
     */
    public function toggleStatut(Vendeur $vendeur)
    {
        $nouveauStatut = $vendeur->statut === 'actif' ? 'inactif' : 'actif';
        $vendeur->update(['statut' => $nouveauStatut]);

        return response()->json([
            'message' => "Statut du vendeur mis à jour",
            'nouveau_statut' => $nouveauStatut,
            'vendeur' => $vendeur->load('agence')
        ]);
    }

    /**
     * Obtenir l'historique des ventes d'un vendeur
     */
    public function historiqueVentes(Vendeur $vendeur, Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->subMonths(3));
        $dateFin = $request->get('date_fin', now());

        $ventes = $vendeur->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->with(['client', 'agence'])
            ->orderBy('date_facture', 'desc')
            ->paginate($request->get('par_page', 15));

        return response()->json($ventes);
    }
}
