<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\ConditionnementResolver;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Proforma extends Model
{
    use FiltersByAgency, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code_proforma',
        'reference_externe',
        'client_id',
        'client_detail',
        'agence_id',
        'commercial_id',
        'acheteur',
        'vendeur_id',
        'vendeur',
        'mode_paiement',
        'mode_paiement_id',
        'remise',
        'remise_id',
        'motif_remise_id',
        'justification_remise',
        'escompte',
        'tva',
        'precompte',
        'acompte',
        'total_ht',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'total_ttc',
        'date_proforma',
        'date_validite',
        'commentaire',
        'commentaire_impression',
        'conditions_paiement',
        'converti',
        'facture_id',
        'bon_commande_id',
        'source_location_id',
        'statut',
        'confirme_par',
        'date_confirmation',
        'valide_par',
        'date_validation',
        'annule_par',
        'date_annulation',
        'motif_annulation',
        'created_by',

        'motif_remise_uuid',
        'remise_uuid',
        'bon_commande_uuid',
        'client_uuid',
        'agence_uuid',
        'commercial_uuid',
        'vendeur_uuid',
        'mode_paiement_uuid',
        'facture_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'date_proforma' => 'date',
        'date_validite' => 'date',
        'date_confirmation' => 'datetime',
        'date_validation' => 'datetime',
        'date_annulation' => 'datetime',
        'converti' => 'boolean',
        'remise' => 'decimal:2',
        'escompte' => 'decimal:2',
        'tva' => 'decimal:2',
        'precompte' => 'decimal:2',
        'acompte' => \App\Casts\FcfaAmount::class,
        'total_ht' => \App\Casts\FcfaAmount::class,
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_precompte' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
        'total_ttc' => \App\Casts\FcfaAmount::class,
    ];

    public function remiseSelectionnee(): BelongsTo
    {
        return $this->syncBelongsTo(Remise::class, 'remise_uuid', 'remise_id');
    }

    public function motifRemise(): BelongsTo
    {
        return $this->syncBelongsTo(MotifRemise::class, 'motif_remise_uuid', 'motif_remise_id');
    }

    /**
     * Attributs supplémentaires à inclure lors de la sérialisation JSON
     */
    protected $appends = [
        'cree_par_nom',
        'valide_par_nom',
        'annule_par_nom',
        'confirme_par_nom',
    ];

    /**
     * Génère automatiquement le code proforma
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($proforma) {
            if (empty($proforma->code_proforma)) {
                $proforma->code_proforma = self::genererCodeProforma($proforma);
            }
            if (empty($proforma->statut)) {
                $proforma->statut = 'en_attente';
            }
        });
    }

    /**
     * Génère le code du proforma au format PR/LOCPR + ville_id (2) + agence_id (2) + année (2) + MM JJ HH MM SS
     */
    public static function genererCodeProforma($proforma = null)
    {
        $now = Carbon::now();
        $prefix = ($proforma && ! empty($proforma->source_location_id)) ? 'LOCPR' : 'PR';

        $villeId = '00';
        if ($proforma && $proforma->agence_id) {
            $agence = Agence::find($proforma->agence_id);
            if ($agence && $agence->ville_id) {
                $villeId = str_pad($agence->ville_id, 2, '0', STR_PAD_LEFT);
            }
        }

        $codeAgence = '00';
        if ($proforma && $proforma->agence_id) {
            $codeAgence = str_pad($proforma->agence_id, 2, '0', STR_PAD_LEFT);
        }

        $annee = $now->format('y');
        $suffix = $now->format('mdHis');

        $code = $prefix.$villeId.$codeAgence.$annee.$suffix;
        $i = 1;
        while (self::where('code_proforma', $code)->exists()) {
            $code = $prefix.$villeId.$codeAgence.$annee.$suffix.$i;
            $i++;
        }

        return $code;
    }

    /**
     * Relation avec le client
     */
    public function client(): BelongsTo
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    /**
     * Relation avec le commercial
     */
    public function commercial(): BelongsTo
    {
        return $this->syncBelongsTo(Commercial::class, 'commercial_uuid', 'commercial_id');
    }

    /**
     * Relation avec le vendeur
     */
    public function vendeur(): BelongsTo
    {
        return $this->syncBelongsTo(Vendeur::class, 'vendeur_uuid', 'vendeur_id');
    }

    /**
     * Relation avec le mode de paiement
     */
    public function modePaiement(): BelongsTo
    {
        return $this->syncBelongsTo(ModePaiement::class, 'mode_paiement_uuid', 'mode_paiement_id');
    }

    /**
     * Relation avec la facture générée
     */
    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(Facture::class, 'facture_uuid', 'facture_id');
    }

    /**
     * Relation avec le bon de commande créé
     */
    public function bonCommande(): BelongsTo
    {
        return $this->syncBelongsTo(BonCommande::class, 'bon_commande_uuid', 'bon_commande_id');
    }

    public function locationSource(): BelongsTo
    {
        return $this->syncBelongsTo(Location::class, 'source_location_uuid', 'source_location_id');
    }

    /**
     * Relation avec les lignes du proforma
     */
    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneProforma::class, 'proforma_uuid', 'proforma_id');
    }

    /**
     * Relation avec les articles (alias)
     */
    public function articles(): HasMany
    {
        return $this->lignes();
    }

    /**
     * Relation avec l'utilisateur qui a créé le proforma
     */
    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'created_by_uuid', 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a validé le proforma
     */
    public function validePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'valide_par_uuid', 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a confirmé le proforma
     */
    public function confirmePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'confirme_par_uuid', 'confirme_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé le proforma
     */
    public function annulePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'annule_par_uuid', 'annule_par');
    }

    /**
     * Valider un proforma
     */
    public function valider()
    {
        $this->update(['statut' => 'validee']);

        return $this;
    }

    /**
     * Annuler un proforma
     */
    public function annuler($motif = null)
    {
        $this->update([
            'statut' => 'annulee',
            'motif_annulation' => $motif,
            'date_annulation' => now(),
        ]);

        return $this;
    }

    /**
     * Confirmer un proforma et créer un bon de commande
     */
    public function confirmer($userId)
    {
        // Vérifier que le proforma est en attente ou brouillon
        if (! in_array($this->statut, ['en_attente', 'brouillon'])) {
            throw new \Exception('Seuls les proformas en attente peuvent être confirmés');
        }

        DB::beginTransaction();
        try {
            // Vérifier que le proforma a des lignes
            if ($this->lignes->isEmpty()) {
                throw new \Exception('Le proforma ne contient aucune ligne');
            }

            // Vérifier si un bon de commande existe déjà pour ce proforma
            $bonCommandeExistant = BonCommande::where('proforma_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $this->id))->first();
            if ($bonCommandeExistant) {
                Log::info('Bon de commande existant trouvé pour ce proforma', [
                    'proforma_id' => $this->id,
                    'bon_commande_id' => $bonCommandeExistant->id,
                    'code_bon_commande' => $bonCommandeExistant->code_bon_commande,
                ]);
                // Mettre à jour le statut du proforma et retourner le bon de commande existant
                $this->update([
                    'statut' => 'confirme',
                    'confirme_par' => $userId,

                    'confirme_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId),
                    'date_confirmation' => now(),
                    'bon_commande_id' => $bonCommandeExistant->id,

                    'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bonCommandeExistant->id),
                ]);
                DB::commit();

                return $bonCommandeExistant;
            }

            // Vérifier que le proforma a un code
            $codeProforma = $this->code_proforma ?? $this->code_facture ?? null;
            if (empty($codeProforma)) {
                Log::warning('Proforma sans code, génération du code', ['proforma_id' => $this->id]);
                // Le code sera généré automatiquement par le boot() du modèle Proforma si nécessaire
                $codeProforma = $this->code_proforma ?? $this->code_facture ?? 'PR'.$this->id;
            }

            // Créer le bon de commande
            try {
                $bonCommande = BonCommande::create([
                    'proforma_id' => $this->id, // Ajouter l'ID du proforma source
                    'reference_externe' => $codeProforma, // Stocker le code PR dans reference_externe
                    'client_id' => $this->client_id,
                    'client_detail' => $this->client_detail,
                    'agence_id' => $this->agence_id,
                    'commercial_id' => $this->commercial_id,
                    'acheteur' => $this->acheteur ?? 'Non spécifié',
                    'vendeur_id' => $this->vendeur_id,
                    'vendeur' => $this->vendeur ?? 'Non spécifié',
                    'mode_paiement' => $this->mode_paiement,
                    'mode_paiement_id' => $this->mode_paiement_id,
                    'remise' => $this->remise ?? 0,
                    'escompte' => $this->escompte ?? 0,
                    'tva' => $this->tva ?? 0,
                    'precompte' => $this->precompte ?? 0,
                    'acompte' => $this->acompte ?? 0,
                    'total_ht' => $this->total_ht ?? 0,
                    'montant_ht' => $this->montant_ht ?? 0,
                    'montant_tva' => $this->montant_tva ?? 0,
                    'montant_precompte' => $this->montant_precompte ?? 0,
                    'montant_ttc' => $this->montant_ttc ?? 0,
                    'total_ttc' => $this->total_ttc ?? 0,
                    'date_bon_commande' => now(),
                    'commentaire' => $this->commentaire,
                    'conditions_paiement' => $this->conditions_paiement,
                    'statut' => 'en_attente',
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                // Si c'est une erreur de contrainte unique (code_bon_commande dupliqué)
                if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'Duplicate entry')) {
                    Log::warning('Code bon de commande dupliqué, nouvelle tentative avec délai', [
                        'proforma_id' => $this->id,
                        'code_proforma' => $this->code_proforma,
                    ]);
                    // Attendre 1 seconde et réessayer
                    sleep(1);
                    $codeProforma = $this->code_proforma ?? $this->code_facture ?? null;
                    $bonCommande = BonCommande::create([
                        'proforma_id' => $this->id,

                        'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $this->id),

                        'reference_externe' => $codeProforma,
                        'client_id' => $this->client_id,

                        'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $this->client_id),
                        'client_detail' => $this->client_detail,
                        'agence_id' => $this->agence_id,

                        'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_id),
                        'commercial_id' => $this->commercial_id,

                        'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $this->commercial_id),
                        'acheteur' => $this->acheteur ?? 'Non spécifié',
                        'vendeur_id' => $this->vendeur_id,

                        'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $this->vendeur_id),
                        'vendeur' => $this->vendeur ?? 'Non spécifié',
                        'mode_paiement' => $this->mode_paiement,
                        'mode_paiement_id' => $this->mode_paiement_id,

                        'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $this->mode_paiement_id),
                        'remise' => $this->remise ?? 0,
                        'escompte' => $this->escompte ?? 0,
                        'tva' => $this->tva ?? 0,
                        'precompte' => $this->precompte ?? 0,
                        'acompte' => $this->acompte ?? 0,
                        'total_ht' => $this->total_ht ?? 0,
                        'montant_ht' => $this->montant_ht ?? 0,
                        'montant_tva' => $this->montant_tva ?? 0,
                        'montant_precompte' => $this->montant_precompte ?? 0,
                        'montant_ttc' => $this->montant_ttc ?? 0,
                        'total_ttc' => $this->total_ttc ?? 0,
                        'date_bon_commande' => now(),
                        'commentaire' => $this->commentaire,
                        'conditions_paiement' => $this->conditions_paiement,
                        'statut' => 'en_attente',
                    ]);
                } else {
                    throw $e;
                }
            }

            // Copier les lignes
            foreach ($this->lignes as $ligne) {
                try {
                    // Déterminer type_unite: utiliser type_unite si disponible, sinon prix_pour, sinon 'piece' par défaut
                    $typeUnite = $ligne->type_unite ?? $ligne->prix_pour ?? 'piece';
                    $multiplicateur = (float) ($ligne->multiplicateur ?? 0);
                    if ($typeUnite === 'pack' && $multiplicateur <= 1) {
                        $multiplicateur = app(ConditionnementResolver::class)->forArticle($ligne->article)['multiplicateur'];
                    } elseif ($typeUnite !== 'pack') {
                        $multiplicateur = 1;
                    }

                    LigneBonCommande::create([
                        'bon_commande_id' => $bonCommande->id,

                        'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bonCommande->id),

                        'article_id' => $ligne->article_id,

                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                        'nom' => $ligne->nom,
                        'description' => $ligne->description ?? null,
                        'quantite' => $ligne->quantite,
                        'unite' => $ligne->unite,
                        'type_unite' => $typeUnite, // Utiliser type_unite ou prix_pour comme fallback,
                        'prix_pour' => $ligne->prix_pour ?? $typeUnite, // Copier prix_pour si disponible,
                        'multiplicateur' => $multiplicateur,
                        'prix_vente_ht' => $ligne->prix_vente_ht,
                        'remise' => $ligne->remise ?? 0,
                        'taux_tva' => $ligne->taux_tva ?? 0,
                        'total_ligne_ht' => $ligne->total_ligne_ht ?? ($ligne->quantite * $ligne->prix_vente_ht),
                        'total_ligne_ttc' => $ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht),
                    ]);
                } catch (\Exception $e) {
                    Log::error('Erreur lors de la création d\'une ligne de bon de commande', [
                        'ligne_proforma_id' => $ligne->id,
                        'bon_commande_id' => $bonCommande->id,
                        'erreur' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    throw new \Exception("Erreur lors de la création de la ligne '{$ligne->nom}': ".$e->getMessage());
                }
            }

            // Mettre à jour le proforma
            $this->update([
                'statut' => 'confirme',
                'confirme_par' => $userId,

                'confirme_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId),

                'date_confirmation' => now(),
                'bon_commande_id' => $bonCommande->id,

                'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bonCommande->id),

            ]);

            DB::commit();

            return $bonCommande;

        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error('Erreur SQL lors de la confirmation du proforma', [
                'proforma_id' => $this->id,
                'proforma_code' => $this->code_proforma ?? $this->code_facture ?? 'N/A',
                'erreur' => $e->getMessage(),
                'sql' => $e->getSql() ?? 'N/A',
                'bindings' => $e->getBindings() ?? [],
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw new \Exception('Erreur lors de la création du bon de commande: '.$e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la confirmation du proforma', [
                'proforma_id' => $this->id,
                'proforma_code' => $this->code_proforma ?? $this->code_facture ?? 'N/A',
                'statut' => $this->statut,
                'agence_id' => $this->agence_id,

                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_id),
                'nombre_lignes' => $this->lignes->count(),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
    }

    /**
     * Convertir le proforma en facture
     */
    public function convertirEnFacture()
    {
        DB::beginTransaction();
        try {
            // Créer la facture
            $facture = Facture::create([
                'reference_externe' => $this->reference_externe,
                'client_id' => $this->client_id,
                'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $this->client_id),
                'client_detail' => $this->client_detail,
                'agence_id' => $this->agence_id,
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $this->agence_id),
                'commercial_id' => $this->commercial_id,
                'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $this->commercial_id),
                'acheteur' => $this->acheteur,
                'vendeur_id' => $this->vendeur_id,
                'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $this->vendeur_id),
                'vendeur' => $this->vendeur,
                'mode_paiement' => $this->mode_paiement,
                'mode_paiement_id' => $this->mode_paiement_id,
                'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $this->mode_paiement_id),
                'remise' => $this->remise,
                'escompte' => $this->escompte,
                'tva' => $this->tva,
                'precompte' => $this->precompte,
                'acompte' => $this->acompte,
                'total_ht' => $this->total_ht,
                'montant_ht' => $this->montant_ht,
                'montant_tva' => $this->montant_tva,
                'montant_precompte' => $this->montant_precompte,
                'montant_ttc' => $this->montant_ttc,
                'total_ttc' => $this->total_ttc,
                'date_facture' => now(),
                'commentaire' => $this->commentaire,
                'conditions_paiement' => $this->conditions_paiement,
                'source_proforma_id' => $this->id,
                'statut' => 'en_attente',
            ]);

            // Copier les lignes
            foreach ($this->lignes as $ligne) {
                LigneFacture::create([
                    'facture_id' => $facture->id,

                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),

                    'article_id' => $ligne->article_id,

                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),

                    'nom' => $ligne->nom,
                    'description' => $ligne->description,
                    'quantite' => $ligne->quantite,
                    'unite' => $ligne->unite,
                    'prix_vente_ht' => $ligne->prix_vente_ht,
                    'remise' => $ligne->remise,
                    'taux_tva' => $ligne->taux_tva,
                    'total_ligne_ht' => $ligne->total_ligne_ht,
                    'total_ligne_ttc' => $ligne->total_ligne_ttc,
                ]);
            }

            // Marquer le proforma comme converti
            $this->update([
                'converti' => true,
                'facture_id' => $facture->id,

                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),

            ]);

            DB::commit();

            return $facture;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la conversion du proforma en facture', [
                'proforma_id' => $this->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Vérifier si le proforma est converti
     */
    public function isConverti()
    {
        return $this->converti === true;
    }

    /**
     * Vérifier si le proforma est en attente
     */
    public function isEnAttente()
    {
        return $this->statut === 'en_attente';
    }

    /**
     * Vérifier si le proforma est validé
     */
    public function isValidee()
    {
        return $this->statut === 'validee';
    }

    /**
     * Vérifier si le proforma est annulé
     */
    public function isAnnulee()
    {
        return $this->statut === 'annulee';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a créé le proforma
     */
    public function getCreeParNomAttribute()
    {
        if (! $this->created_by) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('creePar') && $this->creePar) {
                $user = $this->creePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
                    return $user->name ?? '-';
                }
            }

            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->created_by);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }

            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::debug('Erreur dans getCreeParNomAttribute Proforma', [
                'proforma_id' => $this->id,
                'created_by' => $this->created_by,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a validé le proforma
     */
    public function getValideParNomAttribute()
    {
        if (! $this->valide_par) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('validePar') && $this->validePar) {
                $user = $this->validePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
                    return $user->name ?? '-';
                }
            }

            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->valide_par);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }

            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::debug('Erreur dans getValideParNomAttribute Proforma', [
                'proforma_id' => $this->id,
                'valide_par' => $this->valide_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a confirmé le proforma
     */
    public function getConfirmeParNomAttribute()
    {
        if (! $this->confirme_par) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('confirmePar') && $this->confirmePar) {
                $user = $this->confirmePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
                    return $user->name ?? '-';
                }
            }

            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->confirme_par);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }

            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::debug('Erreur dans getConfirmeParNomAttribute Proforma', [
                'proforma_id' => $this->id,
                'confirme_par' => $this->confirme_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a annulé le proforma
     */
    public function getAnnuleParNomAttribute()
    {
        if (! $this->annule_par) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('annulePar') && $this->annulePar) {
                $user = $this->annulePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
                    return $user->name ?? '-';
                }
            }

            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->annule_par);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }

            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::debug('Erreur dans getAnnuleParNomAttribute Proforma', [
                'proforma_id' => $this->id,
                'annule_par' => $this->annule_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'motif_remise_id' => ['uuid' => 'motif_remise_uuid', 'table' => 'motifs_remise'],
            'remise_id' => ['uuid' => 'remise_uuid', 'table' => 'remises'],
            'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'confirme_par' => ['uuid' => 'confirme_par_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
