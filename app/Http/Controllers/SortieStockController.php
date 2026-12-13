<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\LigneSortieStock;
use App\Models\SortieStock; // Added this import for Article model
use App\Models\StockParEntrepot;
use App\Services\ConditionnementResolver;
use App\Services\UuidForeignKeyResolver;
use App\Support\StockPayload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SortieStockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        StockPayload::reset();

        $query = SortieStock::with([
            'lignes.article.categorie',
            'entrepot',
            'entrepotDestination',
            'valideur',
            'createurUtilisateur:id,uuid,name',
            'modificateurUtilisateur:id,uuid,name',
            'suppresseurUtilisateur:id,uuid,name',
        ])
            ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

        $this->appliquerFiltresListe($query, $request);

        // Exclure les entrepôts en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        // En mode Création, n'afficher que les sorties créées aujourd'hui
        if ($request->boolean('created_today')) {
            $query->whereDate('created_at', today()->toDateString());
        }

        $this->appliquerTriListe($query, $request);

        $statistiques = $this->construireStatistiquesListe($query);

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $paginator = $query->paginate($perPage);
        $sorties = $paginator->getCollection();

        $codesFactures = $sorties
            ->filter(fn ($sortie) => str_starts_with((string) $sortie->motif, 'Vente directe - Facture'))
            ->map(fn ($sortie) => str_replace('SD-', '', $sortie->numero))
            ->filter()
            ->unique()
            ->values();
        $facturesParCode = $codesFactures->isEmpty()
            ? collect()
            : \App\Models\FactureVenteDirect::query()
                ->with('lignes')
                ->whereIn('code_facture', $codesFactures)
                ->get()
                ->keyBy('code_facture');

        // Enrichir les lignes de sortie avec les données de la facture pour les sorties liées à des factures (avant le map)
        foreach ($sorties as $sortie) {
            if (strpos($sortie->motif, 'Vente directe - Facture') === 0) {
                // Extraire le code de facture du numéro de sortie
                $codeFacture = str_replace('SD-', '', $sortie->numero);

                $facture = $facturesParCode->get($codeFacture);

                if ($facture) {
                    // Calculer le total HT depuis les lignes si nécessaire
                    $totalHTFacture = $facture->total_ht ?? $facture->montant_ht ?? 0;
                    if ($totalHTFacture == 0) {
                        $totalHTFacture = $facture->lignes->sum('montant_ht');
                    }

                    // Ajouter les informations globales de la facture à la sortie
                    $sortie->setAttribute('facture_tva', $facture->tva ?? 0);
                    $sortie->setAttribute('facture_precompte', $facture->precompte ?? 0);
                    $sortie->setAttribute('facture_escompte', $facture->escompte ?? 0);
                    $sortie->setAttribute('facture_remise', $facture->remise ?? 0);
                    $sortie->setAttribute('facture_montant_ht', $totalHTFacture);
                    $sortie->setAttribute('facture_montant_tva', $facture->montant_tva ?? 0);
                    $sortie->setAttribute('facture_montant_precompte', $facture->montant_precompte ?? 0);
                    $sortie->setAttribute('facture_montant_ttc', $facture->total_ttc ?? $facture->montant_ttc ?? 0);

                    // Enrichir chaque ligne de sortie avec les données de la ligne de facture correspondante
                    foreach ($sortie->lignes as $ligneSortie) {
                        $ligneFacture = $facture->lignes->firstWhere('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneSortie->article_id));

                        if ($ligneFacture) {
                            // Calculer le prix unitaire par pièce
                            $prixPour = $ligneFacture->prix_pour ?? 'pack';
                            $multiplicateur = floatval($ligneFacture->multiplicateur ?? 1);
                            $prixUnitairePiece = $ligneFacture->prix_vente_ht ?? 0;

                            // Si le prix est pour un pack, calculer le prix par pièce
                            if ($prixPour === 'pack') {
                                $multiplicateurPack = $multiplicateur > 1
                                    ? $multiplicateur
                                    : app(ConditionnementResolver::class)->forArticle($ligneSortie->article)['multiplicateur'];
                                // Le prix par pièce = prix par pack / nombre de pièces par pack
                                $prixUnitairePiece = $prixUnitairePiece / $multiplicateurPack;
                            }

                            // Utiliser la TVA de la ligne si disponible, sinon celle de la facture
                            $tvaLigne = $ligneFacture->tva ?? $facture->tva ?? 0;

                            // Utiliser setAttribute pour que les attributs soient sérialisés
                            $ligneSortie->setAttribute('remise', $ligneFacture->remise ?? 0);
                            $ligneSortie->setAttribute('tva', $tvaLigne);
                            $ligneSortie->setAttribute('prix_vente_ht', $prixUnitairePiece);
                            $ligneSortie->setAttribute('montant_ht', $ligneFacture->montant_ht ?? 0);
                            $ligneSortie->setAttribute('montant_tva', $ligneFacture->montant_tva ?? 0);
                            $ligneSortie->setAttribute('montant_ttc', $ligneFacture->montant_ttc ?? 0);
                        }
                    }
                }
            }
        }

        // Construire des payloads légers sans sérialiser récursivement les modèles
        $data = $sorties->map(function (SortieStock $sortie): array {
            $payload = StockPayload::attributs($sortie);
            $payload['lignes'] = $sortie->lignes->map(function (LigneSortieStock $ligne): array {
                $lignePayload = StockPayload::attributs($ligne);
                $lignePayload['article'] = StockPayload::article($ligne->article);

                return $lignePayload;
            })->values()->all();
            $payload['entrepot'] = StockPayload::agence($sortie->entrepot);
            $payload['entrepot_destination'] = StockPayload::agence($sortie->entrepotDestination);
            $payload['createur_utilisateur'] = StockPayload::utilisateur($sortie->createurUtilisateur);
            $payload['modificateur_utilisateur'] = StockPayload::utilisateur($sortie->modificateurUtilisateur);
            $payload['suppresseur_utilisateur'] = StockPayload::utilisateur($sortie->suppresseurUtilisateur);
            $payload['valideur'] = StockPayload::utilisateur($sortie->valideur);

            return $payload;
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total(),
            ],
            'stats' => $statistiques,
        ]);
    }

    private function appliquerFiltresListe(Builder $query, Request $request): void
    {
        if ($request->filled('statut')) {
            $query->where('statut', (string) $request->input('statut'));
        }

        if ($request->filled('entrepot_id')) {
            $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->input('entrepot_id')));
        }

        if ($request->filled('motif')) {
            $query->where('motif', (string) $request->input('motif'));
        }

        if ($request->filled('article_id')) {
            $query->whereHas('lignes', fn (Builder $lignes): Builder => $lignes->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->input('article_id'))));
        }

        if ($request->filled('categorie_id')) {
            $query->whereHas('lignes.article', fn (Builder $articles): Builder => $articles->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::keyValue('categorie_articles', $request->input('categorie_id'))));
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('date_sortie', '>=', (string) $request->input('date_debut'));
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('date_sortie', '<=', (string) $request->input('date_fin'));
        }

        if ($request->filled('recherche')) {
            $recherche = (string) $request->input('recherche');

            $query->where(function (Builder $requete) use ($recherche): void {
                $requete->where('numero', 'LIKE', '%'.$recherche.'%')
                    ->orWhere('motif', 'LIKE', '%'.$recherche.'%')
                    ->orWhereHas('lignes.article', fn (Builder $articles): Builder => $articles->where('nom', 'LIKE', '%'.$recherche.'%'));
            });
        }

        if ($request->filled('qte_min')) {
            $query->whereHas('lignes', fn (Builder $lignes): Builder => $lignes->where('quantite', '>=', $request->input('qte_min')));
        }

        if ($request->filled('qte_max')) {
            $query->whereHas('lignes', fn (Builder $lignes): Builder => $lignes->where('quantite', '<=', $request->input('qte_max')));
        }

        if ($request->filled('client')) {
            $client = (string) $request->input('client');

            if (is_numeric($client)) {
                $clientModel = Client::query()->find((int) $client);

                if ($clientModel) {
                    $query->where('client', $clientModel->nom);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $query->where('client', 'LIKE', '%'.$client.'%');
            }
        }
    }

    private function appliquerTriListe(Builder $query, Request $request): void
    {
        $direction = $request->input('sort_direction') === 'asc' ? 'asc' : 'desc';
        $sortBy = (string) $request->input('sort_by', 'date_sortie');

        if ($request->boolean('action_mode')) {
            $query->orderByRaw("CASE WHEN statut IN ('brouillon', 'en_attente') THEN 0 ELSE 1 END");
        }

        $ligneSortieCle = \App\Services\UuidForeignKeyResolver::columnFor('lignes_sorties_stock', 'sortie_stock_uuid');
        $sortieCle = \App\Services\UuidForeignKeyResolver::keyColumn('sorties_stock');

        switch ($sortBy) {
            case 'quantite':
                $query->orderByRaw("(SELECT COALESCE(SUM(quantite), 0) FROM lignes_sorties_stock WHERE {$ligneSortieCle} = sorties_stock.{$sortieCle}) {$direction}");
                break;
            case 'numero':
            case 'date_sortie':
            case 'motif':
            case 'statut':
                $query->orderBy('sorties_stock.'.$sortBy, $direction);
                break;
            default:
                $query->orderBy('sorties_stock.date_sortie', $direction);
                break;
        }

        if ($sortBy !== 'date_sortie') {
            $query->orderBy('sorties_stock.date_sortie', 'desc');
        }

        $query->orderBy('sorties_stock.id', 'desc');
    }

    /**
     * @return array{total: int, total_lignes: int, quantite_totale: float, articles_uniques: int, en_attente: int, validees: int, rejetees: int}
     */
    private function construireStatistiquesListe(Builder $query): array
    {
        $statuts = (clone $query)
            ->reorder()
            ->select('statut')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $sortieCles = (clone $query)
            ->reorder()
            ->pluck('sorties_stock.'.UuidForeignKeyResolver::keyColumn('sorties_stock'));

        $articleCol = UuidForeignKeyResolver::columnFor('lignes_sorties_stock', 'article_uuid');

        $lignes = LigneSortieStock::query()
            ->whereIn('sortie_stock_uuid', $sortieCles)
            ->selectRaw("COUNT(*) as total_lignes, COALESCE(SUM(quantite), 0) as quantite_totale, COUNT(DISTINCT {$articleCol}) as articles_uniques")
            ->first();

        return [
            'total' => (int) $statuts->sum(),
            'total_lignes' => (int) ($lignes->total_lignes ?? 0),
            'quantite_totale' => (float) ($lignes->quantite_totale ?? 0),
            'articles_uniques' => (int) ($lignes->articles_uniques ?? 0),
            'en_attente' => (int) ($statuts['en_attente'] ?? 0),
            'validees' => (int) ($statuts['validee'] ?? 0),
            'rejetees' => (int) ($statuts['rejetee'] ?? 0),
        ];
    }

    public function genererNumero(Request $request): JsonResponse
    {
        try {
            $aujourdhui = now();

            // Utiliser des valeurs par défaut pour éviter les problèmes d'authentification
            $idVille = '01';
            $idAgence = '01';

            $typeDocument = $request->input('type_document', 'BS');
            $typeDocument = str_pad(substr($typeDocument, 0, 2), 2, '0', STR_PAD_LEFT);

            $annee = $aujourdhui->format('y');
            $mois = $aujourdhui->format('m');
            $jour = $aujourdhui->format('d');
            $minute = $aujourdhui->format('i');
            $seconde = $aujourdhui->format('s');
            $heure = $aujourdhui->format('H');
            $numero = $typeDocument.$idVille.$idAgence.$annee.$mois.$jour.$minute.$seconde.$heure;

            $compteur = 1;
            $numeroOriginal = $numero;
            while (SortieStock::where('numero', $numero)->exists()) {
                $seconde = str_pad((intval($seconde) + $compteur) % 60, 2, '0', STR_PAD_LEFT);
                $numero = $typeDocument.$idVille.$idAgence.$annee.$mois.$jour.$minute.$seconde.$heure;
                $compteur++;
                if ($compteur > 60) {
                    $numero = $numeroOriginal.str_pad($compteur, 2, '0', STR_PAD_LEFT);
                    break;
                }
            }

            return response()->json([
                'numero' => $numero,
                'details' => [
                    'type_document' => $typeDocument,
                    'id_ville' => $idVille,
                    'id_agence' => $idAgence,
                    'annee' => $annee,
                    'mois' => $mois,
                    'jour' => $jour,
                    'minute' => $minute,
                    'seconde' => $seconde,
                    'heure' => $heure,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du numéro: '.$e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        // Créer une instance temporaire pour obtenir les règles de validation
        $sortie = new SortieStock;
        $sortie->motif = $request->motif;

        $data = $request->validate($sortie->getValidationRules());

        // Remplir le champ cree_par avec l'utilisateur connecté
        $data['cree_par'] = Auth::id();

        $sortie = SortieStock::create($data);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $sortie->validateMotifSpecificFields();
        if (! empty($validationErrors)) {
            $sortie->delete(); // Supprimer la sortie créée

            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors,
            ], 422);
        }

        foreach ($data['lignes'] as $ligne) {
            $ligne['sortie_stock_id'] = $sortie->id;
            $ligne['sortie_stock_uuid'] = $sortie->uuid;
            $ligne['article_uuid'] = $ligne['article_uuid']
                ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne['article_id'] ?? null);
            LigneSortieStock::create($ligne);

            // NE PAS déduire le stock automatiquement - attendre la validation
        }

        return $sortie->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,uuid,name', 'modificateurUtilisateur:id,uuid,name']);
    }

    public function update(Request $request, SortieStock $sortie_stock)
    {
        // Empêcher la modification des sorties validées ou rejetées
        if (! $sortie_stock->estEnAttente()) {
            return response()->json([
                'message' => 'Impossible de modifier une sortie déjà validée ou rejetée',
            ], 403);
        }

        // Empêcher la modification des sorties avec le motif "vente directe"
        if (strtolower($sortie_stock->motif) === 'vente directe') {
            return response()->json([
                'message' => 'Les sorties avec le motif "vente directe" ne peuvent pas être modifiées.',
            ], 403);
        }

        // Si la sortie était validée, remettre le stock
        if ($sortie_stock->estValidee()) {
            foreach ($sortie_stock->lignes as $ligne) {
                $article = Article::find($ligne->article_id);
                $nouveauStock = $article->stock_actuel + $ligne->quantite;
                $article->update(['stock_actuel' => $nouveauStock]);

                // Remettre le stock dans la table stocks_par_agence
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                    ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $sortie_stock->entrepot_id))
                    ->first();

                if ($stockParEntrepot) {
                    $stockParEntrepot->ajouterStock($ligne->quantite);
                }
            }
        }

        // Mettre à jour le motif pour obtenir les bonnes règles de validation
        $sortie_stock->motif = $request->motif;
        $data = $request->validate($sortie_stock->getValidationRules());

        // Remplir le champ modifie_par avec l'utilisateur connecté
        $data['modifie_par'] = Auth::id();

        $sortie_stock->update($data);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $sortie_stock->validateMotifSpecificFields();
        if (! empty($validationErrors)) {
            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors,
            ], 422);
        }

        $sortie_stock->lignes()->delete();

        foreach ($data['lignes'] as $ligne) {
            $ligne['sortie_stock_id'] = $sortie_stock->id;
            $ligne['sortie_stock_uuid'] = $sortie_stock->uuid;
            $ligne['article_uuid'] = $ligne['article_uuid']
                ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne['article_id'] ?? null);
            LigneSortieStock::create($ligne);

            // NE PAS déduire le stock automatiquement - attendre la validation
        }

        return $sortie_stock->load([
            'lignes.article',
            'entrepot',
            'entrepotDestination',
            'valideur',
            'createurUtilisateur:id,uuid,name',
            'modificateurUtilisateur:id,uuid,name',
            'suppresseurUtilisateur:id,uuid,name',
        ]);
    }

    public function destroy(SortieStock $sortie_stock)
    {
        // Empêcher la suppression des sorties validées
        if ($sortie_stock->estValidee()) {
            return response()->json([
                'message' => 'Impossible de supprimer une sortie déjà validée',
            ], 403);
        }

        // Empêcher la suppression des sorties avec le motif "vente directe"
        if (strtolower($sortie_stock->motif) === 'vente directe') {
            return response()->json([
                'message' => 'Les sorties avec le motif "vente directe" ne peuvent pas être supprimées.',
            ], 403);
        }

        // Si la sortie était validée, remettre le stock
        if ($sortie_stock->estValidee()) {
            foreach ($sortie_stock->lignes as $ligne) {
                $article = Article::find($ligne->article_id);
                $nouveauStock = $article->stock_actuel + $ligne->quantite;
                $article->update(['stock_actuel' => $nouveauStock]);

                // Remettre le stock dans la table stocks_par_agence
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                    ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $sortie_stock->entrepot_id))
                    ->first();

                if ($stockParEntrepot) {
                    $stockParEntrepot->ajouterStock($ligne->quantite);
                }
            }
        }

        // Remplir les champs d'audit avant la suppression
        $sortie_stock->supprime_par = Auth::id();
        $sortie_stock->supprime_le = now();
        $sortie_stock->save();

        $sortie_stock->delete();

        return response()->json(['message' => 'Sortie supprimée avec succès']);
    }

    // Nouvelle méthode pour obtenir les options de motifs
    public function getMotifOptions(): JsonResponse
    {
        $options = [
            'motifs' => SortieStock::MOTIFS,
            'field_options' => [
                'Vente commerciale' => [
                    'mode_livraison' => ['Transporteur', 'Livraison directe', 'Point relais', 'Retrait magasin'],
                ],
                'Livraison Client' => [
                    'mode_livraison' => ['Transporteur', 'Livraison directe', 'Point relais', 'Retrait magasin'],
                ],
                'Retour fournisseur' => [
                    'motif_retour_fournisseur' => ['Produit défectueux', 'Erreur de commande', 'Non conforme', 'Périmé', 'Surcharge de stock', 'Autre'],
                    'etat_produit' => ['Bon état', 'Légèrement endommagé', 'Très endommagé', 'Inutilisable'],
                ],
                'Transfert' => [
                    'motif_transfert' => ['Réapprovisionnement', 'Équilibrage des stocks', 'Fermeture d\'entrepôt', 'Optimisation logistique'],
                ],
                'Approvisionnement' => [
                    'type_approvisionnement' => ['Agence', 'Dépôt principal'],
                ],
                'Sortie pour usage interne' => [
                    'type_usage' => ['Maintenance', 'Production', 'Administration', 'Sécurité', 'Nettoyage', 'Autre'],
                ],
                'Correction' => [
                    'type_correction' => ['Erreur de saisie', 'Inventaire physique', 'Produit défectueux', 'Péremption', 'Vol/Dégradation'],
                ],
                'Dépréciation' => [
                    'type_correction' => ['Produit défectueux', 'Péremption', 'Casse', 'Obsolescence', 'Autre'],
                ],
                'Vente Direct' => [
                    'mode_paiement' => ['Espèces', 'Carte bancaire', 'Chèque', 'Virement'],
                ],
            ],
            'field_labels' => [
                'Vente commerciale' => [
                    'client' => 'Client',
                    'numero_commande' => 'Numéro de commande',
                    'date_commande' => 'Date de commande',
                    'mode_livraison' => 'Mode de livraison',
                ],
                'Livraison Client' => [
                    'client' => 'Client',
                    'numero_commande' => 'Numéro de commande',
                    'date_commande' => 'Date de commande',
                    'mode_livraison' => 'Mode de livraison',
                ],
                'Retour fournisseur' => [
                    'fournisseur' => 'Fournisseur',
                    'numero_bon_retour' => 'Numéro de bon de retour',
                    'motif_retour_fournisseur' => 'Motif du retour',
                    'etat_produit' => 'État du produit',
                    'date_constat' => 'Date de constat',
                ],
                'Échantillon ou promotion' => [
                    'beneficiaire' => 'Bénéficiaire',
                    'responsable_service' => 'Responsable',
                    'justification' => 'Justification',
                ],
                'Don commercial' => [
                    'beneficiaire' => 'Bénéficiaire',
                    'responsable_service' => 'Responsable',
                    'justification' => 'Justification',
                ],
                'Transfert' => [
                    'entrepot_destination' => 'Entrepôt de destination',
                    'responsable_transfert' => 'Responsable du transfert',
                    'date_transfert' => 'Date de transfert',
                    'motif_transfert' => 'Motif du transfert',
                ],
                'Approvisionnement' => [
                    'entrepot_source' => 'Dépôt d\'origine',
                    'entrepot_source_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', 'Dépôt d\'origine'),
                    'entrepot_destination' => 'Agence de destination',
                    'type_approvisionnement' => 'Type d\'approvisionnement',
                    'responsable_approvisionnement' => 'Responsable',
                    'date_approvisionnement' => 'Date d\'approvisionnement',
                    'justification_approvisionnement' => 'Justification',
                ],
                'Sortie pour usage interne' => [
                    'service_demandeur' => 'Service demandeur',
                    'responsable_service' => 'Responsable du service',
                    'type_usage' => 'Type d\'usage',
                    'justification' => 'Justification',
                ],
                'Correction' => [
                    'type_correction' => 'Type de correction',
                    'responsable_correction' => 'Responsable de la correction',
                    'date_constat' => 'Date de constat',
                    'commentaire_correction' => 'Commentaire',
                ],
                'Dépréciation' => [
                    'type_correction' => 'Type de dépréciation',
                    'responsable_correction' => 'Responsable de la constatation',
                    'date_constat' => 'Date de constat',
                    'commentaire_correction' => 'Commentaire',
                ],
                'Erreur de Comptage' => [
                    'stock_theorique' => 'Stock théorique',
                    'stock_physique' => 'Stock physique',
                    'responsable_comptage' => 'Responsable du comptage',
                    'date_comptage' => 'Date du comptage',
                    'commentaire' => 'Commentaire',
                ],
                'Vente Direct' => [
                    'client' => 'Client',
                    'numero_facture' => 'Numéro de facture',
                    'date_facture' => 'Date de facture',
                    'mode_paiement' => 'Mode de paiement',
                ],
            ],
        ];

        return response()->json($options);
    }

    // Méthode pour valider une sortie
    public function valider(SortieStock $sortie_stock)
    {
        // Vérifier que la sortie est en attente
        if (! $sortie_stock->estEnAttente()) {
            return response()->json([
                'error' => 'Cette sortie ne peut pas être validée car elle n\'est pas en attente',
            ], 400);
        }

        // Vérifier le stock disponible
        foreach ($sortie_stock->lignes as $ligne) {
            $article = $ligne->article;
            if ($article->stock_actuel < $ligne->quantite) {
                return response()->json([
                    'error' => "Stock insuffisant pour l'article {$article->nom}. Stock disponible: {$article->stock_actuel}, Quantité demandée: {$ligne->quantite}",
                ], 400);
            }
        }

        // Valider la sortie
        $sortie_stock->valider();

        return response()->json([
            'message' => 'Sortie validée avec succès',
            'sortie' => $sortie_stock->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,uuid,name', 'modificateurUtilisateur:id,uuid,name']),
        ]);
    }

    // Méthode pour rejeter une sortie
    public function rejeter(Request $request, SortieStock $sortie_stock)
    {
        // Vérifier que la sortie est en attente
        if (! $sortie_stock->estEnAttente()) {
            return response()->json([
                'error' => 'Cette sortie ne peut pas être rejetée car elle n\'est pas en attente',
            ], 400);
        }

        // Valider le motif de rejet
        $request->validate([
            'motif_rejet' => 'required|string|max:500',
        ]);

        // Rejeter la sortie
        $sortie_stock->rejeter($request->motif_rejet);

        return response()->json([
            'message' => 'Sortie rejetée avec succès',
            'sortie' => $sortie_stock->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,uuid,name', 'modificateurUtilisateur:id,uuid,name']),
        ]);
    }

    /**
     * Exporter les sorties de stock en différents formats
     */
    public function export(Request $request, $format)
    {
        if ($request->filled('article_uuid') && ! $request->filled('article_id')) {
            $request->merge(['article_id' => \App\Services\UuidForeignKeyResolver::value($request, 'article', 'articles')]);
        }
        if ($request->filled('categorie_uuid') && ! $request->filled('categorie_id')) {
            $request->merge(['categorie_id' => \App\Services\UuidForeignKeyResolver::value($request, 'categorie', 'categorie_articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = SortieStock::with([
                'lignes.article.categorie',
                'entrepot',
                'entrepotDestination',
                'valideur',
                'createurUtilisateur:id,uuid,name',
                'modificateurUtilisateur:id,uuid,name',
                'suppresseurUtilisateur:id,uuid,name',
            ])
                ->where('statut', '!=', 'rejetee')
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Appliquer les filtres
            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            // Filtre par entrepôt
            if ($request->has('entrepot_id') && $request->entrepot_id) {
                $user = auth()->user();
                if ($user && $user->canViewAllAgencies()) {
                    $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                } else {
                    // Le filtre automatique par agence est déjà appliqué, on ajoute juste une vérification
                    $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                }
            }

            // Filtre par motif
            if ($request->has('motif') && $request->motif) {
                $query->where('motif', $request->motif);
            }

            // Filtre par catégorie (via les lignes)
            if ($request->has('categorie_id') && $request->categorie_id) {
                $query->whereHas('lignes.article', function ($q) use ($request) {
                    $q->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::keyValue('categorie_articles', $request->categorie_id));
                });
            }

            // Filtre par article (via les lignes)
            if ($request->has('article_id') && $request->article_id) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->article_id));
                });
            }

            // Filtre par date début
            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_sortie', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_sortie', '<=', $request->date_fin);
            }

            // Filtre par recherche (n° bon, motif, article)
            if ($request->has('recherche') && $request->recherche) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('numero', 'LIKE', '%'.$recherche.'%')
                        ->orWhere('motif', 'LIKE', '%'.$recherche.'%')
                        ->orWhereHas('lignes.article', function ($q2) use ($recherche) {
                            $q2->where('nom', 'LIKE', '%'.$recherche.'%');
                        });
                });
            }

            // Filtre par quantité min/max (via les lignes)
            if ($request->has('qte_min') && $request->qte_min) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('quantite', '>=', $request->qte_min);
                });
            }
            if ($request->has('qte_max') && $request->qte_max) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('quantite', '<=', $request->qte_max);
                });
            }

            // Filtre par client (le champ client est un string dans sorties_stock)
            if ($request->has('client') && $request->client) {
                // Si c'est un ID numérique, chercher le nom du client
                if (is_numeric($request->client)) {
                    $client = \App\Models\Client::find($request->client);
                    if ($client) {
                        $query->where('client', $client->nom);
                    }
                } else {
                    // Sinon, chercher directement par nom
                    $query->where('client', 'LIKE', '%'.$request->client.'%');
                }
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_sortie');
            $sortDirection = $request->get('sort_direction', 'desc');

            // Mapping des champs de tri
            $sortMapping = [
                'numero' => 'numero',
                'date_sortie' => 'date_sortie',
                'motif' => 'motif',
                'statut' => 'statut',
            ];

            // Pour les champs calculés (quantite), on triera après récupération
            $needsCollectionSort = in_array($sortBy, ['quantite']);

            if ($needsCollectionSort) {
                // Trier par date_sortie d'abord pour avoir un ordre cohérent
                $query->orderBy('date_sortie', 'desc');
            } else {
                $sortField = $sortMapping[$sortBy] ?? 'date_sortie';
                $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
            }

            $sorties = $query->get();

            // Trier la collection pour les champs calculés
            if ($needsCollectionSort) {
                $sorties = $sorties->sort(function ($a, $b) use ($sortBy, $sortDirection) {
                    $aValue = 0;
                    $bValue = 0;

                    if ($sortBy === 'quantite') {
                        // Calculer la quantité totale de toutes les lignes
                        $aValue = $a->lignes->sum('quantite') ?? 0;
                        $bValue = $b->lignes->sum('quantite') ?? 0;
                    }

                    if ($sortDirection === 'asc') {
                        return $aValue <=> $bValue;
                    } else {
                        return $bValue <=> $aValue;
                    }
                })->values();
            }

            // Calculer les statistiques
            $stats = [
                'total' => $sorties->count(),
                'validees' => $sorties->where('statut', 'validee')->count(),
                'en_attente' => $sorties->where('statut', 'en_attente')->count(),
                'rejetees' => $sorties->where('statut', 'rejetee')->count(),
                'total_lignes' => $sorties->sum(function ($sortie) {
                    return $sortie->lignes ? $sortie->lignes->count() : 0;
                }),
            ];

            if ($format === 'pdf') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des sorties de stock ($format)",
                    properties: [
                        'format' => $format,
                        'total_sorties' => $sorties->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                // Récupérer les informations de la société depuis la base de données
                $entreprise = \App\Models\ParametreSociete::first();

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sorties-stock', [
                    'sorties' => $sorties,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument,
                ]);

                // Configuration du PDF - Orientation portrait pour plus de hauteur
                $pdf->setPaper('a4', 'portrait');

                $filename = 'sorties_stock_'.$codeDocument.'.pdf';

                return $pdf->download($filename);
            }

            // Pour les autres formats (CSV, TXT), on peut les implémenter plus tard
            return response()->json([
                'error' => 'Format non supporté',
                'formats_disponibles' => ['pdf'],
            ], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export sorties de stock: '.$e->getMessage());

            return response()->json([
                'error' => 'Erreur lors de l\'export',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les entrepôts qui ont du stock dans stocks_par_agence
     */
    public function getEntrepotsAvecStock(): JsonResponse
    {
        try {
            $query = Agence::query();

            $hasUuid = Schema::hasColumn('stocks_par_agence', 'entrepot_uuid');
            $hasId = Schema::hasColumn('stocks_par_agence', 'entrepot_id');

            $entrepotUuids = $hasUuid
                ? StockParEntrepot::where('stock_actuel', '>', 0)->whereNotNull('entrepot_uuid')->distinct()->pluck('entrepot_uuid')->filter()->values()
                : collect();
            $entrepotIds = $hasId
                ? StockParEntrepot::where('stock_actuel', '>', 0)->whereNotNull('entrepot_id')->distinct()->pluck('entrepot_id')->filter()->values()
                : collect();

            $query->where(function ($q) use ($entrepotUuids, $entrepotIds) {
                $applied = false;

                if ($entrepotUuids->isNotEmpty() && Schema::hasColumn('agences', 'uuid')) {
                    $q->whereIn('uuid', $entrepotUuids);
                    $applied = true;
                }

                if ($entrepotIds->isNotEmpty()) {
                    $applied ? $q->orWhereIn('id', $entrepotIds) : $q->whereIn('id', $entrepotIds);
                    $applied = true;
                }

                if (! $applied) {
                    $q->whereRaw('1 = 0');
                }
            });

            $entrepots = $query->orderBy('libelle')->get(['id', 'libelle', 'identifiant', 'type_agence', 'ville']);

            return response()->json($entrepots);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des entrepôts avec stock',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les articles d'un entrepôt avec leur quantité disponible
     */
    public function getArticlesParEntrepot($entrepotId): JsonResponse
    {
        try {
            $entrepotUuid = \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotId);
            $hasUuid = Schema::hasColumn('stocks_par_agence', 'entrepot_uuid');
            $hasId = Schema::hasColumn('stocks_par_agence', 'entrepot_id');

            // Récupérer les stocks de l'entrepôt avec les articles
            $stocksQuery = StockParEntrepot::with(['article.categorie'])->where('stock_actuel', '>', 0);
            $stocksQuery->where(function ($q) use ($entrepotUuid, $entrepotId, $hasUuid, $hasId) {
                $applied = false;
                if ($hasUuid && $entrepotUuid) {
                    $q->where('entrepot_uuid', $entrepotUuid);
                    $applied = true;
                }
                if ($hasId && $entrepotId) {
                    $applied ? $q->orWhere('entrepot_id', $entrepotId) : $q->where('entrepot_id', $entrepotId);
                    $applied = true;
                }
                if (! $applied) {
                    $q->whereRaw('1 = 0');
                }
            });

            $stocks = $stocksQuery->get()
                ->map(function ($stock) {
                    $article = $stock->article;

                    return [
                        'id' => $article->id,
                        'code' => $article->code,
                        'nom' => $article->nom,
                        'designation' => $article->designation ?? $article->nom,
                        'categorie' => $article->categorie ? [
                            'id' => $article->categorie->id,
                            'libelle' => $article->categorie->libelle,
                            'conditionnement' => $article->categorie->conditionnement ?? null,
                        ] : null,
                        'unite' => $article->unite ?? 'unité',
                        'conditionnement' => $article->conditionnement ?? null,
                        'conditionnement_nom' => $article->conditionnement_nom ?? $article->conditionnement ?? null,
                        'conditionnement_libelle' => $article->conditionnement_libelle ?? $article->conditionnement ?? null,
                        'conditionnement_multiplicateur' => $article->conditionnement_multiplicateur ?? 1,
                        'sous_conditionnement_nom' => $article->sous_conditionnement_nom ?? null,
                        'sous_conditionnement_libelle' => $article->sous_conditionnement_libelle ?? null,
                        'sous_conditionnement_multiplicateur' => $article->sous_conditionnement_multiplicateur ?? null,
                        'stock_disponible' => (float) $stock->stock_actuel,
                        'stock_min' => $stock->stock_min,
                        'stock_max' => $stock->stock_max,
                        'seuil_alerte' => $stock->seuil_alerte,
                    ];
                })
                ->sortBy('nom')
                ->values();

            return response()->json($stocks);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des articles de l\'entrepôt',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer le PDF d'une sortie de stock individuelle
     */
    public function pdf($id)
    {
        try {
            $sortie = SortieStock::with([
                'lignes.article.categorie',
                'entrepot',
                'entrepotDestination',
                'valideur',
            ])->findOrFail($id);

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Afficher le numéro métier du bon dans l'en-tête du document.
            $codeDocument = $sortie->numero;

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sortie-detail', [
                'sortie' => $sortie,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'sortie_'.$sortie->numero.'_'.now()->format('Y-m-d').'.pdf';

            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::warning('Sortie de stock introuvable pour génération PDF', [
                'id' => $id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            return response()->json([
                'error' => 'Sortie de stock introuvable',
                'message' => 'La sortie de stock demandée n\'existe pas ou a été supprimée.',
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la génération du PDF sortie de stock', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            $message = 'Une erreur est survenue lors de la génération du PDF.';
            if (config('app.debug')) {
                $message .= ' Détails: '.$e->getMessage();
            }

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $message,
            ], 500);
        }
    }
}
