<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BonCommande extends Model
{
    use FiltersByAgency, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'bons_commande';

    protected $fillable = [
        'code_bon_commande',
        'reference_externe',
        'proforma_id',
        'source_location_id',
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
        'date_bon_commande',
        'date_livraison_souhaitee',
        'commentaire',
        'commentaire_impression',
        'conditions_paiement',
        'converti',
        'facture_id',
        'statut',
        'motif_annulation',
        'date_annulation',
        'date_confirmation',
        'created_by',
        'confirme_par',
        'valide_par',
        'annule_par',

        'annule_par_uuid',
        'valide_par_uuid',
        'confirme_par_uuid',
        'created_by_uuid',
        'facture_uuid',
        'mode_paiement_uuid',
        'vendeur_uuid',
        'commercial_uuid',
        'agence_uuid',
        'client_uuid',
        'proforma_uuid', ];

    protected $casts = [
        'date_bon_commande' => 'date',
        'date_livraison_souhaitee' => 'date',
        'date_confirmation' => 'datetime',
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

    /**
     * Attributs supplémentaires à inclure lors de la sérialisation JSON
     */
    protected $appends = [
        'cree_par_nom',
        'confirme_par_nom',
        'valide_par_nom',
        'annule_par_nom',
    ];

    /**
     * Génère automatiquement le code bon de commande
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($bonCommande) {
            if (empty($bonCommande->code_bon_commande)) {
                try {
                    $code = self::genererCodeBonCommande($bonCommande, 0);
                    // Vérifier que le code n'existe pas déjà et générer un nouveau si nécessaire
                    $tentatives = 0;
                    $maxTentatives = 20;

                    // Utiliser DB::table pour éviter les problèmes avec les transactions
                    while (DB::table('bons_commande')->where('code_bon_commande', $code)->exists() && $tentatives < $maxTentatives) {
                        // Si le code existe, générer un nouveau avec un suffixe unique
                        $tentatives++;
                        $code = self::genererCodeBonCommande($bonCommande, $tentatives);
                    }

                    // Si après toutes les tentatives le code existe encore, utiliser un timestamp unique
                    if (DB::table('bons_commande')->where('code_bon_commande', $code)->exists()) {
                        $now = Carbon::now();
                        $code = 'BC'.$now->format('YmdHis').rand(10000, 99999);
                        // Vérifier une dernière fois
                        $tentativesFinales = 0;
                        while (DB::table('bons_commande')->where('code_bon_commande', $code)->exists() && $tentativesFinales < 10) {
                            $code = 'BC'.$now->format('YmdHis').rand(10000, 99999);
                            $tentativesFinales++;
                        }
                    }

                    $bonCommande->code_bon_commande = $code;
                } catch (\Exception $e) {
                    Log::error('Erreur lors de la génération du code bon de commande', [
                        'erreur' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    // Générer un code de secours avec timestamp et random
                    $bonCommande->code_bon_commande = 'BC'.date('YmdHis').rand(10000, 99999);
                }
            }
            if (empty($bonCommande->statut)) {
                $bonCommande->statut = 'brouillon';
            }
        });
    }

    /**
     * Génère le code du bon de commande au format BC + ville_id (2) + agence_id (2) + année (2) + MM JJ HH MM SS
     * Si reference_externe existe, remplace les 2 premières lettres par BC
     */
    public static function genererCodeBonCommande($bonCommande = null, $tentative = 0)
    {
        // Si un document de référence est fourni (ex: proforma), utiliser son numéro
        if ($bonCommande && ! empty($bonCommande->reference_externe)) {
            $referenceExterne = $bonCommande->reference_externe;
            // Remplacer les 2 premières lettres par BC (ex: PR0102251012143025 → BC0102251012143025)
            if (strlen($referenceExterne) >= 2) {
                $codeBase = 'BC'.substr($referenceExterne, 2);
                // Si c'est une tentative supplémentaire, ajouter un suffixe unique avec timestamp
                if ($tentative > 0) {
                    $suffixe = date('His').rand(10, 99);
                    $codeBase = $codeBase.'-'.$suffixe;
                }

                return $codeBase;
            }
        }

        // Sinon, générer un numéro selon le protocole standard
        $now = Carbon::now();
        $prefix = 'BC';

        // ID ville (2 caractères)
        $villeId = '00';
        if ($bonCommande && $bonCommande->agence_id) {
            try {
                $agence = \App\Models\Agence::find($bonCommande->agence_id);
                if ($agence && $agence->ville_id) {
                    $villeId = str_pad($agence->ville_id, 2, '0', STR_PAD_LEFT);
                }
            } catch (\Exception $e) {
                Log::warning('Erreur lors de la récupération de l\'agence pour génération code BC', [
                    'agence_id' => $bonCommande->agence_id,
                    'erreur' => $e->getMessage(),
                ]);
            }
        }

        // Code agence (2 caractères)
        $codeAgence = '00';
        if ($bonCommande && $bonCommande->agence_id) {
            $codeAgence = str_pad($bonCommande->agence_id, 2, '0', STR_PAD_LEFT);
        }

        // Année (2 caractères)
        $annee = $now->format('y');

        // Date et heure: MM JJ HH MM SS
        $mois = $now->format('m');
        $jour = $now->format('d');
        $heure = $now->format('H');
        $minute = $now->format('i');
        $seconde = $now->format('s');

        // Format sans tirets : BC + ville + agence + année + mois + jour + heure + minute + seconde
        return $prefix.$villeId.$codeAgence.$annee.$mois.$jour.$heure.$minute.$seconde;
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
     * Relation avec le proforma source
     */
    public function proforma(): BelongsTo
    {
        return $this->syncBelongsTo(Proforma::class, 'proforma_uuid', 'proforma_id');
    }

    public function locationSource(): BelongsTo
    {
        return $this->syncBelongsTo(Location::class, 'source_location_uuid', 'source_location_id');
    }

    /**
     * Relation avec les lignes du bon de commande
     */
    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneBonCommande::class, 'bon_commande_uuid', 'bon_commande_id');
    }

    /**
     * Relation avec les articles (alias)
     */
    public function articles(): HasMany
    {
        return $this->lignes();
    }

    /**
     * Relation avec l'utilisateur qui a créé le bon de commande
     */
    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'created_by_uuid', 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a validé le bon de commande
     */
    public function validePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'valide_par_uuid', 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a confirmé le bon de commande
     */
    public function confirmePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'confirme_par_uuid', 'confirme_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé le bon de commande
     */
    public function annulePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'annule_par_uuid', 'annule_par');
    }

    /**
     * Relation avec les bordereaux de livraison
     */
    public function bordereauxLivraison(): HasMany
    {
        return $this->syncHasMany(BordereauLivraison::class, 'bon_commande_uuid', 'bon_commande_id');
    }

    /**
     * Vérifier si le bon de commande a un bordereau livré
     */
    public function estLivre(): bool
    {
        // Utiliser la relation chargée si disponible, sinon faire une requête
        if ($this->relationLoaded('bordereauxLivraison')) {
            return $this->bordereauxLivraison->where('statut', 'livre')->isNotEmpty();
        }

        return $this->bordereauxLivraison()
            ->where('statut', 'livre')
            ->exists();
    }

    /**
     * Obtenir le statut de livraison
     */
    public function getStatutLivraisonAttribute(): ?string
    {
        // Utiliser la relation chargée si disponible, sinon faire une requête
        $bordereaux = $this->relationLoaded('bordereauxLivraison')
            ? $this->bordereauxLivraison
            : $this->bordereauxLivraison()->get();

        if ($bordereaux->isEmpty()) {
            return null;
        }

        // Priorité 1 : Bordereau livré
        $bordereauLivre = $bordereaux->where('statut', 'livre')->first();
        if ($bordereauLivre) {
            return 'livre';
        }

        // Priorité 2 : Bordereau en cours (livraison démarrée)
        $bordereauEnCours = $bordereaux->whereIn('statut', ['valide', 'en_cours'])->first();
        if ($bordereauEnCours) {
            return 'en_cours';
        }

        // Priorité 3 : Bordereau en préparation
        $bordereauEnPreparation = $bordereaux->where('statut', 'en_preparation')->first();
        if ($bordereauEnPreparation) {
            return 'en_preparation';
        }

        // Priorité 4 : Bordereau en attente ou brouillon
        $bordereauEnAttente = $bordereaux->whereIn('statut', ['en_attente', 'brouillon'])->first();
        if ($bordereauEnAttente) {
            return 'en_attente';
        }

        return null;
    }

    /**
     * Confirmer un bon de commande (brouillon ou en_attente → confirmé)
     */
    public function confirmer($userId = null)
    {
        if (! in_array($this->statut, ['brouillon', 'en_attente'])) {
            throw new \Exception('Seul un bon de commande en brouillon ou en attente peut être confirmé');
        }

        $updateData = [
            'statut' => 'confirme',
            'date_confirmation' => now(),
        ];

        // Ajouter confirme_par si la colonne existe et si un utilisateur est fourni
        if (Schema::hasColumn('bons_commande', 'confirme_par') && $userId) {
            $updateData['confirme_par'] = $userId;
        } elseif (Schema::hasColumn('bons_commande', 'confirme_par') && Auth::check()) {
            $updateData['confirme_par'] = Auth::id();
        }

        $this->update($updateData);

        return $this;
    }

    /**
     * Valider un bon de commande (confirmé → validé)
     * NOTE: Cette méthode est conservée pour compatibilité mais peut être supprimée
     * La validation ne fait que changer le statut - le stock sera vérifié et déduit lors de la livraison
     *
     * @deprecated La validation du BC est optionnelle. Le workflow peut être : BC confirmé → Bordereau → Livraison
     */
    public function valider()
    {
        if ($this->statut !== 'confirme') {
            throw new \Exception('Seul un bon de commande confirmé peut être validé');
        }

        DB::beginTransaction();
        try {
            // Simplement changer le statut - pas de vérification de stock ici
            // Le stock sera vérifié et déduit uniquement lors de la livraison
            $updateData = ['statut' => 'valide'];

            // Ajouter valide_par si la colonne existe et si un utilisateur est connecté
            if (\Illuminate\Support\Facades\Schema::hasColumn('bons_commande', 'valide_par') && \Illuminate\Support\Facades\Auth::check()) {
                $updateData['valide_par'] = \Illuminate\Support\Facades\Auth::id();
            }

            $this->update($updateData);

            // Si ce bon de commande a été créé à partir d'un proforma, mettre à jour le proforma
            if ($this->proforma_id) {
                $proforma = Proforma::find($this->proforma_id);
                if ($proforma) {
                    // Mettre à jour le proforma pour indiquer qu'il a été validé via le bon de commande
                    $proformaUpdateData = [
                        'statut' => 'validee',
                        'date_validation' => now(),
                        'converti' => true,
                        'bon_commande_id' => $this->id,
                    ];

                    // Ajouter valide_par si la colonne existe et si un utilisateur est connecté
                    if (\Illuminate\Support\Facades\Schema::hasColumn('proformas', 'valide_par') && \Illuminate\Support\Facades\Auth::check()) {
                        $proformaUpdateData['valide_par'] = \Illuminate\Support\Facades\Auth::id();
                    }

                    $proforma->update($proformaUpdateData);

                    Log::info('Proforma mis à jour lors de la validation du bon de commande', [
                        'proforma_id' => $proforma->id,
                        'bon_commande_id' => $this->id,
                    ]);
                }
            }

            DB::commit();

            Log::info('Bon de commande validé (statut changé uniquement)', [
                'bon_commande_id' => $this->id,
                'note' => 'Le stock sera vérifié et déduit lors de la livraison',
            ]);

            return $this;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation du bon de commande', [
                'bon_commande_id' => $this->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Annuler un bon de commande
     * Permet l'annulation des BC en brouillon, en_attente, ou confirmé
     * Un BC validé peut aussi être annulé (le stock n'est pas encore déduit)
     */
    public function annuler($motif = null)
    {
        // Permettre l'annulation même si validé (le stock n'est pas encore déduit)
        // Le stock sera vérifié et déduit uniquement lors de la livraison

        $updateData = [
            'statut' => 'annulee', // Utiliser 'annulee' pour cohérence avec la base de données
            'motif_annulation' => $motif,
            'date_annulation' => now(),
        ];

        // Ajouter annule_par si la colonne existe et si un utilisateur est connecté
        if (\Illuminate\Support\Facades\Schema::hasColumn('bons_commande', 'annule_par') && \Illuminate\Support\Facades\Auth::check()) {
            $updateData['annule_par'] = \Illuminate\Support\Facades\Auth::id();
        }

        $this->update($updateData);

        return $this;
    }

    /**
     * Convertir le bon de commande en facture
     * Code facture = Code BC avec BC remplacé par FA
     * Référence externe = Numéro du BC
     */
    public function convertirEnFacture()
    {
        DB::beginTransaction();
        try {
            // Générer le code facture à partir du code BC
            // BC0102251012123536 → FA0102251012123536
            $codeFacture = 'FA'.substr($this->code_bon_commande, 2);

            // Créer la facture
            $facture = Facture::create([
                'code_facture' => $codeFacture, // FA au lieu de BC,
                'reference_externe' => $this->code_bon_commande, // Numéro du BC comme référence,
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
                'source_bon_commande_id' => $this->id,
                'statut' => 'validee',
            ]);

            // Copier les lignes avec type_unite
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
                    'type_unite' => $ligne->type_unite ?? 'pack', // ✨ COPIER le type_unite
                    'prix_vente_ht' => $ligne->prix_vente_ht,
                    'remise' => $ligne->remise,
                    'taux_tva' => $ligne->taux_tva,
                    'total_ligne_ht' => $ligne->total_ligne_ht,
                    'total_ligne_ttc' => $ligne->total_ligne_ttc,
                ]);
            }

            // Marquer le bon de commande comme converti
            $this->update([
                'converti' => true,
                'facture_id' => $facture->id,

                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),

            ]);

            DB::commit();

            return $facture;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la conversion du bon de commande en facture', [
                'bon_commande_id' => $this->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Vérifier si le bon de commande est converti
     */
    public function isConverti()
    {
        return $this->converti === true;
    }

    /**
     * Vérifier si le bon de commande est en brouillon
     */
    public function isBrouillon()
    {
        return $this->statut === 'brouillon';
    }

    /**
     * Vérifier si le bon de commande est confirmé
     */
    public function isConfirme()
    {
        return $this->statut === 'confirme';
    }

    /**
     * Vérifier si le bon de commande est validé
     */
    public function isValide()
    {
        return in_array($this->statut, ['valide', 'validee', 'validé', 'validée'], true);
    }

    /**
     * Vérifier si le bon de commande est annulé
     */
    public function isAnnule()
    {
        return in_array($this->statut, ['annule', 'annulee', 'annulé', 'annulée'], true);
    }

    /**
     * Vérifier si le BC provient d'un proforma
     */
    public function estIssuDeProforma(): bool
    {
        return ! is_null($this->proforma_id);
    }

    /**
     * Scope pour les BC issus de proformas
     */
    public function scopeIssusDeProforma($query)
    {
        return $query->whereNotNull('proforma_uuid');
    }

    /**
     * Scope pour les BC créés directement
     */
    public function scopeCreesDirectement($query)
    {
        return $query->whereNull('proforma_uuid');
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a créé le bon de commande
     * Si le bon de commande provient d'un proforma, retourne le code du document de référence
     * Sinon, retourne le nom de l'utilisateur qui a créé le bon de commande
     */
    public function getCreeParNomAttribute()
    {
        try {
            // Si le bon de commande provient d'un proforma, afficher le document de référence
            if ($this->proforma_id) {
                // Essayer d'abord avec la relation proforma si elle est chargée
                if ($this->relationLoaded('proforma') && $this->proforma) {
                    return $this->proforma->code_proforma ?? $this->proforma->code_facture ?? $this->reference_externe ?? '-';
                }

                // Si la relation n'est pas chargée, utiliser reference_externe ou charger le proforma
                if (! empty($this->reference_externe)) {
                    return $this->reference_externe;
                }

                // Charger le proforma pour obtenir son code
                $proforma = Proforma::find($this->proforma_id);
                if ($proforma) {
                    return $proforma->code_proforma ?? $proforma->code_facture ?? '-';
                }

                // Fallback : utiliser reference_externe si disponible
                return $this->reference_externe ?? '-';
            }

            // Si le bon de commande n'est pas issu d'un proforma, afficher le nom de l'utilisateur créateur
            if (! $this->created_by) {
                return '-';
            }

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
            Log::debug('Erreur dans getCreeParNomAttribute BonCommande', [
                'bon_commande_id' => $this->id,
                'proforma_id' => $this->proforma_id,
                'created_by' => $this->created_by,
                'reference_externe' => $this->reference_externe,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a confirmé le bon de commande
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
            Log::debug('Erreur dans getConfirmeParNomAttribute BonCommande', [
                'bon_commande_id' => $this->id,
                'confirme_par' => $this->confirme_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a validé le bon de commande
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
            Log::debug('Erreur dans getValideParNomAttribute BonCommande', [
                'bon_commande_id' => $this->id,
                'valide_par' => $this->valide_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a annulé le bon de commande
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
            Log::debug('Erreur dans getAnnuleParNomAttribute BonCommande', [
                'bon_commande_id' => $this->id,
                'annule_par' => $this->annule_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'confirme_par' => ['uuid' => 'confirme_par_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'proforma_id' => ['uuid' => 'proforma_uuid', 'table' => 'proformas'],
        ];
    }
}
