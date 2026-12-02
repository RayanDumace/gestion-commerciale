<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EntreeStock extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'entrees_stock';

    protected $fillable = [
        'numero',
        'reference_evenement',
        'tache_id',
        'tache_uuid',
        'date_entree',
        'motif',
        'document_source',
        'entrepot_id',
        'commentaire',
        'statut',
        'valide_par',
        'date_validation',
        'motif_rejet',
        // Champs spécifiques pour Achat Fournisseur
        'fournisseur',
        'numero_facture_fournisseur',
        'date_facture_fournisseur',
        'conditions_paiement',
        // Champs spécifiques pour Retour Client
        'client',
        'numero_facture_client',
        'date_facture_client',
        'motif_retour',
        'etat_produit',
        'remise_stock_possible',
        // Champs spécifiques pour Correction d'Inventaire
        'type_correction',
        'stock_theorique',
        'stock_physique',
        'responsable_inventaire',
        'date_inventaire',
        // Champs spécifiques pour Transfert
        'entrepot_source',
        'responsable_transfert',
        'date_transfert',
        'motif_transfert',
        // Nouveaux champs pour les nouveaux motifs
        'type_document',
        'type_approvisionnement',
        'agence_origine',
        'agence_destination',
        'responsable_approvisionnement',
        'agence_source',
        'numero_facture',
        'date_facture',
        'quantite_retournee',
        'prix_unitaire_retour',
        'detail_motif',
        'type_entree',
        'source_autre',
        // Champs d'audit
        'cree_par',
        'modifie_par',
        'supprime_par',
        'supprime_le',

        'valide_par_uuid',
        'agence_origine_uuid',
        'entrepot_source_uuid',
        'entrepot_uuid',
        'agence_destination_uuid',
        'agence_source_uuid',
        'cree_par_uuid',
        'modifie_par_uuid',
        'supprime_par_uuid', ];

    protected $casts = [
        'date_entree' => 'date',
        'date_validation' => 'datetime',
        'supprime_le' => 'datetime',
        'date_facture_fournisseur' => 'date',
        'date_facture_client' => 'date',
        'date_inventaire' => 'date',
        'date_transfert' => 'date',
        'date_facture' => 'date',
        'stock_theorique' => 'decimal:2',
        'stock_physique' => 'decimal:2',
        'remise_stock_possible' => 'string',
        'quantite_retournee' => 'decimal:2',
        'prix_unitaire_retour' => 'decimal:2',
    ];

    protected $appends = ['motif_specific_info'];

    /**
     * Liste canonique des motifs d'entrée acceptés.
     *
     * @var list<string>
     */
    public const MOTIFS = [
        'Achat Fournisseur',
        'Retour Client',
        'Retour de Marchandise',
        'Correction d\'Inventaire',
        'Erreur de Comptage',
        'Approvisionnement',
        'Transfert Interne',
        'Autre',
    ];

    public function lignes()
    {
        return $this->syncHasMany(LigneEntreeStock::class, 'entree_stock_uuid', 'entree_stock_id');
    }

    public function entrepot()
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function valideur()
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    public function createurUtilisateur()
    {
        return $this->syncBelongsTo(User::class, 'cree_par_uuid', 'cree_par');
    }

    public function modificateurUtilisateur()
    {
        return $this->syncBelongsTo(User::class, 'modifie_par_uuid', 'modifie_par');
    }

    public function suppresseurUtilisateur()
    {
        return $this->syncBelongsTo(User::class, 'supprime_par_uuid', 'supprime_par');
    }

    // Scopes pour filtrer par statut
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeValidees($query)
    {
        return $query->where('statut', 'validee');
    }

    public function scopeRejetees($query)
    {
        return $query->where('statut', 'rejetee');
    }

    // Méthodes pour la validation
    public function valider($userId = null)
    {
        $this->update([
            'statut' => 'validee',
            'valide_par' => $userId ?? Auth::id(),

            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),
            'date_validation' => now(),
        ]);

        // Gestion spéciale pour les transferts internes
        if ($this->motif === 'Transfert Interne') {
            $this->traiterTransfertInterne($userId);
        } elseif ($this->motif === 'Approvisionnement') {
            $this->traiterApprovisionnement($userId);
        } elseif (strpos($this->motif, 'Transfert -') === 0) {
            // Gestion des transferts créés depuis une sortie de stock
            // L'agence source a déjà été débitée lors de la validation de la sortie
            // Ici, on crédite uniquement l'agence de destination
            $this->traiterReceptionTransfert($userId);
        } else {
            // Mettre à jour le stock selon le motif
            foreach ($this->lignes as $ligne) {
                $article = $ligne->article;

                // Debug pour voir les données de chaque ligne
                Log::info('Validation ligne:', [
                    'ligne_id' => $ligne->id,
                    'article_id' => $ligne->article_id,
                    'quantite' => $ligne->quantite,
                    'ligne_entrepot_id' => $ligne->entrepot_id,
                    'entree_entrepot_id' => $this->entrepot_id,
                    'entrepot_id_utilise' => $ligne->entrepot_id ?? $this->entrepot_id,
                ]);

                // Pour tous les motifs : augmenter le stock dans la table articles
                $nouveauStockArticle = $article->stock_actuel + $ligne->quantite;
                $article->update(['stock_actuel' => $nouveauStockArticle]);

                // Mettre à jour le stock dans la table stocks_par_agence
                // Utiliser l'entrepot_id de la ligne si disponible, sinon celui de l'entrée
                $entrepotId = $ligne->entrepot_id ?? $this->entrepot_id;

                $stockParEntrepot = \App\Models\StockParEntrepot::firstOrCreate(
                    \App\Models\StockParEntrepot::identityAttributes($article->id, $entrepotId),
                    [
                        'stock_actuel' => 0,
                        'stock_min' => $article->stock_min,
                        'stock_max' => $article->stock_max,
                        'seuil_alerte' => $article->seuil_alerte,
                    ]
                );
                $stockParEntrepot->ajouterStock($ligne->quantite);

                // Seulement pour l'approvisionnement : déduire de la table production
                if ($this->motif === 'Approvisionnement') {
                    // Vérifier si une production_id est associée à cette ligne
                    if (isset($ligne->production_id) && $ligne->production_id) {
                        $production = \App\Models\Production::find($ligne->production_id);
                        if ($production) {
                            // Vérifier que la quantité disponible est suffisante
                            if ($production->stock_actuel >= $ligne->quantite) {
                                // Déduire la quantité de la production
                                $nouvelleQuantite = $production->stock_actuel - $ligne->quantite;
                                $production->update(['stock_actuel' => $nouvelleQuantite]);

                                Log::info('Quantité déduite de la production:', [
                                    'production_id' => $production->id,
                                    'quantite_deduite' => $ligne->quantite,
                                    'nouvelle_quantite' => $nouvelleQuantite,
                                ]);
                            } else {
                                Log::warning('Quantité insuffisante dans la production:', [
                                    'production_id' => $production->id,
                                    'quantite_disponible' => $production->stock_actuel,
                                    'quantite_demandee' => $ligne->quantite,
                                ]);
                            }
                        }
                    }

                    // Ancienne logique pour MP/Marchandise (à conserver pour compatibilité)
                    if ($article->matiere_premiere_id) {
                        // C'est une matière première
                        $matierePremiere = \App\Models\MatierePremiere::find($article->matiere_premiere_id);
                        if ($matierePremiere) {
                            $nouveauStockMP = max(0, $matierePremiere->stock_actuel - $ligne->quantite);
                            $matierePremiere->update(['stock_actuel' => $nouveauStockMP]);
                        }
                    } elseif ($article->marchandise_id) {
                        // C'est une marchandise
                        $marchandise = \App\Models\Marchandise::find($article->marchandise_id);
                        if ($marchandise) {
                            $nouveauStockMarchandise = max(0, $marchandise->stock_actuel - $ligne->quantite);
                            $marchandise->update(['stock_actuel' => $nouveauStockMarchandise]);
                        }
                    }
                }
                // Pour Achat Fournisseur, Retour Client, Correction d'Inventaire :
                // pas de déduction dans d'autres tables, seulement l'ajout dans articles
            }
        }
    }

    // Méthode pour traiter un transfert interne
    // Cette méthode est appelée lors de la validation de l'entrée avec motif "Transfert Interne"
    // Elle crée la sortie validée (qui débite la source) et crédite uniquement la destination
    private function traiterTransfertInterne($userId = null)
    {
        Log::info('Traitement du transfert interne', [
            'entree_id' => $this->id,
            'agence_origine' => $this->agence_origine,
            'agence_destination' => $this->agence_destination,
            'entrepot_id' => $this->entrepot_id,
        ]);

        // 1. Créer la sortie de stock dans l'agence source et la valider (débit source)
        $sortieStock = \App\Models\SortieStock::create([
            'numero' => $this->genererNumeroSortieTransfert($this->numero),
            'date_sortie' => $this->date_entree, // Même date que l'entrée
            'motif' => 'Transfert',
            'entrepot_id' => $this->agence_origine, // Agence source
            'entrepot_destination' => $this->agence_destination, // Agence destination
            'responsable_transfert' => $this->responsable_transfert,
            'date_transfert' => $this->date_transfert,
            'motif_transfert' => 'Transfert Interne',
            'statut' => 'validee', // Automatiquement validée
            'valide_par' => $userId ?? Auth::id(),
            'date_validation' => now(),
        ]);

        // 2. Créer les lignes de sortie pour chaque ligne d'entrée
        foreach ($this->lignes as $ligneEntree) {
            \App\Models\LigneSortieStock::create([
                'sortie_stock_id' => $sortieStock->id,

                'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortieStock->id),

                'article_id' => $ligneEntree->article_id,

                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneEntree->article_id),

                'quantite' => $ligneEntree->quantite,
                'unite' => $ligneEntree->unite,
                'entrepot_id' => $this->agence_origine,

                'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine),
                // Agence source
            ]);
        }

        // 3. Débiter le stock dans l'agence source (via la méthode traiterTransfert de SortieStock)
        // Mais comme la sortie est créée directement validée, on doit appeler manuellement la logique de débit
        // Pour éviter la création d'une autre entrée, on ne passe pas par valider() mais on fait le débit directement
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            // Le stock global de l'article reste inchangé (transfert interne)
            // Pas de modification de $article->stock_actuel

            // Diminuer le stock dans l'agence source
            $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine))
                ->first();

            if ($stockParEntrepotSource) {
                $stockParEntrepotSource->retirerStock($ligne->quantite);
                Log::info('Stock diminué dans l\'agence source', [
                    'article_id' => $article->id,
                    'agence_source' => $this->agence_origine,
                    'quantite_retiree' => $ligne->quantite,
                    'nouveau_stock' => $stockParEntrepotSource->stock_actuel,
                ]);
            } else {
                // Créer un enregistrement avec stock négatif si nécessaire
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $this->agence_origine,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine),

                    'stock_actuel' => -$ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
                Log::info('Stock négatif créé dans l\'agence source', [
                    'article_id' => $article->id,
                    'agence_source' => $this->agence_origine,
                    'stock_negatif' => -$ligne->quantite,
                ]);
            }
        }

        // 4. Créditer uniquement l'agence de destination (réception validée)
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            // Augmenter le stock dans l'agence destination
            $stockParEntrepotDest = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_destination))
                ->first();

            if ($stockParEntrepotDest) {
                $stockParEntrepotDest->ajouterStock($ligne->quantite);
                Log::info('Stock crédité dans l\'agence destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->agence_destination,
                    'quantite_ajoutee' => $ligne->quantite,
                    'nouveau_stock' => $stockParEntrepotDest->stock_actuel,
                ]);
            } else {
                // Créer un enregistrement pour l'agence destination
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $this->agence_destination,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_destination),

                    'stock_actuel' => $ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
                Log::info('Stock créé dans l\'agence destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->agence_destination,
                    'stock_initial' => $ligne->quantite,
                ]);
            }
        }

        Log::info('Transfert interne traité avec succès', [
            'entree_id' => $this->id,
            'sortie_id' => $sortieStock->id,
            'agence_source' => $this->agence_origine,
            'agence_destination' => $this->agence_destination,
        ]);
    }

    // Méthode pour traiter la réception d'un transfert
    // Cette méthode est appelée lors de la validation de l'entrée de transfert
    // L'agence source a déjà été débitée lors de la validation de la sortie
    // Ici, on crédite uniquement l'agence de destination
    private function traiterReceptionTransfert($userId = null)
    {
        Log::info('Traitement de la réception du transfert', [
            'entree_id' => $this->id,
            'entrepot_source' => $this->entrepot_source,
            'entrepot_destination' => $this->entrepot_id,
            'motif' => $this->motif,
        ]);

        // Pour chaque ligne, créditer uniquement l'agence de destination
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            // Le stock global de l'article reste inchangé (transfert interne)
            // Pas de modification de $article->stock_actuel

            // Créditer uniquement l'agence de destination
            $stockParEntrepotDest = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id))
                ->first();

            if ($stockParEntrepotDest) {
                $stockParEntrepotDest->ajouterStock($ligne->quantite);
                Log::info('Stock crédité dans l\'agence de destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->entrepot_id,
                    'quantite_ajoutee' => $ligne->quantite,
                    'nouveau_stock' => $stockParEntrepotDest->stock_actuel,
                ]);
            } else {
                // Créer un enregistrement pour l'agence de destination
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $this->entrepot_id,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id),

                    'stock_actuel' => $ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
                Log::info('Stock créé dans l\'agence de destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->entrepot_id,
                    'stock_initial' => $ligne->quantite,
                ]);
            }
        }

        Log::info('Réception du transfert traitée avec succès', [
            'entree_id' => $this->id,
            'agence_source' => $this->entrepot_source,
            'agence_destination' => $this->entrepot_id,
        ]);
    }

    // Méthode pour générer le numéro de sortie de transfert
    private function genererNumeroSortieTransfert($numeroEntree)
    {
        // Utiliser exactement le même numéro que l'entrée
        // Les transactions liées auront le même numéro
        return $numeroEntree;
    }

    // Méthode pour traiter un approvisionnement (sortie du dépôt + entrée en agence)
    private function traiterApprovisionnement($userId = null)
    {
        Log::info('Traitement de l\'approvisionnement', [
            'entree_id' => $this->id,
            'agence_origine' => $this->agence_origine,
            'agence_destination' => $this->agence_destination,
            'entrepot_id' => $this->entrepot_id,
        ]);

        // 1. Créer la sortie de stock dans le dépôt d'origine
        $sortieStock = \App\Models\SortieStock::create([
            'numero' => $this->genererNumeroSortieApprovisionnement($this->numero),
            'date_sortie' => $this->date_entree, // Même date que l'entrée,
            'motif' => 'Approvisionnement',
            'entrepot_id' => $this->agence_origine,

            'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine), // Dépôt d'origine,
            'entrepot_destination' => $this->agence_destination,

            'entrepot_destination_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_destination),
            // Agence destination,
            'responsable_transfert' => $this->responsable_approvisionnement,
            'date_transfert' => now(),
            'motif_transfert' => 'Approvisionnement',
            'statut' => 'validee', // Automatiquement validée,
            'valide_par' => $userId ?? Auth::id(),

            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),

            'date_validation' => now(),
        ]);

        // 2. Créer les lignes de sortie pour chaque ligne d'entrée
        foreach ($this->lignes as $ligneEntree) {
            \App\Models\LigneSortieStock::create([
                'sortie_stock_id' => $sortieStock->id,
                'article_id' => $ligneEntree->article_id,
                'quantite' => $ligneEntree->quantite,
                'unite' => $ligneEntree->unite,
                'entrepot_id' => $this->agence_origine, // Dépôt d'origine
            ]);
        }

        // 3. Mettre à jour les stocks
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            // Le stock global de l'article reste inchangé (transfert interne)
            // Pas de modification de $article->stock_actuel

            // Diminuer le stock dans le dépôt d'origine
            $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine))
                ->first();

            if ($stockParEntrepotSource) {
                $stockParEntrepotSource->retirerStock($ligne->quantite);
                Log::info('Stock diminué dans le dépôt d\'origine', [
                    'article_id' => $article->id,
                    'depot_origine' => $this->agence_origine,
                    'quantite_retiree' => $ligne->quantite,
                    'nouveau_stock' => $stockParEntrepotSource->stock_actuel,
                ]);
            } else {
                // Créer un enregistrement avec stock négatif si nécessaire
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $this->agence_origine,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_origine),

                    'stock_actuel' => -$ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
                Log::info('Stock négatif créé dans le dépôt d\'origine', [
                    'article_id' => $article->id,
                    'depot_origine' => $this->agence_origine,
                    'stock_negatif' => -$ligne->quantite,
                ]);
            }

            // Augmenter le stock dans l'agence de destination
            $stockParEntrepotDest = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_destination))
                ->first();

            if ($stockParEntrepotDest) {
                $stockParEntrepotDest->ajouterStock($ligne->quantite);
                Log::info('Stock augmenté dans l\'agence de destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->agence_destination,
                    'quantite_ajoutee' => $ligne->quantite,
                    'nouveau_stock' => $stockParEntrepotDest->stock_actuel,
                ]);
            } else {
                // Créer un enregistrement pour l'agence de destination
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $this->agence_destination,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_destination),

                    'stock_actuel' => $ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
                Log::info('Stock créé dans l\'agence de destination', [
                    'article_id' => $article->id,
                    'agence_destination' => $this->agence_destination,
                    'stock_initial' => $ligne->quantite,
                ]);
            }
        }

        Log::info('Approvisionnement traité avec succès', [
            'entree_id' => $this->id,
            'sortie_id' => $sortieStock->id,
            'depot_origine' => $this->agence_origine,
            'agence_destination' => $this->agence_destination,
        ]);
    }

    // Méthode pour générer le numéro de sortie d'approvisionnement
    private function genererNumeroSortieApprovisionnement($numeroEntree)
    {
        // Utiliser exactement le même numéro que l'entrée
        // Les transactions liées auront le même numéro
        return $numeroEntree;
    }

    public function rejeter($motif, $userId = null)
    {
        // Si l'entrée était validée, retirer le stock
        if ($this->estValidee()) {
            // Gestion spéciale pour les transferts
            if (strpos($this->motif, 'Transfert -') === 0) {
                // Pour un transfert validé, retirer le stock de la destination
                // et remettre le stock dans la source
                foreach ($this->lignes as $ligne) {
                    $article = $ligne->article;

                    // Le stock global de l'article reste inchangé (transfert interne)
                    // Pas de modification de $article->stock_actuel

                    // Retirer le stock de l'agence de destination
                    $stockParEntrepotDest = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id))
                        ->first();

                    if ($stockParEntrepotDest) {
                        $stockParEntrepotDest->retirerStock($ligne->quantite);
                    }

                    // Remettre le stock dans l'agence source
                    if ($this->entrepot_source) {
                        $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                            ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_source))
                            ->first();

                        if ($stockParEntrepotSource) {
                            $stockParEntrepotSource->ajouterStock($ligne->quantite);
                        } else {
                            // Créer un enregistrement pour l'agence source si nécessaire
                            \App\Models\StockParEntrepot::create([
                                'article_id' => $article->id,

                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                                'entrepot_id' => $this->entrepot_source,

                                'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_source),

                                'stock_actuel' => $ligne->quantite,
                                'stock_min' => $article->stock_min,
                                'stock_max' => $article->stock_max,
                                'seuil_alerte' => $article->seuil_alerte,
                            ]);
                        }
                    }
                }
            } else {
                // Pour les autres motifs, logique normale
                foreach ($this->lignes as $ligne) {
                    $article = $ligne->article;

                    // Retirer le stock de la table articles
                    $nouveauStockArticle = $article->stock_actuel - $ligne->quantite;
                    $article->update(['stock_actuel' => max(0, $nouveauStockArticle)]);

                    // Retirer le stock de la table stocks_par_agence
                    // Utiliser l'entrepot_id de la ligne si disponible, sinon celui de l'entrée
                    $entrepotId = $ligne->entrepot_id ?? $this->entrepot_id;

                    $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotId))
                        ->first();

                    if ($stockParEntrepot) {
                        $stockParEntrepot->retirerStock($ligne->quantite);
                    }

                    // Seulement pour l'approvisionnement : remettre dans MP/Marchandise
                    if ($this->motif === 'Approvisionnement') {
                        // Remettre le stock dans les matières premières ou marchandises selon le type d'article
                        // Cette logique dépend de votre implémentation spécifique
                    }
                }
            }
        }

        $this->update([
            'statut' => 'rejetee',
            'valide_par' => $userId ?? Auth::id(),

            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),

            'date_validation' => now(),
            'motif_rejet' => $motif,
        ]);
    }

    public function estEnAttente()
    {
        return $this->statut === 'en_attente';
    }

    public function estValidee()
    {
        return $this->statut === 'validee';
    }

    public function estRejetee()
    {
        return $this->statut === 'rejetee';
    }

    public function peutEtreValidee()
    {
        return $this->statut === 'en_attente';
    }

    public function peutEtreRejetee()
    {
        return $this->statut === 'en_attente';
    }

    // Méthodes de validation selon le motif
    public function getValidationRules()
    {
        $rules = [
            'numero' => 'required|string|unique:entrees_stock,numero,'.$this->id,
            'date_entree' => 'required|date',
            'motif' => 'required|string|in:'.implode(',', self::MOTIFS),
            'document_source' => 'nullable|string',
            'entrepot_id' => 'required|integer|exists:agences,id',
            'commentaire' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.unite' => 'required|string',
            'lignes.*.prix_achat' => 'nullable|numeric|min:0',
            'lignes.*.date_peremption' => 'nullable|date',
            // Champs communs à plusieurs motifs
            'client' => 'nullable|string|max:255',
            'numero_facture_client' => 'nullable|string|max:255',
            'date_facture_client' => 'nullable|date',
            'motif_retour' => 'nullable|string|max:255',
            'etat_produit' => 'nullable|string|max:255',
            'remise_stock_possible' => 'nullable|string|max:255',
            'type_correction' => 'nullable|string|max:255',
            'stock_theorique' => 'nullable|numeric|min:0',
            'stock_physique' => 'nullable|numeric|min:0',
            'responsable_inventaire' => 'nullable|string|max:255',
            'date_inventaire' => 'nullable|date',
            'detail_motif' => 'nullable|string|max:500',
        ];

        // Ajouter les règles selon le motif
        switch ($this->motif) {
            case 'Achat Fournisseur':
                // Plus de validation spécifique pour Achat Fournisseur (simplifié)
                break;

            case 'Retour Client':
                $rules['numero_facture'] = 'required|string|max:255';
                $rules['date_facture'] = 'required|date';
                $rules['quantite_retournee'] = 'required|numeric|min:0';
                $rules['prix_unitaire_retour'] = 'required|numeric|min:0';
                $rules['motif_retour'] = 'required|string|in:defaut_produit,erreur_commande,non_conforme,expire,autre';
                break;

            case 'Retour de Marchandise':
                $rules['motif_retour'] = 'required|string|max:255';
                $rules['etat_produit'] = 'required|string|max:255';
                $rules['remise_stock_possible'] = 'required|string|in:oui,non,partielle';
                $rules['client'] = 'nullable|string|max:255';
                $rules['numero_facture_client'] = 'nullable|string|max:255';
                $rules['date_facture_client'] = 'nullable|date';
                break;

            case 'Correction d\'Inventaire':
                $rules['type_correction'] = 'required|string|in:ajustement_positif,ajustement_negatif,correction_erreur,inventaire_physique';
                $rules['stock_theorique'] = 'nullable|numeric|min:0';
                $rules['stock_physique'] = 'required|numeric|min:0';
                $rules['responsable_inventaire'] = 'required|string|max:255';
                $rules['date_inventaire'] = 'required|date';
                break;

            case 'Erreur de Comptage':
                $rules['stock_theorique'] = 'required|numeric|min:0';
                $rules['stock_physique'] = 'required|numeric|min:0';
                $rules['responsable_inventaire'] = 'required|string|max:255';
                $rules['date_inventaire'] = 'required|date';
                $rules['detail_motif'] = 'required|string|max:500';
                break;

            case 'Approvisionnement':
                $rules['type_approvisionnement'] = 'required|string|in:agence,depot_principal';
                $rules['agence_origine'] = 'required|integer|exists:agences,id';
                $rules['agence_destination'] = 'required|integer|exists:agences,id';
                $rules['responsable_approvisionnement'] = 'required|string|max:255';
                break;

            case 'Transfert Interne':
                $rules['agence_source'] = 'required|integer|exists:agences,id';
                $rules['agence_destination'] = 'required|integer|exists:agences,id';
                $rules['responsable_transfert'] = 'required|string|max:255';
                $rules['date_transfert'] = 'required|date';
                break;

            case 'Autre':
                $rules['detail_motif'] = 'required|string|max:500';
                $rules['type_entree'] = 'nullable|string|in:don,echange,transfert,regularisation,autre';
                $rules['source_autre'] = 'nullable|string|max:255';
                break;
        }

        return $rules;
    }

    public function validateMotifSpecificFields()
    {
        $errors = [];

        switch ($this->motif) {
            case 'Achat Fournisseur':
                // Plus de validation spécifique pour Achat Fournisseur (simplifié)
                break;

            case 'Retour Client':
                if (empty($this->numero_facture)) {
                    $errors[] = 'Le numéro de facture est obligatoire pour un retour client';
                }
                if (empty($this->date_facture)) {
                    $errors[] = 'La date de facture est obligatoire pour un retour client';
                }
                if (empty($this->quantite_retournee)) {
                    $errors[] = 'La quantité retournée est obligatoire';
                }
                if (empty($this->prix_unitaire_retour)) {
                    $errors[] = 'Le prix unitaire de retour est obligatoire';
                }
                if (empty($this->motif_retour)) {
                    $errors[] = 'Le motif du retour est obligatoire';
                }
                break;

            case 'Retour de Marchandise':
                if (empty($this->motif_retour)) {
                    $errors[] = 'Le motif du retour de marchandise est obligatoire';
                }
                if (empty($this->etat_produit)) {
                    $errors[] = 'L\'état du produit est obligatoire pour un retour de marchandise';
                }
                if (empty($this->remise_stock_possible)) {
                    $errors[] = 'La remise en stock possible est obligatoire pour un retour de marchandise';
                }
                break;

            case 'Correction d\'Inventaire':
                if (empty($this->type_correction)) {
                    $errors[] = 'Le type de correction est obligatoire';
                }
                if (empty($this->stock_physique)) {
                    $errors[] = 'Le stock physique est obligatoire';
                }
                if (empty($this->responsable_inventaire)) {
                    $errors[] = 'Le responsable de l\'inventaire est obligatoire';
                }
                if (empty($this->date_inventaire)) {
                    $errors[] = 'La date d\'inventaire est obligatoire';
                }
                break;

            case 'Erreur de Comptage':
                if ($this->stock_theorique === null || $this->stock_theorique === '') {
                    $errors[] = 'Le stock théorique est obligatoire pour une erreur de comptage';
                }
                if ($this->stock_physique === null || $this->stock_physique === '') {
                    $errors[] = 'Le stock physique est obligatoire pour une erreur de comptage';
                }
                if (empty($this->responsable_inventaire)) {
                    $errors[] = 'Le responsable du comptage est obligatoire';
                }
                if (empty($this->date_inventaire)) {
                    $errors[] = 'La date du comptage est obligatoire';
                }
                if (empty($this->detail_motif)) {
                    $errors[] = 'La précision de l\'erreur de comptage est obligatoire';
                }
                break;

            case 'Approvisionnement':
                if (empty($this->type_approvisionnement)) {
                    $errors[] = 'Le type d\'approvisionnement est obligatoire';
                }
                if (empty($this->agence_origine)) {
                    $errors[] = 'L\'origine est obligatoire';
                }
                if (empty($this->agence_destination)) {
                    $errors[] = 'La destination est obligatoire';
                }
                if (empty($this->responsable_approvisionnement)) {
                    $errors[] = 'Le responsable est obligatoire';
                }
                break;

            case 'Transfert Interne':
                if (empty($this->agence_source)) {
                    $errors[] = 'L\'agence source est obligatoire';
                }
                if (empty($this->agence_destination)) {
                    $errors[] = 'L\'agence de destination est obligatoire';
                }
                if (empty($this->responsable_transfert)) {
                    $errors[] = 'Le responsable du transfert est obligatoire';
                }
                if (empty($this->date_transfert)) {
                    $errors[] = 'La date de transfert est obligatoire';
                }
                break;

            case 'Autre':
                if (empty($this->detail_motif)) {
                    $errors[] = 'Le détail du motif est obligatoire';
                }
                break;
        }

        return $errors;
    }

    // Accesseur pour les informations spécifiques au motif
    public function getMotifSpecificInfoAttribute()
    {
        switch ($this->motif) {
            case 'Achat Fournisseur':
                return [
                    'fournisseur' => $this->fournisseur,
                    'numero_facture' => $this->numero_facture_fournisseur,
                    'date_facture' => $this->date_facture_fournisseur,
                    'conditions_paiement' => $this->conditions_paiement,
                ];

            case 'Retour Client':
                return [
                    'client' => $this->client,
                    'numero_facture' => $this->numero_facture_client,
                    'date_facture' => $this->date_facture_client,
                    'motif_retour' => $this->motif_retour,
                    'etat_produit' => $this->etat_produit,
                    'remise_stock_possible' => $this->remise_stock_possible,
                ];

            case 'Retour de Marchandise':
                return [
                    'client' => $this->client,
                    'numero_facture' => $this->numero_facture_client,
                    'date_facture' => $this->date_facture_client,
                    'motif_retour' => $this->motif_retour,
                    'etat_produit' => $this->etat_produit,
                    'remise_stock_possible' => $this->remise_stock_possible,
                ];

            case 'Correction d\'Inventaire':
                return [
                    'type_correction' => $this->type_correction,
                    'stock_theorique' => $this->stock_theorique,
                    'stock_physique' => $this->stock_physique,
                    'ecart' => $this->stock_physique - ($this->stock_theorique ?? 0),
                    'responsable' => $this->responsable_inventaire,
                    'date_inventaire' => $this->date_inventaire,
                ];

            case 'Erreur de Comptage':
                return [
                    'stock_theorique' => $this->stock_theorique,
                    'stock_physique' => $this->stock_physique,
                    'ecart' => $this->stock_physique - ($this->stock_theorique ?? 0),
                    'responsable' => $this->responsable_inventaire,
                    'date_inventaire' => $this->date_inventaire,
                    'detail_motif' => $this->detail_motif,
                ];

            default:
                return [];
        }
    }

    // Méthodes pour obtenir les informations spécifiques au motif (pour compatibilité)
    public function getMotifSpecificInfo()
    {
        return $this->motif_specific_info;
    }

    // Méthode pour obtenir les labels des champs spécifiques au motif
    public function getMotifFieldLabels()
    {
        switch ($this->motif) {
            case 'Achat Fournisseur':
                return [
                    'fournisseur' => 'Fournisseur',
                    'numero_facture_fournisseur' => 'N° Facture fournisseur',
                    'date_facture_fournisseur' => 'Date facture fournisseur',
                    'conditions_paiement' => 'Conditions de paiement',
                ];

            case 'Retour Client':
                return [
                    'client' => 'Client',
                    'numero_facture_client' => 'N° Facture client',
                    'date_facture_client' => 'Date facture client',
                    'motif_retour' => 'Motif du retour',
                    'etat_produit' => 'État du produit',
                    'remise_stock_possible' => 'Remise en stock possible',
                ];

            case 'Retour de Marchandise':
                return [
                    'client' => 'Client / Provenance',
                    'numero_facture_client' => 'N° Facture',
                    'date_facture_client' => 'Date facture',
                    'motif_retour' => 'Motif du retour',
                    'etat_produit' => 'État du produit',
                    'remise_stock_possible' => 'Remise en stock possible',
                ];

            case 'Correction d\'Inventaire':
                return [
                    'type_correction' => 'Type de correction',
                    'stock_theorique' => 'Stock théorique',
                    'stock_physique' => 'Stock physique',
                    'responsable_inventaire' => 'Responsable inventaire',
                    'date_inventaire' => 'Date inventaire',
                ];

            case 'Erreur de Comptage':
                return [
                    'stock_theorique' => 'Stock théorique',
                    'stock_physique' => 'Stock physique',
                    'responsable_inventaire' => 'Responsable du comptage',
                    'date_inventaire' => 'Date du comptage',
                    'detail_motif' => 'Précision de l\'erreur',
                ];

            default:
                return [];
        }
    }

    // Méthode pour obtenir les options des champs de sélection
    public function getMotifFieldOptions()
    {
        switch ($this->motif) {
            case 'Achat Fournisseur':
                return [
                    'conditions_paiement' => [
                        'comptant' => 'Comptant',
                        '30_jours' => '30 jours',
                        '60_jours' => '60 jours',
                        '90_jours' => '90 jours',
                        'autre' => 'Autre',
                    ],
                ];

            case 'Retour Client':
                return [
                    'motif_retour' => [
                        'defaut_produit' => 'Défaut produit',
                        'erreur_commande' => 'Erreur de commande',
                        'non_conforme' => 'Produit non conforme',
                        'expire' => 'Produit expiré',
                        'autre' => 'Autre',
                    ],
                    'etat_produit' => [
                        'bon_etat' => 'Bon état',
                        'legerement_endommage' => 'Légèrement endommagé',
                        'tres_endommage' => 'Très endommagé',
                        'inutilisable' => 'Inutilisable',
                    ],
                    'remise_stock_possible' => [
                        'oui' => 'Oui',
                        'non' => 'Non',
                        'partielle' => 'Partielle',
                    ],
                ];

            case 'Retour de Marchandise':
                return [
                    'motif_retour' => [
                        'retour_client' => 'Retour client',
                        'erreur_livraison' => 'Erreur de livraison',
                        'produit_non_conforme' => 'Produit non conforme',
                        'produit_endommage' => 'Produit endommagé',
                        'surcharge_stock' => 'Surcharge de stock',
                        'autre' => 'Autre',
                    ],
                    'etat_produit' => [
                        'bon_etat' => 'Bon état',
                        'legerement_endommage' => 'Légèrement endommagé',
                        'tres_endommage' => 'Très endommagé',
                        'inutilisable' => 'Inutilisable',
                    ],
                    'remise_stock_possible' => [
                        'oui' => 'Oui',
                        'non' => 'Non',
                        'partielle' => 'Partielle',
                    ],
                ];

            case 'Correction d\'Inventaire':
                return [
                    'type_correction' => [
                        'ajustement_positif' => 'Ajustement positif',
                        'ajustement_negatif' => 'Ajustement négatif',
                        'correction_erreur' => 'Correction d\'erreur',
                        'inventaire_physique' => 'Inventaire physique',
                    ],
                ];

            default:
                return [];
        }
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'agence_origine' => ['uuid' => 'agence_origine_uuid', 'table' => 'agences'],
            'entrepot_source' => ['uuid' => 'entrepot_source_uuid', 'table' => 'agences'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'agence_destination' => ['uuid' => 'agence_destination_uuid', 'table' => 'agences'],
            'agence_source' => ['uuid' => 'agence_source_uuid', 'table' => 'agences'],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users'],
            'modifie_par' => ['uuid' => 'modifie_par_uuid', 'table' => 'users'],
            'supprime_par' => ['uuid' => 'supprime_par_uuid', 'table' => 'users'],
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
        ];
    }
}
