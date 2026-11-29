<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\FactureVenteDirect;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ChiffresAffairesController extends Controller
{
    private static function col(string $table, string $column): string
    {
        return UuidForeignKeyResolver::columnFor($table, $column);
    }

    private static function cle(string $table): string
    {
        return UuidForeignKeyResolver::keyColumn($table);
    }

    private function expressionLibelleArticle(): string
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return 'articles.code || \' - \' || articles.nom';
        }

        return 'CONCAT(articles.code, \' - \', articles.nom)';
    }

    /**
     * Obtenir l'agence_id filtré selon le rôle de l'utilisateur
     * Retourne null si l'utilisateur peut voir toutes les agences
     */
    private function getFilteredAgencyId(Request $request): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        // Super Admin ou Superviseur : peut voir toutes les agences
        if ($user->canViewAllAgencies()) {
            // Si un filtre manuel est fourni, l'utiliser
            return $request->filled('agence_uuid')
                ? UuidForeignKeyResolver::idForUuid('agences', $request->agence_uuid)
                : ($request->filled('agence_id') ? UuidForeignKeyResolver::idForUuid('agences', $request->agence_id) : null);
        }

        // Utilisateur simple : uniquement son agence
        return $user->getAgenceId();
    }

    /**
     * Analyser le chiffre d'affaire selon différents critères
     */
    public function analyser(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        if ($request->filled('commercial_uuid') && ! $request->filled('commercial_id')) {
            $request->merge(['commercial_id' => \App\Services\UuidForeignKeyResolver::value($request, 'commercial', 'commerciaux')]);
        }
        if ($request->filled('vendeur_uuid') && ! $request->filled('vendeur_id')) {
            $request->merge(['vendeur_id' => \App\Services\UuidForeignKeyResolver::value($request, 'vendeur', 'vendeurs')]);
        }
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            Log::info('Début de l\'analyse chiffre d\'affaire', [
                'type_analyse' => $request->get('type_analyse', 'global'),
                'date_debut' => $request->get('date_debut'),
                'date_fin' => $request->get('date_fin'),
            ]);

            $typeAnalyse = $request->get('type_analyse', 'global');
            $dateDebut = $request->get('date_debut');
            $dateFin = $request->get('date_fin');

            // Base query pour les factures
            $query = FactureVenteDirect::with(['client', 'commercial', 'agence'])
                ->filterByAgency() // Filtre automatique par agence selon le rôle
                ->where('statut', '!=', 'annulée');

            // Exclure les agences en construction
            $colonneAgence = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_uuid');
            $colonneCommercial = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'commercial_uuid');
            $colonneClient = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'client_uuid');

            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn($colonneAgence, $this->valeursFiltre('facture_vente_directs', 'agence_uuid', 'agences', $validAgencyIds));
            } else {
                // Si aucune agence valide, ne rien retourner
                $query->whereRaw('1 = 0');
            }

            Log::info('Query de base créée');

            // Filtres de date
            if ($dateDebut) {
                $query->whereDate('date_facture', '>=', $dateDebut);
            }
            if ($dateFin) {
                $query->whereDate('date_facture', '<=', $dateFin);
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = auth()->user();
            $agenceId = \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id');
            if ($user && $user->canViewAllAgencies() && $agenceId) {
                // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
                if (in_array((int) $agenceId, array_map('intval', $validAgencyIds), true)) {
                    $query->where($colonneAgence, $this->valeurFiltre($colonneAgence, 'agences', $agenceId));
                }
            }
            if ($request->filled('commercial_id')) {
                $query->where($colonneCommercial, $this->valeurFiltre($colonneCommercial, 'commerciaux', $request->commercial_id));
            }
            if ($request->filled('client_id')) {
                $query->where($colonneClient, $this->valeurFiltre($colonneClient, 'clients', $request->client_id));
            }
            if ($request->filled('vendeur_id')) {
                // Filtrer par vendeur en utilisant le nom du vendeur
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $request->vendeur_id);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;
                    $query->where('vendeur', $nomVendeur);
                }
            }
            if ($request->filled('produit_id')) {
                // Le filtrage par produit sera géré dans les méthodes spécifiques
                // car il nécessite une jointure avec les lignes de facture
            }
            if ($request->filled('statut')) {
                // Le filtrage par statut sera géré dans les méthodes spécifiques
                // car il nécessite une logique spéciale pour l'analyse par statut
            }

            Log::info('Filtres appliqués, nombre de factures: '.$query->count());

            $resultats = [];
            $statistiques = [];

            switch ($typeAnalyse) {
                case 'global':
                    $resultats = $this->analyserGlobal($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'agence':
                    $resultats = $this->analyserParAgence($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'commercial':
                    $resultats = $this->analyserParCommercial($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'vendeur':
                    $resultats = $this->analyserParVendeur($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'client':
                    $resultats = $this->analyserParClient($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'categorie':
                    $resultats = $this->analyserParCategorie($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'produit':
                    $resultats = $this->analyserParProduit($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'mode_paiement':
                    $resultats = $this->analyserParModePaiement($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;

                case 'statut':
                    $resultats = $this->analyserParStatut($query, $request);
                    $statistiques = $this->calculerStatistiquesGlobales($query, $request);
                    break;
            }

            return response()->json([
                'success' => true,
                'resultats' => $resultats,
                'statistiques' => $statistiques,
                'releves' => $this->calculerRelevesVentes($request),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur dans l\'analyse chiffre d\'affaire', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'analyse : '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Analyser globalement
     */
    private function analyserGlobal($query, Request $request)
    {
        $resume = $this->resumeVentes($request);

        return [[
            'id' => 1,
            'groupe' => 'Total Global',
            'nombre_ventes' => $resume['total_ventes'],
            'montant_ht' => $resume['montant_ht'],
            'tva' => $resume['tva'],
            'precompte' => $resume['precompte'],
            'montant_ttc' => $resume['montant_total'],
            'moyenne' => $resume['moyenne_vente'],
            'avoirs' => $resume['montant_avoirs'],
            'montant_paye' => $resume['montant_paye'],
            'reste_a_payer' => $resume['reste_a_payer'],
            'factures_soldees' => $resume['factures_soldees'],
            'factures_non_soldees' => $resume['factures_non_soldees'],
        ]];

        $filteredAgencyId = $this->getFilteredAgencyId($request);

        // Calculer les totaux à partir des lignes de facture
        $resultats = DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->where('facture_vente_directs.statut', '!=', 'annulée')
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->select(
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->first();

        return [[
            'id' => 1,
            'groupe' => 'Total Global',
            'nombre_ventes' => $resultats->nombre_ventes,
            'montant_ht' => $resultats->montant_ht,
            'tva' => $resultats->tva,
            'montant_ttc' => $resultats->montant_ttc,
            'moyenne' => $resultats->moyenne,
        ]];
    }

    /**
     * Analyser par agence
     */
    private function analyserParAgence($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->join('agences', 'facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), '=', 'agences.'.self::cle('agences'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'),
                DB::raw('agences.libelle as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), 'agences.libelle')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par commercial
     */
    private function analyserParCommercial($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->join('commerciaux', 'facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), '=', 'commerciaux.'.self::cle('commerciaux'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'),
                DB::raw('commerciaux.nom as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux.nom')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par vendeur
     */
    private function analyserParVendeur($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                // Si un vendeur_id est spécifié, on filtre par ce vendeur
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                DB::raw('facture_vente_directs.vendeur as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.vendeur')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par client
     */
    private function analyserParClient($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->join('clients', 'facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), '=', 'clients.'.self::cle('clients'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'),
                DB::raw('clients.nom as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), 'clients.nom')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par catégorie
     */
    private function analyserParCategorie($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
            ->join('categorie_articles', 'articles.'.self::col('articles', 'categorie_uuid'), '=', 'categorie_articles.'.self::cle('categorie_articles'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'categorie_articles.id',
                DB::raw('categorie_articles.libelle as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('categorie_articles.id', 'categorie_articles.libelle')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par produit
     */
    private function analyserParProduit($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
            ->where('facture_vente_directs.statut', '!=', 'annulée')
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('articles.'.self::cle('articles'), UuidForeignKeyResolver::keyValue('articles', $produitId));
            })
            ->select(
                'articles.id',
                DB::raw($this->expressionLibelleArticle().' as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('articles.id', 'articles.code', 'articles.nom')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par mode de paiement
     */
    private function analyserParModePaiement($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->where('facture_vente_directs.statut', '!=', 'annulée')
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'facture_vente_directs.mode_paiement',
                DB::raw('facture_vente_directs.mode_paiement as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.mode_paiement')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Analyser par statut
     */
    private function analyserParStatut($query, Request $request)
    {
        $filteredAgencyId = $this->getFilteredAgencyId($request);

        return DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.'.self::cle('facture_vente_directs'), '=', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'facture_vente_direct_uuid'))
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) {
                return $q->where('facture_vente_directs.'.self::col('facture_vente_directs', 'agence_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'agence_uuid'), 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'commercial_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'commercial_uuid'), 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) {
                return $query->where('facture_vente_directs.'.self::col('facture_vente_directs', 'client_uuid'), $this->valeurFiltre(self::col('facture_vente_directs', 'client_uuid'), 'clients', $clientId));
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) {
                return $query->join('articles', 'ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), '=', 'articles.'.self::cle('articles'))
                    ->where('articles.'.self::col('articles', 'categorie_uuid'), $this->valeurFiltre(self::col('articles', 'categorie_uuid'), 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) {
                return $query->where('ligne_facture_vente_directs.'.self::col('ligne_facture_vente_directs', 'article_uuid'), $this->valeurFiltre(self::col('ligne_facture_vente_directs', 'article_uuid'), 'articles', $produitId));
            })
            ->select(
                'facture_vente_directs.statut',
                DB::raw('facture_vente_directs.statut as groupe'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as nombre_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_ht'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * ligne_facture_vente_directs.tva / 100) as tva'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_ttc'),
                DB::raw('AVG(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as moyenne')
            )
            ->groupBy('facture_vente_directs.statut')
            ->orderBy('montant_ttc', 'desc')
            ->get()
            ->map(function ($item, $index) {
                $item->id = $index + 1;

                return $item;
            });
    }

    /**
     * Calculer les statistiques globales
     */
    private function calculerStatistiquesGlobales($query, Request $request)
    {
        return $this->resumeVentes($request);

        $filteredAgencyId = $this->getFilteredAgencyId($request);

        // Calculer les statistiques à partir des lignes de facture
        $colonneLigneFacture = UuidForeignKeyResolver::columnFor('ligne_facture_vente_directs', 'facture_vente_direct_uuid');
        $colonneLigneArticle = UuidForeignKeyResolver::columnFor('ligne_facture_vente_directs', 'article_uuid');
        $colonneAgence = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_uuid');
        $colonneCommercial = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'commercial_uuid');
        $colonneClient = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'client_uuid');

        $stats = DB::table('facture_vente_directs')
            ->join('ligne_facture_vente_directs', 'facture_vente_directs.id', '=', 'ligne_facture_vente_directs.'.$colonneLigneFacture)
            ->when($request->filled('statut'), function ($q) use ($request) {
                return $q->where('facture_vente_directs.statut', $request->statut);
            }, function ($q) {
                // Par défaut, exclure les factures annulées sauf si on filtre spécifiquement par statut
                return $q->where('facture_vente_directs.statut', '!=', 'annulée');
            })
            ->when($request->filled('date_debut'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function ($q) use ($request) {
                return $q->whereDate('facture_vente_directs.date_facture', '<=', $request->date_fin);
            })
            ->when($filteredAgencyId, function ($q, $agenceId) use ($colonneAgence) {
                return $q->where('facture_vente_directs.'.$colonneAgence, $this->valeurFiltre($colonneAgence, 'agences', $agenceId));
            })
            ->when(request('commercial_id'), function ($query, $commercialId) use ($colonneCommercial) {
                return $query->where('facture_vente_directs.'.$colonneCommercial, $this->valeurFiltre($colonneCommercial, 'commerciaux', $commercialId));
            })
            ->when(request('client_id'), function ($query, $clientId) use ($colonneClient) {
                return $query->where('facture_vente_directs.'.$colonneClient, $this->valeurFiltre($colonneClient, 'clients', $clientId));
            })
            ->when(request('vendeur_id'), function ($query, $vendeurId) {
                $vendeur = UuidForeignKeyResolver::findModel(\App\Models\Vendeur::class, $vendeurId);
                if ($vendeur) {
                    $nomVendeur = $vendeur->prenom.' '.$vendeur->nom;

                    return $query->where('facture_vente_directs.vendeur', $nomVendeur);
                }

                return $query;
            })
            ->when(request('mode_paiement'), function ($query, $modePaiement) {
                return $query->where('facture_vente_directs.mode_paiement', $modePaiement);
            })
            ->when(request('categorie_id'), function ($query, $categorieId) use ($colonneLigneArticle) {
                $colonneCategorie = UuidForeignKeyResolver::columnFor('articles', 'categorie_uuid');

                return $query->join('articles', 'ligne_facture_vente_directs.'.$colonneLigneArticle, '=', 'articles.'.UuidForeignKeyResolver::keyColumn('articles'))
                    ->where('articles.'.$colonneCategorie, $this->valeurFiltre($colonneCategorie, 'categorie_articles', $categorieId));
            })
            ->when(request('produit_id'), function ($query, $produitId) use ($colonneLigneArticle) {
                return $query->where('ligne_facture_vente_directs.'.$colonneLigneArticle, $this->valeurFiltre($colonneLigneArticle, 'articles', $produitId));
            })
            ->select(
                DB::raw('COUNT(DISTINCT facture_vente_directs.id) as total_ventes'),
                DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht * (1 + ligne_facture_vente_directs.tva / 100)) as montant_total'),
                DB::raw('COUNT(DISTINCT facture_vente_directs.'.$colonneClient.') as nombre_clients')
            )
            ->first();

        return [
            'total_ventes' => $stats->total_ventes,
            'montant_total' => $stats->montant_total,
            'moyenne_vente' => $stats->total_ventes > 0 ? round($stats->montant_total / $stats->total_ventes, 0) : 0,
            'nombre_clients' => $stats->nombre_clients,
        ];
    }

    private function resumeVentes(Request $request): array
    {
        $factures = $this->collecterFacturesVentes($request);
        $nombreClients = $factures->pluck('client_uuid')->filter()->unique()->count();

        return [
            'total_ventes' => $factures->count(),
            'montant_ht' => round($factures->sum('ht'), 2),
            'tva' => round($factures->sum('tva'), 2),
            'precompte' => round($factures->sum('precompte'), 2),
            'montant_total' => round($factures->sum('ttc'), 2),
            'montant_avoirs' => round($factures->sum('avoirs'), 2),
            'montant_paye' => round($factures->sum('paye'), 2),
            'reste_a_payer' => round($factures->sum('reste'), 2),
            'factures_soldees' => $factures->where('soldee', true)->count(),
            'factures_non_soldees' => $factures->where('soldee', false)->count(),
            'nombre_avoirs' => $this->compterAvoirsVentes($request),
            'nombre_clients' => $nombreClients,
            'moyenne_vente' => $factures->count() > 0 ? round($factures->sum('ttc') / $factures->count(), 0) : 0,
        ];
    }

    private function calculerRelevesVentes(Request $request): array
    {
        $factures = $this->collecterFacturesVentes($request);
        $avoirs = $this->collecterAvoirsVentes($request);
        $annulees = $this->collecterFacturesVentes($request, true)->whereIn('statut', ['annulee', 'annulée'])->count();
        $apercuFactures = $factures->map(fn ($facture) => [
            'id' => $facture->source.'-'.$facture->id,
            'type' => $facture->source === 'directe' ? 'Vente directe' : 'Conversion',
            'date' => $facture->date_facture,
            'numero' => $facture->code_facture,
            'client' => $facture->client_nom ?: 'Client non renseigne',
            'commercial' => trim(($facture->commercial_prenom ?: '').' '.($facture->commercial_nom ?: '')) ?: '-',
            'montant_ht' => $facture->ht,
            'tva' => $facture->tva,
            'precompte' => $facture->precompte,
            'montant_ttc' => $facture->ttc,
            'montant_paye' => $facture->paye,
            'reste_a_payer' => $facture->reste,
            'statut' => $facture->soldee ? 'soldée' : 'non soldée',
        ]);
        $apercuAvoirs = $avoirs->map(fn ($avoir) => [
            'id' => 'avoir-'.$avoir->id,
            'type' => 'Avoir',
            'date' => $avoir->date_avoir,
            'numero' => $avoir->code_avoir,
            'client' => $avoir->client_nom ?: 'Client non renseigne',
            'commercial' => trim(($avoir->commercial_prenom ?: '').' '.($avoir->commercial_nom ?: '')) ?: '-',
            'montant_ht' => $avoir->ht,
            'tva' => $avoir->tva,
            'precompte' => $avoir->precompte,
            'montant_ttc' => $avoir->ttc,
            'montant_paye' => 0,
            'reste_a_payer' => 0,
            'statut' => $avoir->statut,
        ]);

        return [
            'nb_factures' => $factures->count(),
            'nb_avoirs' => $this->compterAvoirsVentes($request),
            'nb_reglements' => $this->compterReglementsVentes($request),
            'nb_annulees' => $annulees,
            'apercu' => $apercuFactures
                ->concat($apercuAvoirs)
                ->sortByDesc('date')
                ->take(25)
                ->values(),
        ];
    }

    private function collecterFacturesVentes(Request $request, bool $inclureAnnulees = false)
    {
        $agenceIds = $this->agenceIdsAutoriseesPourAnalyse($request);
        if (empty($agenceIds)) {
            return collect();
        }

        $directes = $this->baseFacturesAnalyse('facture_vente_directs', 'directe', $request, $agenceIds, $inclureAnnulees)->get();
        $converties = $this->baseFacturesAnalyse('factures', 'convertie', $request, $agenceIds, $inclureAnnulees)->get();
        $factures = $directes->concat($converties)->values();

        $paiementsDirects = $this->paiementsParFactureAnalyse('facture_vente_direct_uuid', 'facture_vente_directs', $directes->pluck('id'));
        $paiementsConverties = $this->paiementsParFactureAnalyse('facture_uuid', 'factures', $converties->pluck('id'));
        $avoirsDirects = $this->avoirsParFactureAnalyse($directes->pluck('id'), 'facture_vente_direct');
        $avoirsConverties = $this->avoirsParFactureAnalyse($converties->pluck('id'), 'facture');

        return $factures->map(function ($facture) use ($paiementsDirects, $paiementsConverties, $avoirsDirects, $avoirsConverties) {
            $paiements = $facture->source === 'directe'
                ? (float) ($paiementsDirects[$facture->id] ?? 0)
                : (float) ($paiementsConverties[$facture->id] ?? 0);
            $avoirs = $facture->source === 'directe'
                ? (float) ($avoirsDirects[$facture->id] ?? 0)
                : (float) ($avoirsConverties[$facture->id] ?? 0);

            $facture->ht = (float) $facture->ht;
            $facture->tva = (float) $facture->tva;
            $facture->precompte = (float) $facture->precompte;
            $facture->ttc = (float) $facture->ttc;
            $facture->avoirs = max(0, $avoirs);
            $facture->paye = min($facture->ttc, max(0, (float) $facture->acompte + $paiements));
            $facture->reste = max(0, $facture->ttc - $facture->paye - $facture->avoirs);
            $facture->soldee = $facture->reste <= 1;

            return $facture;
        });
    }

    private function baseFacturesAnalyse(string $table, string $source, Request $request, array $agenceIds, bool $inclureAnnulees)
    {
        $clientColumn = UuidForeignKeyResolver::columnFor($table, 'client_uuid');
        $agenceColumn = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');
        $commercialColumn = UuidForeignKeyResolver::columnFor($table, 'commercial_uuid');
        $vendeurColumn = UuidForeignKeyResolver::columnFor($table, 'vendeur_uuid');

        return DB::table($table.' as f')
            ->leftJoin('clients as c', 'f.'.$clientColumn, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->leftJoin('commerciaux as co', 'f.'.$commercialColumn, '=', 'co.'.UuidForeignKeyResolver::keyColumn('commerciaux'))
            ->whereIn('f.'.$agenceColumn, $this->valeursFiltre($table, 'agence_uuid', 'agences', $agenceIds))
            ->when(! $inclureAnnulees, function ($query) use ($request) {
                if ($request->filled('statut')) {
                    return $query->where('f.statut', $request->statut);
                }

                return $query->whereIn('f.statut', ['validee', 'validée']);
            })
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('f.date_facture', '>=', $request->date_debut))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('f.date_facture', '<=', $request->date_fin))
            ->when($request->filled('commercial_id'), fn ($q) => $q->where('f.'.$commercialColumn, $this->valeurFiltre($commercialColumn, 'commerciaux', $request->commercial_id)))
            ->when($request->filled('client_id'), fn ($q) => $q->where('f.'.$clientColumn, $this->valeurFiltre($clientColumn, 'clients', $request->client_id)))
            ->when($request->filled('vendeur_id'), fn ($q) => $q->where('f.'.$vendeurColumn, $this->valeurFiltre($vendeurColumn, 'vendeurs', $request->vendeur_id)))
            ->when($request->filled('mode_paiement'), fn ($q) => $q->where('f.mode_paiement', $request->mode_paiement))
            ->when($request->filled('type_facture'), function ($q) use ($request, $source) {
                if ($request->type_facture === 'vente_directe') {
                    return $source === 'directe' ? $q : $q->whereRaw('1 = 0');
                }

                return $source === 'convertie' ? $q : $q->whereRaw('1 = 0');
            })
            ->selectRaw("
                f.id,
                ? as source,
                f.code_facture,
                f.date_facture,
                f.{$clientColumn} as client_uuid,
                f.{$clientColumn} as client_id,
                f.{$agenceColumn} as agence_id,
                f.{$commercialColumn} as commercial_id,
                f.mode_paiement,
                f.statut,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(co.nom, '') as commercial_nom,
                COALESCE(co.prenom, '') as commercial_prenom,
                COALESCE(NULLIF(f.montant_ht, 0), NULLIF(f.total_ht, 0), 0) as ht,
                COALESCE(f.montant_tva, 0) as tva,
                COALESCE(f.montant_precompte, 0) as precompte,
                COALESCE(NULLIF(f.montant_ttc, 0), NULLIF(f.total_ttc, 0), 0) as ttc,
                COALESCE(f.acompte, 0) as acompte
            ", [$source]);
    }

    private function paiementsParFactureAnalyse(string $colonneUuid, string $tableFacture, $ids)
    {
        $ids = collect($ids)->filter()->unique()->values()->all();
        if ($ids === []) {
            return collect();
        }

        $colonne = UuidForeignKeyResolver::columnFor('paiements', $colonneUuid);
        $valeurs = str_ends_with($colonne, '_uuid')
            ? UuidForeignKeyResolver::uuidsForIds($tableFacture, $ids)
            : UuidForeignKeyResolver::ids($tableFacture, $ids);

        if ($valeurs === []) {
            return collect();
        }

        return DB::table('paiements')
            ->whereIn($colonne, $valeurs)
            ->select($colonne, DB::raw('SUM(COALESCE(montant, 0)) as total'))
            ->groupBy($colonne)
            ->pluck('total', $colonne)
            ->mapWithKeys(fn ($total, $cle) => [UuidForeignKeyResolver::idForUuid($tableFacture, $cle) => $total]);
    }

    private function avoirsParFactureAnalyse($ids, string $type)
    {
        $ids = collect($ids)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('avoirs')
            ->whereIn('facture_reference', $ids)
            ->where('statut', 'valide')
            ->where(function ($query) use ($type) {
                $query->where('facture_type', $type)->orWhereNull('facture_type');
            })
            ->select('facture_reference', DB::raw('SUM(COALESCE(montant_ttc, 0)) as total'))
            ->groupBy('facture_reference')
            ->pluck('total', 'facture_reference');
    }

    private function compterAvoirsVentes(Request $request): int
    {
        $agenceIds = $this->agenceIdsAutoriseesPourAnalyse($request);
        if (empty($agenceIds)) {
            return 0;
        }

        $colonneClientAvoir = UuidForeignKeyResolver::columnFor('avoirs', 'client_uuid');
        $colonneAgenceDirecte = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_uuid');
        $colonneAgenceConvertie = UuidForeignKeyResolver::columnFor('factures', 'agence_uuid');

        $directs = DB::table('avoirs as a')
            ->join('facture_vente_directs as f', 'a.facture_reference', '=', 'f.id')
            ->where('a.statut', 'valide')
            ->where(function ($query) {
                $query->where('a.facture_type', 'facture_vente_direct')->orWhereNull('a.facture_type');
            })
            ->whereIn('f.'.$colonneAgenceDirecte, $this->valeursFiltre('facture_vente_directs', 'agence_uuid', 'agences', $agenceIds));

        $convertis = DB::table('avoirs as a')
            ->join('factures as f', 'a.facture_reference', '=', 'f.id')
            ->where('a.statut', 'valide')
            ->where(function ($query) {
                $query->where('a.facture_type', 'facture')->orWhereNull('a.facture_type');
            })
            ->whereIn('f.'.$colonneAgenceConvertie, $this->valeursFiltre('factures', 'agence_uuid', 'agences', $agenceIds));

        foreach ([$directs, $convertis] as $query) {
            $query->when($request->filled('date_debut'), fn ($q) => $q->whereDate('a.date_avoir', '>=', $request->date_debut))
                ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('a.date_avoir', '<=', $request->date_fin))
                ->when($request->filled('client_id'), fn ($q) => $q->where('a.'.$colonneClientAvoir, $this->valeurFiltre($colonneClientAvoir, 'clients', $request->client_id)));
        }

        return (int) $directs->count('a.id') + (int) $convertis->count('a.id');
    }

    private function collecterAvoirsVentes(Request $request)
    {
        $agenceIds = $this->agenceIdsAutoriseesPourAnalyse($request);
        if (empty($agenceIds)) {
            return collect();
        }

        $directs = $this->baseAvoirsAnalyse('facture_vente_directs', 'facture_vente_direct', $request, $agenceIds)->get();
        $convertis = $this->baseAvoirsAnalyse('factures', 'facture', $request, $agenceIds)->get();

        return $directs->concat($convertis)->values()->map(function ($avoir) {
            $avoir->ht = (float) $avoir->ht;
            $avoir->tva = (float) $avoir->tva;
            $avoir->precompte = (float) $avoir->precompte;
            $avoir->ttc = (float) $avoir->ttc;

            return $avoir;
        });
    }

    private function baseAvoirsAnalyse(string $factureTable, string $factureType, Request $request, array $agenceIds)
    {
        $colonneClientAvoir = UuidForeignKeyResolver::columnFor('avoirs', 'client_uuid');
        $colonneCommercialFacture = UuidForeignKeyResolver::columnFor($factureTable, 'commercial_uuid');
        $colonneAgenceFacture = UuidForeignKeyResolver::columnFor($factureTable, 'agence_uuid');

        return DB::table('avoirs as a')
            ->join($factureTable.' as f', 'a.facture_reference', '=', 'f.id')
            ->leftJoin('clients as c', 'a.'.$colonneClientAvoir, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->leftJoin('commerciaux as co', 'f.'.$colonneCommercialFacture, '=', 'co.'.UuidForeignKeyResolver::keyColumn('commerciaux'))
            ->where('a.statut', 'valide')
            ->where(function ($query) use ($factureType) {
                $query->where('a.facture_type', $factureType)->orWhereNull('a.facture_type');
            })
            ->whereIn('f.'.$colonneAgenceFacture, $this->valeursFiltre($factureTable, 'agence_uuid', 'agences', $agenceIds))
            ->when($request->filled('type_facture'), function ($query) use ($request, $factureType) {
                if ($request->type_facture === 'vente_directe') {
                    return $factureType === 'facture_vente_direct' ? $query : $query->whereRaw('1 = 0');
                }

                return $factureType === 'facture' ? $query : $query->whereRaw('1 = 0');
            })
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('a.date_avoir', '>=', $request->date_debut))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('a.date_avoir', '<=', $request->date_fin))
            ->when($request->filled('client_id'), fn ($q) => $q->where('a.'.$colonneClientAvoir, $this->valeurFiltre($colonneClientAvoir, 'clients', $request->client_id)))
            ->when($request->filled('commercial_id'), fn ($q) => $q->where('f.'.$colonneCommercialFacture, $this->valeurFiltre($colonneCommercialFacture, 'commerciaux', $request->commercial_id)))
            ->selectRaw("
                a.id,
                a.code_avoir,
                a.date_avoir,
                a.statut,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(co.nom, '') as commercial_nom,
                COALESCE(co.prenom, '') as commercial_prenom,
                COALESCE(a.montant_ht, 0) as ht,
                COALESCE(a.montant_tva, 0) as tva,
                COALESCE(a.montant_precompte, 0) as precompte,
                COALESCE(a.montant_ttc, 0) as ttc
            ");
    }

    private function compterReglementsVentes(Request $request): int
    {
        $factures = $this->collecterFacturesVentes($request);
        $directIds = $factures->where('source', 'directe')->pluck('id')->unique()->values();
        $convertieIds = $factures->where('source', 'convertie')->pluck('id')->unique()->values();

        if ($directIds->isEmpty() && $convertieIds->isEmpty()) {
            return 0;
        }

        $colonneDirecte = UuidForeignKeyResolver::columnFor('paiements', 'facture_vente_direct_uuid');
        $colonneConvertie = UuidForeignKeyResolver::columnFor('paiements', 'facture_uuid');

        return (int) DB::table('paiements')
            ->where(function ($query) use ($directIds, $convertieIds, $colonneDirecte, $colonneConvertie) {
                if ($directIds->isNotEmpty()) {
                    $query->orWhereIn($colonneDirecte, $this->valeursFiltre('paiements', 'facture_vente_direct_uuid', 'facture_vente_directs', $directIds->all()));
                }
                if ($convertieIds->isNotEmpty()) {
                    $query->orWhereIn($colonneConvertie, $this->valeursFiltre('paiements', 'facture_uuid', 'factures', $convertieIds->all()));
                }
            })
            ->count();
    }

    private function agenceIdsAutoriseesPourAnalyse(?Request $request = null): array
    {
        $request = $request ?: request();
        $valides = Agence::getValidAgencyIds();
        $user = auth()->user();

        if ($user && ! $user->canViewAllAgencies()) {
            $valides = array_values(array_intersect($valides, [(int) $user->getAgenceId()]));
        }

        if ($request->filled('agence_id')) {
            $agenceId = (int) $request->agence_id;

            return in_array($agenceId, $valides, true) ? [$agenceId] : [];
        }

        return $valides;
    }

    /**
     * Exporter en PDF
     */
    public function exportPDF(Request $request)
    {
        $data = $this->getData($request);
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = Pdf::loadView('pdf.chiffre_affaire', [
            'ventes' => $data,
            'type' => $request->type,
            'start' => $request->start_date,
            'end' => $request->end_date,
            'entreprise' => $entreprise,
            'code_document' => 'CA-'.now()->format('YmdHis'),
        ]);

        return $pdf->download('chiffre_affaire.pdf');
    }

    /**
     * Exporter dans différents formats
     */
    public function export(Request $request, $format)
    {
        $data = $this->getData($request);
        $filename = 'chiffre_affaire_'.now()->format('Ymd_His');

        if ($format === 'csv' || $format === 'txt') {
            $delimiter = ';';
            $mime = $format === 'csv' ? 'text/csv' : 'text/plain';

            $headers = [
                'Content-Type' => $mime,
                'Content-Disposition' => "attachment; filename={$filename}.{$format}",
                'Cache-Control' => 'no-store, no-cache',
                'Pragma' => 'no-cache',
            ];

            $callback = function () use ($data, $delimiter, $format, $request) {
                $output = fopen('php://output', 'w');

                if ($format === 'csv') {
                    fputcsv($output, ['Date', 'Client', 'Montant', 'Commercial', 'Mode Paiement', 'Article'], $delimiter);
                    foreach ($data as $vente) {
                        fputcsv($output, [
                            $vente->date,
                            $vente->client?->nom ?? '',
                            $vente->montant,
                            $vente->commercial?->nom ?? '',
                            $vente->mode_paiement,
                            $vente->article?->nom ?? '',
                        ], $delimiter);
                    }
                } else {
                    fwrite($output, "Chiffre d'Affaire\n");
                    fwrite($output, 'Type : '.$request->type."\n");
                    fwrite($output, 'Période : '.$request->start_date.' → '.$request->end_date."\n\n");
                    foreach ($data as $vente) {
                        fwrite(
                            $output,
                            "Date : {$vente->date}, Client : {$vente->client?->nom}, ".
                                "Montant : {$vente->montant} FCFA, Commercial : {$vente->commercial?->nom}, ".
                                "Paiement : {$vente->mode_paiement}, Article : {$vente->article?->nom}\n"
                        );
                    }
                }

                fclose($output);
            };

            return response()->stream($callback, 200, $headers);
        }

        return response('Format non supporté', 400);
    }

    /**
     * Obtenir les données de base (pour compatibilité)
     */
    private function getData(Request $request)
    {
        $query = FactureVenteDirect::with(['client', 'commercial', 'agence']);

        if ($request->filled('start_date')) {
            $query->whereDate('date_facture', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('date_facture', '<=', $request->end_date);
        }

        return $query->get();
    }

    private function valeurFiltre(string $localColumn, string $referencedTable, mixed $id): mixed
    {
        if ($id === null || $id === '') {
            return $id;
        }

        return str_ends_with($localColumn, '_uuid')
            ? UuidForeignKeyResolver::keyValue($referencedTable, $id)
            : $id;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, mixed>
     */
    private function valeursFiltre(string $table, string $uuidColumn, string $referencedTable, array $ids): array
    {
        $column = UuidForeignKeyResolver::columnFor($table, $uuidColumn);

        return str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::uuidsForIds($referencedTable, $ids)
            : UuidForeignKeyResolver::ids($referencedTable, $ids);
    }
}
