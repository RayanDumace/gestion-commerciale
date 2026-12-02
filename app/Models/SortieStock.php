<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SortieStock extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'sorties_stock';

    protected $fillable = [
        'numero',
        'reference_evenement',
        'tache_id',
        'tache_uuid',
        'date_sortie',
        'motif',
        'entrepot_id',
        'commentaire',
        // Champs spécifiques pour Livraison Client
        'client',
        'numero_commande',
        'exploitation_id',
        'exploitation_uuid',
        'exploitation_ligne_id',
        'exploitation_ligne_uuid',
        'date_commande',
        'mode_livraison',
        // Champs spécifiques pour Transfert
        'entrepot_destination',
        'responsable_transfert',
        'date_transfert',
        'motif_transfert',
        // Champs spécifiques pour Sortie pour usage interne
        'service_demandeur',
        'responsable_service',
        'type_usage',
        'justification',
        // Champs spécifiques pour Correction
        'type_correction',
        'responsable_correction',
        'date_constat',
        'commentaire_correction',
        // Champs spécifiques pour Vente Direct
        'numero_facture',
        'date_facture',
        'mode_paiement',
        // Champs spécifiques pour Retour fournisseur
        'fournisseur',
        'numero_bon_retour',
        'motif_retour_fournisseur',
        'etat_produit',
        // Champs spécifiques pour Échantillon / Don commercial
        'beneficiaire',
        // Champs spécifiques pour Erreur de comptage
        'stock_theorique',
        'stock_physique',
        'responsable_comptage',
        'date_comptage',
        // Champs spécifiques pour Approvisionnement
        'entrepot_source',
        'type_approvisionnement',
        'responsable_approvisionnement',
        'date_approvisionnement',
        'justification_approvisionnement',
        // Champs de validation
        'statut',
        'valide_par',
        'date_validation',
        'motif_rejet',
        // Champs d'audit
        'cree_par',
        'modifie_par',
        'supprime_par',
        'supprime_le',

        'supprime_par_uuid',
        'modifie_par_uuid',
        'cree_par_uuid',
        'entrepot_destination_uuid',
        'entrepot_uuid',
        'valide_par_uuid', ];

    protected $casts = [
        'date_sortie' => 'date',
        'date_commande' => 'date',
        'date_transfert' => 'date',
        'date_constat' => 'date',
        'date_facture' => 'date',
        'date_approvisionnement' => 'date',
        'date_comptage' => 'date',
        'date_validation' => 'datetime',
        'supprime_le' => 'datetime',
        'stock_theorique' => 'decimal:2',
        'stock_physique' => 'decimal:2',
    ];

    /**
     * Liste canonique des motifs de sortie acceptés.
     *
     * @var list<string>
     */
    public const MOTIFS = [
        'Vente commerciale',
        'Vente Direct',
        'Livraison Client',
        'Retour fournisseur',
        'Échantillon ou promotion',
        'Don commercial',
        'Transfert',
        'Approvisionnement',
        'Sortie pour usage interne',
        'Correction',
        'Dépréciation',
        'Perte',
        'Erreur de Comptage',
    ];

    protected $appends = ['motif_specific_info'];

    public function entrepot()
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function entrepotDestination()
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_destination_uuid', 'entrepot_destination');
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

    public function lignes()
    {
        return $this->syncHasMany(LigneSortieStock::class, 'sortie_stock_uuid', 'sortie_stock_id');
    }

    public function exploitation()
    {
        return $this->syncBelongsTo(Exploitation::class, 'exploitation_uuid', 'exploitation_id');
    }

    public function exploitationLigne()
    {
        return $this->syncBelongsTo(ExploitationLigne::class, 'exploitation_ligne_uuid', 'exploitation_ligne_id');
    }

    public function bsLignesExploitation()
    {
        return $this->syncHasMany(ExploitationBsLigne::class, 'sortie_stock_uuid', 'sortie_stock_id');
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

    // Méthodes pour vérifier le statut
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

    // Méthode pour valider une sortie
    public function valider($userId = null)
    {
        $this->update([
            'statut' => 'validee',
            'valide_par' => $userId ?? Auth::id(),

            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),
            'date_validation' => now(),
        ]);

        // Gestion spéciale pour les transferts et approvisionnements
        if ($this->motif === 'Transfert') {
            $this->traiterTransfert($userId);
        } elseif ($this->motif === 'Approvisionnement') {
            $this->traiterApprovisionnement($userId);
        } else {
            // Mettre à jour le stock des articles (table articles et stocks_par_agence)
            foreach ($this->lignes as $ligne) {
                $article = $ligne->article;
                $nouveauStock = $article->stock_actuel - $ligne->quantite;
                $article->update(['stock_actuel' => max(0, $nouveauStock)]);

                // Mettre à jour le stock dans la table stocks_par_agence
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                    ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id))
                    ->first();

                if ($stockParEntrepot) {
                    $stockParEntrepot->retirerStock($ligne->quantite);
                } else {
                    // Si l'article n'existe pas dans stocks_par_agence, le créer avec un stock négatif
                    \App\Models\StockParEntrepot::create([
                        'article_id' => $article->id,

                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                        'entrepot_id' => $this->entrepot_id,

                        'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id),

                        'stock_actuel' => -$ligne->quantite, // Stock négatif car sortie sans entrée préalable
                        'stock_min' => $article->stock_min,
                        'stock_max' => $article->stock_max,
                        'seuil_alerte' => $article->seuil_alerte,
                    ]);
                }
            }
        }
    }

    // Méthode pour traiter un transfert
    private function traiterTransfert($userId = null)
    {
        // Déterminer l'entrepôt source (utiliser l'entrepôt principal si source n'est pas défini)
        $entrepotSource = $this->entrepot_source ?: $this->entrepot_id;

        // 1. Créer l'entrée de stock dans l'agence de destination avec statut 'en_attente'
        // L'entrée sera validée plus tard lors de la réception dans l'agence de destination
        $entreeStock = \App\Models\EntreeStock::create([
            'numero' => $this->numero, // Utiliser le même numéro que la sortie
            'date_entree' => $this->date_transfert ?? now(),
            'motif' => 'Transfert - '.($this->motif_transfert ?? 'Transfert'),
            'entrepot_id' => $this->entrepot_destination,

            'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_destination),

            'commentaire' => "Transfert depuis l'agence source. Responsable: {$this->responsable_transfert}. En attente de réception.",
            'statut' => 'en_attente', // L'entrée reste en attente jusqu'à validation de la réception
            // Champs spécifiques pour Transfert
            'entrepot_source' => $entrepotSource,
            'entrepot_source_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotSource),
            'responsable_transfert' => $this->responsable_transfert,
            'date_transfert' => $this->date_transfert,
            'motif_transfert' => $this->motif_transfert,
        ]);

        // 2. Créer les lignes d'entrée pour chaque ligne de sortie
        foreach ($this->lignes as $ligneSortie) {
            \App\Models\LigneEntreeStock::create([
                'entree_stock_id' => $entreeStock->id,

                'entree_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStock->id),

                'article_id' => $ligneSortie->article_id,

                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneSortie->article_id),

                'quantite' => $ligneSortie->quantite,
                'unite' => $ligneSortie->article->unite ?? 'unité',
                'prix_achat' => $ligneSortie->article->prix_achat ?? 0,
                'categorie_id' => $ligneSortie->article->categorie_id,

                'categorie_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $ligneSortie->article->categorie_id),

                'entrepot_id' => $this->entrepot_destination,

                'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_destination),

            ]);
        }

        // 3. Mettre à jour UNIQUEMENT le stock de l'agence source (débit)
        // Le crédit de l'agence destination se fera lors de la validation de la réception
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            // Le stock global de l'article reste inchangé (transfert interne)
            // Pas de modification de $article->stock_actuel

            // Déterminer l'entrepôt source (utiliser l'entrepôt principal si source n'est pas défini)
            $entrepotSource = $this->entrepot_source ?: $this->entrepot_id;

            // Diminuer le stock dans l'agence source uniquement
            $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotSource))
                ->first();

            if ($stockParEntrepotSource) {
                $stockParEntrepotSource->retirerStock($ligne->quantite);
            } else {
                // Créer un enregistrement avec stock négatif si nécessaire
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $entrepotSource,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotSource),

                    'stock_actuel' => -$ligne->quantite,
                    'stock_min' => $article->stock_min,
                    'stock_max' => $article->stock_max,
                    'seuil_alerte' => $article->seuil_alerte,
                ]);
            }

            // NE PAS créditer l'agence destination ici
            // Le crédit se fera lors de la validation de la réception (validation de l'entrée)
        }
    }

    // Méthode pour générer le numéro d'entrée pour un transfert
    private function genererNumeroEntreeTransfert()
    {
        $aujourdhui = now();

        // Utiliser des valeurs par défaut
        $idVille = '01';
        $idAgence = '01';

        // Type de document pour l'entrée de transfert
        $typeDocument = 'TI'; // Transfert Interne

        $annee = $aujourdhui->format('y');
        $mois = $aujourdhui->format('m');
        $jour = $aujourdhui->format('d');
        $minute = $aujourdhui->format('i');
        $seconde = $aujourdhui->format('s');
        $heure = $aujourdhui->format('H');

        $numero = $typeDocument.$idVille.$idAgence.$annee.$mois.$jour.$minute.$seconde.$heure;

        // Vérifier l'unicité et ajuster si nécessaire
        $compteur = 1;
        $numeroOriginal = $numero;
        while (\App\Models\EntreeStock::where('numero', $numero)->exists()) {
            $seconde = str_pad((intval($seconde) + $compteur) % 60, 2, '0', STR_PAD_LEFT);
            $numero = $typeDocument.$idVille.$idAgence.$annee.$mois.$jour.$minute.$seconde.$heure;
            $compteur++;

            // Éviter une boucle infinie
            if ($compteur > 60) {
                $minute = str_pad((intval($minute) + 1) % 60, 2, '0', STR_PAD_LEFT);
                $seconde = $aujourdhui->format('s');
                $numero = $typeDocument.$idVille.$idAgence.$annee.$mois.$jour.$minute.$seconde.$heure;
                $compteur = 1;
            }
        }

        return $numero;
    }

    // Méthode pour traiter un approvisionnement (sortie du dépôt + entrée en agence)
    private function traiterApprovisionnement($userId = null)
    {
        \Log::info('=== DÉBUT traiterApprovisionnement ===');
        \Log::info('SortieStock ID: '.$this->id);
        \Log::info('Motif: '.$this->motif);
        \Log::info('Entrepot source: '.$this->entrepot_source);
        \Log::info('Entrepot destination: '.$this->entrepot_destination);
        \Log::info('Entrepot ID: '.$this->entrepot_id);
        \Log::info('Nombre de lignes: '.$this->lignes->count());

        // 1. Créer l'entrée de stock dans l'agence de destination
        $entreeStock = \App\Models\EntreeStock::create([
            'numero' => $this->numero, // Utiliser le même numéro que la sortie
            'date_entree' => $this->date_approvisionnement ?? now(),
            'motif' => 'Approvisionnement - '.($this->type_approvisionnement ?? 'Approvisionnement'),
            'entrepot_id' => $this->entrepot_destination ?: $this->entrepot_id,

            'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_destination ?: $this->entrepot_id),
            // Agence de destination
            'commentaire' => "Approvisionnement depuis le dépôt. Responsable: {$this->responsable_approvisionnement}",
            'statut' => 'validee', // L'entrée est automatiquement validée
            'valide_par' => $userId ?? Auth::id(),
            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),
            'date_validation' => now(),
            // Champs spécifiques pour Approvisionnement
            'agence_origine' => $this->entrepot_source ?: $this->entrepot_id, // Dépôt d'origine
            'agence_origine_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_source ?: $this->entrepot_id),
            'agence_destination' => $this->entrepot_destination ?: $this->entrepot_id, // Agence destination
            'agence_destination_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_destination ?: $this->entrepot_id),
            'responsable_approvisionnement' => $this->responsable_approvisionnement,
            'date_approvisionnement' => $this->date_approvisionnement,
            'justification_approvisionnement' => $this->justification_approvisionnement,
        ]);

        // 2. Créer les lignes d'entrée (même articles que la sortie)
        foreach ($this->lignes as $ligneSortie) {
            \App\Models\LigneEntreeStock::create([
                'entree_stock_id' => $entreeStock->id,
                'article_id' => $ligneSortie->article_id,
                'quantite' => $ligneSortie->quantite,
                'unite' => $ligneSortie->article->unite ?? 'unité', // Récupérer depuis l'article
                'prix_achat' => $ligneSortie->article->prix_achat ?? 0,
                'categorie_id' => $ligneSortie->article->categorie_id,
                'date_peremption' => $ligneSortie->date_peremption,
                'entrepot_id' => $this->entrepot_destination ?: $this->entrepot_id, // Agence de destination
            ]);
        }

        // 3. Mettre à jour le stock par agence pour l'approvisionnement
        foreach ($this->lignes as $ligne) {
            $article = $ligne->article;

            \Log::info('Traitement ligne - Article ID: '.$article->id.', Quantité: '.$ligne->quantite);

            // A. SORTIE : Diminuer le stock dans le dépôt d'origine
            $entrepotSource = $this->entrepot_source ?: $this->entrepot_id;
            \Log::info('Entrepot source pour sortie: '.$entrepotSource);

            $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotSource))
                ->first();

            if ($stockParEntrepotSource) {
                \Log::info('Stock source trouvé - Avant: '.$stockParEntrepotSource->stock_actuel);
                $stockParEntrepotSource->retirerStock($ligne->quantite);
                \Log::info('Stock source après retrait: '.$stockParEntrepotSource->fresh()->stock_actuel);
            } else {
                \Log::info('Aucun stock source trouvé pour article '.$article->id.' dans entrepôt '.$entrepotSource);
            }

            // B. ENTRÉE : Augmenter le stock dans l'agence de destination
            $entrepotDestination = $this->entrepot_destination ?: $this->entrepot_id;
            \Log::info('Entrepot destination pour entrée: '.$entrepotDestination);

            $stockParEntrepotDestination = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotDestination))
                ->first();

            if ($stockParEntrepotDestination) {
                \Log::info('Stock destination trouvé - Avant: '.$stockParEntrepotDestination->stock_actuel);
                $stockParEntrepotDestination->ajouterStock($ligne->quantite);
                \Log::info('Stock destination après ajout: '.$stockParEntrepotDestination->fresh()->stock_actuel);
            } else {
                \Log::info('Création nouveau stock destination pour article '.$article->id.' dans entrepôt '.$entrepotDestination);
                \App\Models\StockParEntrepot::create([
                    'article_id' => $article->id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),

                    'entrepot_id' => $entrepotDestination,

                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotDestination),

                    'stock_actuel' => $ligne->quantite,
                    'stock_min' => 0,
                    'stock_max' => null,
                    'seuil_alerte' => null,
                ]);
                \Log::info('Nouveau stock destination créé avec quantité: '.$ligne->quantite);
            }
        }

        \Log::info('=== FIN traiterApprovisionnement ===');
    }

    // Méthode pour rejeter une sortie
    public function rejeter($motifRejet, $userId = null)
    {
        // Si la sortie était validée, remettre le stock
        if ($this->estValidee()) {
            if ($this->motif === 'Transfert') {
                $this->annulerTransfert($userId);
            } else {
                foreach ($this->lignes as $ligne) {
                    $article = $ligne->article;
                    $nouveauStock = $article->stock_actuel + $ligne->quantite;
                    $article->update(['stock_actuel' => $nouveauStock]);

                    // Remettre le stock dans la table stocks_par_agence
                    $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_id))
                        ->first();

                    if ($stockParEntrepot) {
                        $stockParEntrepot->ajouterStock($ligne->quantite);
                    }
                }
            }
        }

        $this->update([
            'statut' => 'rejetee',
            'valide_par' => $userId ?? Auth::id(),

            'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),

            'date_validation' => now(),
            'motif_rejet' => $motifRejet,
        ]);
    }

    // Méthode pour annuler un transfert
    private function annulerTransfert($userId = null)
    {
        // Déterminer l'entrepôt source (utiliser l'entrepôt principal si source n'est pas défini)
        $entrepotSource = $this->entrepot_source_uuid ?: $this->entrepot_source;
        if (! $entrepotSource) {
            $entrepotSource = $this->entrepot_uuid ?: $this->entrepot_id;
        }

        $colonneEntrepotSource = \App\Services\UuidForeignKeyResolver::columnFor('entrees_stock', 'entrepot_source_uuid');
        $colonneEntrepot = \App\Services\UuidForeignKeyResolver::columnFor('entrees_stock', 'entrepot_uuid');
        $valeurEntrepotSource = str_ends_with($colonneEntrepotSource, '_uuid')
            ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $entrepotSource)
            : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $entrepotSource);
        $valeurEntrepotDestination = str_ends_with($colonneEntrepot, '_uuid')
            ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $this->entrepot_destination)
            : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $this->entrepot_destination);

        // 1. Trouver l'entrée de stock correspondante au transfert (en attente ou validée)
        $entreeStock = \App\Models\EntreeStock::where('motif', 'LIKE', 'Transfert%')
            ->where($colonneEntrepot, $valeurEntrepotDestination)
            ->where($colonneEntrepotSource, $valeurEntrepotSource)
            ->where('responsable_transfert', $this->responsable_transfert)
            ->where('date_transfert', $this->date_transfert)
            ->whereIn('statut', ['en_attente', 'validee'])
            ->first();

        if ($entreeStock) {
            // Sauvegarder le statut avant modification pour savoir si l'entrée était validée
            $entreeEtaitValidee = $entreeStock->statut === 'validee';

            // 2. Annuler l'entrée de stock
            $entreeStock->update([
                'statut' => 'rejetee',
                'valide_par' => $userId ?? Auth::id(),

                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId ?? Auth::id()),

                'date_validation' => now(),
                'motif_rejet' => 'Annulation du transfert source',
            ]);

            // 3. Remettre les stocks selon le statut de l'entrée
            foreach ($this->lignes as $ligne) {
                $article = $ligne->article;

                // Le stock global de l'article reste inchangé (transfert interne)
                // Pas de modification de $article->stock_actuel

                // Déterminer l'entrepôt source (utiliser l'entrepôt principal si source n'est pas défini)
                $entrepotSource = $this->entrepot_source ?: $this->entrepot_id;

                // Toujours remettre le stock dans l'agence source (car il a été débité)
                $stockParEntrepotSource = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                    ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotSource))
                    ->first();

                if ($stockParEntrepotSource) {
                    $stockParEntrepotSource->ajouterStock($ligne->quantite);
                }

                // Si l'entrée était validée (réception confirmée), retirer aussi le stock de la destination
                if ($entreeEtaitValidee) {
                    $stockParEntrepotDest = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->entrepot_destination))
                        ->first();

                    if ($stockParEntrepotDest) {
                        $stockParEntrepotDest->retirerStock($ligne->quantite);
                    }
                }
            }
        }
    }

    // Méthode pour obtenir les règles de validation selon le motif
    public function getValidationRules()
    {
        $baseRules = [
            'numero' => 'required|string|max:255',
            'date_sortie' => 'required|date',
            'motif' => ['required', 'string', Rule::in(self::MOTIFS)],
            'entrepot_id' => 'required|exists:agences,id',
            'commentaire' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite' => 'required|numeric|min:0.01',
        ];

        $this->ajouterReglesChampsCommuns($baseRules);

        // Ajouter les règles selon le motif
        switch ($this->motif) {
            case 'Vente commerciale':
            case 'Livraison Client':
                $baseRules['client'] = 'required|string|max:255';
                $baseRules['numero_commande'] = 'required|string|max:255';
                $baseRules['date_commande'] = 'required|date';
                $baseRules['mode_livraison'] = 'required|string|max:255';
                break;
            case 'Vente Direct':
                $baseRules['client'] = 'required|string|max:255';
                $baseRules['numero_facture'] = 'required|string|max:255';
                $baseRules['date_facture'] = 'required|date';
                $baseRules['mode_paiement'] = 'required|string|max:255';
                break;
            case 'Retour fournisseur':
                $baseRules['fournisseur'] = 'required|string|max:255';
                $baseRules['numero_bon_retour'] = 'required|string|max:255';
                $baseRules['motif_retour_fournisseur'] = 'required|string|max:255';
                $baseRules['etat_produit'] = 'required|string|max:255';
                $baseRules['date_constat'] = 'required|date';
                break;
            case 'Échantillon ou promotion':
                $baseRules['beneficiaire'] = 'required|string|max:255';
                $baseRules['responsable_service'] = 'required|string|max:255';
                $baseRules['justification'] = 'required|string';
                break;
            case 'Don commercial':
                $baseRules['beneficiaire'] = 'required|string|max:255';
                $baseRules['responsable_service'] = 'required|string|max:255';
                $baseRules['justification'] = 'required|string';
                break;
            case 'Transfert':
                $baseRules['entrepot_source'] = 'required|exists:agences,id';
                $baseRules['entrepot_destination'] = 'required|exists:agences,id';
                $baseRules['responsable_transfert'] = 'required|string|max:255';
                $baseRules['date_transfert'] = 'required|date';
                $baseRules['motif_transfert'] = 'required|string|max:255';
                break;
            case 'Approvisionnement':
                $baseRules['entrepot_source'] = 'required|exists:agences,id';
                $baseRules['entrepot_destination'] = 'required|exists:agences,id';
                $baseRules['type_approvisionnement'] = 'required|string|max:255';
                $baseRules['responsable_approvisionnement'] = 'required|string|max:255';
                $baseRules['date_approvisionnement'] = 'required|date';
                $baseRules['justification_approvisionnement'] = 'required|string|max:255';
                break;
            case 'Sortie pour usage interne':
                $baseRules['service_demandeur'] = 'required|string|max:255';
                $baseRules['responsable_service'] = 'required|string|max:255';
                $baseRules['type_usage'] = 'required|string|max:255';
                $baseRules['justification'] = 'required|string';
                break;
            case 'Correction':
            case 'Dépréciation':
                $baseRules['type_correction'] = 'required|string|max:255';
                $baseRules['responsable_correction'] = 'required|string|max:255';
                $baseRules['date_constat'] = 'required|date';
                $baseRules['commentaire_correction'] = 'required|string';
                break;
            case 'Perte':
                $baseRules['commentaire'] = 'required|string';
                break;
            case 'Erreur de Comptage':
                $baseRules['stock_theorique'] = 'required|numeric|min:0';
                $baseRules['stock_physique'] = 'required|numeric|min:0';
                $baseRules['responsable_comptage'] = 'required|string|max:255';
                $baseRules['date_comptage'] = 'required|date';
                $baseRules['commentaire'] = 'required|string';
                break;
        }

        return $baseRules;
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    private function ajouterReglesChampsCommuns(array &$rules): void
    {
        $rules['client'] = 'nullable|string|max:255';
        $rules['numero_commande'] = 'nullable|string|max:255';
        $rules['date_commande'] = 'nullable|date';
        $rules['mode_livraison'] = 'nullable|string|max:255';
        $rules['numero_facture'] = 'nullable|string|max:255';
        $rules['date_facture'] = 'nullable|date';
        $rules['mode_paiement'] = 'nullable|string|max:255';
        $rules['fournisseur'] = 'nullable|string|max:255';
        $rules['numero_bon_retour'] = 'nullable|string|max:255';
        $rules['motif_retour_fournisseur'] = 'nullable|string|max:255';
        $rules['etat_produit'] = 'nullable|string|max:255';
        $rules['beneficiaire'] = 'nullable|string|max:255';
        $rules['entrepot_source'] = 'nullable|exists:agences,id';
        $rules['entrepot_destination'] = 'nullable|exists:agences,id';
        $rules['responsable_transfert'] = 'nullable|string|max:255';
        $rules['date_transfert'] = 'nullable|date';
        $rules['motif_transfert'] = 'nullable|string|max:255';
        $rules['service_demandeur'] = 'nullable|string|max:255';
        $rules['responsable_service'] = 'nullable|string|max:255';
        $rules['type_usage'] = 'nullable|string|max:255';
        $rules['justification'] = 'nullable|string';
        $rules['type_correction'] = 'nullable|string|max:255';
        $rules['responsable_correction'] = 'nullable|string|max:255';
        $rules['date_constat'] = 'nullable|date';
        $rules['commentaire_correction'] = 'nullable|string';
        $rules['type_approvisionnement'] = 'nullable|string|max:255';
        $rules['responsable_approvisionnement'] = 'nullable|string|max:255';
        $rules['date_approvisionnement'] = 'nullable|date';
        $rules['justification_approvisionnement'] = 'nullable|string';
        $rules['stock_theorique'] = 'nullable|numeric|min:0';
        $rules['stock_physique'] = 'nullable|numeric|min:0';
        $rules['responsable_comptage'] = 'nullable|string|max:255';
        $rules['date_comptage'] = 'nullable|date';
    }

    // Méthode pour valider les champs spécifiques au motif
    public function validateMotifSpecificFields()
    {
        $errors = [];

        switch ($this->motif) {
            case 'Vente commerciale':
            case 'Livraison Client':
                if (empty($this->client)) {
                    $errors[] = 'Le client est obligatoire pour une livraison client';
                }
                if (empty($this->numero_commande)) {
                    $errors[] = 'Le numéro de commande est obligatoire pour une livraison client';
                }
                if (empty($this->date_commande)) {
                    $errors[] = 'La date de commande est obligatoire pour une livraison client';
                }
                if (empty($this->mode_livraison)) {
                    $errors[] = 'Le mode de livraison est obligatoire pour une livraison client';
                }
                break;
            case 'Retour fournisseur':
                if (empty($this->fournisseur)) {
                    $errors[] = 'Le fournisseur est obligatoire pour un retour fournisseur';
                }
                if (empty($this->numero_bon_retour)) {
                    $errors[] = 'Le numéro de bon de retour est obligatoire pour un retour fournisseur';
                }
                if (empty($this->motif_retour_fournisseur)) {
                    $errors[] = 'Le motif du retour fournisseur est obligatoire';
                }
                if (empty($this->etat_produit)) {
                    $errors[] = 'L\'état du produit est obligatoire pour un retour fournisseur';
                }
                if (empty($this->date_constat)) {
                    $errors[] = 'La date de constat est obligatoire pour un retour fournisseur';
                }
                break;
            case 'Échantillon ou promotion':
            case 'Don commercial':
                if (empty($this->beneficiaire)) {
                    $errors[] = 'Le bénéficiaire est obligatoire';
                }
                if (empty($this->responsable_service)) {
                    $errors[] = 'Le responsable est obligatoire';
                }
                if (empty($this->justification)) {
                    $errors[] = 'La justification est obligatoire';
                }
                break;
            case 'Transfert':
                if (empty($this->entrepot_destination)) {
                    $errors[] = 'L\'entrepôt de destination est obligatoire pour un transfert';
                }
                if (empty($this->responsable_transfert)) {
                    $errors[] = 'Le responsable du transfert est obligatoire';
                }
                if (empty($this->date_transfert)) {
                    $errors[] = 'La date de transfert est obligatoire';
                }
                if (empty($this->motif_transfert)) {
                    $errors[] = 'Le motif du transfert est obligatoire';
                }
                break;
            case 'Approvisionnement':
                if (empty($this->entrepot_source)) {
                    $errors[] = 'Le dépôt d\'origine est obligatoire';
                }
                if (empty($this->entrepot_destination)) {
                    $errors[] = 'L\'agence de destination est obligatoire';
                }
                if (empty($this->type_approvisionnement)) {
                    $errors[] = 'Le type d\'approvisionnement est obligatoire';
                }
                if (empty($this->responsable_approvisionnement)) {
                    $errors[] = 'Le responsable de l\'approvisionnement est obligatoire';
                }
                if (empty($this->date_approvisionnement)) {
                    $errors[] = 'La date d\'approvisionnement est obligatoire';
                }
                if (empty($this->justification_approvisionnement)) {
                    $errors[] = 'La justification de l\'approvisionnement est obligatoire';
                }
                break;
            case 'Sortie pour usage interne':
                if (empty($this->service_demandeur)) {
                    $errors[] = 'Le service demandeur est obligatoire';
                }
                if (empty($this->responsable_service)) {
                    $errors[] = 'Le responsable du service est obligatoire';
                }
                if (empty($this->type_usage)) {
                    $errors[] = 'Le type d\'usage est obligatoire';
                }
                if (empty($this->justification)) {
                    $errors[] = 'La justification est obligatoire';
                }
                break;
            case 'Correction':
            case 'Dépréciation':
                if (empty($this->type_correction)) {
                    $errors[] = 'Le type de correction est obligatoire';
                }
                if (empty($this->responsable_correction)) {
                    $errors[] = 'Le responsable de la correction est obligatoire';
                }
                if (empty($this->date_constat)) {
                    $errors[] = 'La date de constat est obligatoire';
                }
                if (empty($this->commentaire_correction)) {
                    $errors[] = 'Le commentaire de correction est obligatoire';
                }
                break;
            case 'Perte':
                if (empty($this->commentaire)) {
                    $errors[] = 'La précision de la perte est obligatoire';
                }
                break;
            case 'Erreur de Comptage':
                if ($this->stock_theorique === null || $this->stock_theorique === '') {
                    $errors[] = 'Le stock théorique est obligatoire';
                }
                if ($this->stock_physique === null || $this->stock_physique === '') {
                    $errors[] = 'Le stock physique est obligatoire';
                }
                if (empty($this->responsable_comptage)) {
                    $errors[] = 'Le responsable du comptage est obligatoire';
                }
                if (empty($this->date_comptage)) {
                    $errors[] = 'La date du comptage est obligatoire';
                }
                if (empty($this->commentaire)) {
                    $errors[] = 'Le commentaire de l\'erreur de comptage est obligatoire';
                }
                break;
            case 'Vente Direct':
                if (empty($this->client)) {
                    $errors[] = 'Le client est obligatoire pour une vente directe';
                }
                if (empty($this->numero_facture)) {
                    $errors[] = 'Le numéro de facture est obligatoire pour une vente directe';
                }
                if (empty($this->date_facture)) {
                    $errors[] = 'La date de facture est obligatoire pour une vente directe';
                }
                if (empty($this->mode_paiement)) {
                    $errors[] = 'Le mode de paiement est obligatoire pour une vente directe';
                }
                break;
        }

        return $errors;
    }

    // Accessor pour les informations spécifiques au motif
    public function getMotifSpecificInfoAttribute()
    {
        $info = [];

        switch ($this->motif) {
            case 'Vente commerciale':
            case 'Livraison Client':
                $info = [
                    'client' => $this->client,
                    'numero_commande' => $this->numero_commande,
                    'date_commande' => $this->date_commande,
                    'mode_livraison' => $this->mode_livraison,
                ];
                break;
            case 'Retour fournisseur':
                $info = [
                    'fournisseur' => $this->fournisseur,
                    'numero_bon_retour' => $this->numero_bon_retour,
                    'motif_retour_fournisseur' => $this->motif_retour_fournisseur,
                    'etat_produit' => $this->etat_produit,
                    'date_constat' => $this->date_constat,
                ];
                break;
            case 'Échantillon ou promotion':
            case 'Don commercial':
                $info = [
                    'beneficiaire' => $this->beneficiaire,
                    'responsable_service' => $this->responsable_service,
                    'justification' => $this->justification,
                ];
                break;
            case 'Transfert':
                $info = [
                    'entrepot_destination' => $this->entrepotDestination?->libelle,
                    'responsable_transfert' => $this->responsable_transfert,
                    'date_transfert' => $this->date_transfert,
                    'motif_transfert' => $this->motif_transfert,
                ];
                break;
            case 'Approvisionnement':
                $info = [
                    'entrepot_source' => $this->entrepot_source,
                    'entrepot_destination' => $this->entrepotDestination?->libelle,
                    'type_approvisionnement' => $this->type_approvisionnement,
                    'responsable_approvisionnement' => $this->responsable_approvisionnement,
                    'date_approvisionnement' => $this->date_approvisionnement,
                    'justification_approvisionnement' => $this->justification_approvisionnement,
                ];
                break;
            case 'Sortie pour usage interne':
                $info = [
                    'service_demandeur' => $this->service_demandeur,
                    'responsable_service' => $this->responsable_service,
                    'type_usage' => $this->type_usage,
                    'justification' => $this->justification,
                ];
                break;
            case 'Correction':
            case 'Dépréciation':
                $info = [
                    'type_correction' => $this->type_correction,
                    'responsable_correction' => $this->responsable_correction,
                    'date_constat' => $this->date_constat,
                    'commentaire_correction' => $this->commentaire_correction,
                ];
                break;
            case 'Erreur de Comptage':
                $info = [
                    'stock_theorique' => $this->stock_theorique,
                    'stock_physique' => $this->stock_physique,
                    'ecart' => (float) ($this->stock_physique ?? 0) - (float) ($this->stock_theorique ?? 0),
                    'responsable_comptage' => $this->responsable_comptage,
                    'date_comptage' => $this->date_comptage,
                    'commentaire' => $this->commentaire,
                ];
                break;
            case 'Perte':
                $info = [
                    'commentaire' => $this->commentaire,
                ];
                break;
            case 'Vente Direct':
                $info = [
                    'client' => $this->client,
                    'numero_facture' => $this->numero_facture,
                    'date_facture' => $this->date_facture,
                    'mode_paiement' => $this->mode_paiement,
                ];
                break;
        }

        return $info;
    }

    // Méthode pour obtenir les options de champs selon le motif
    public function getMotifFieldOptions()
    {
        return [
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
            'Sortie pour usage interne' => [
                'type_usage' => [
                    'Échantillon client',
                    'Démonstration commerciale',
                    'Prospection commerciale',
                    'Promotion ou animation commerciale',
                    'Cadeau client',
                    'Consommation interne de l\'agence',
                    'Autre usage commercial',
                ],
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
        ];
    }

    // Méthode pour obtenir les labels des champs selon le motif
    public function getMotifFieldLabels()
    {
        return [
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
        ];
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'supprime_par' => ['uuid' => 'supprime_par_uuid', 'table' => 'users'],
            'modifie_par' => ['uuid' => 'modifie_par_uuid', 'table' => 'users'],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users'],
            'entrepot_destination' => ['uuid' => 'entrepot_destination_uuid', 'table' => 'agences'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'exploitation_id' => ['uuid' => 'exploitation_uuid', 'table' => 'exploitations'],
            'exploitation_ligne_id' => ['uuid' => 'exploitation_ligne_uuid', 'table' => 'exploitation_lignes'],
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
        ];
    }
}
