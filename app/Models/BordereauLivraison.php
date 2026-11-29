<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class BordereauLivraison extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    /**
     * Boot method pour écouter les changements de statut
     */
    protected static function boot()
    {
        parent::boot();

        // Observer la mise à jour du statut
        static::updated(function ($bordereau) {
            // Si le statut vient d'être changé en "livre"
            if ($bordereau->isDirty('statut') && $bordereau->statut === 'livre') {
                // Mettre à jour le statut du bon de commande associé en "valide"
                if ($bordereau->bon_commande_id) {
                    $bonCommande = $bordereau->bonCommande;
                    if ($bonCommande && ! in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
                        $bonCommande->update(['statut' => 'valide']);
                        Log::info('Statut du bon de commande mis à jour automatiquement en "valide" après livraison du bordereau', [
                            'bon_commande_id' => $bonCommande->id,
                            'code_bon_commande' => $bonCommande->code_bon_commande,
                            'bordereau_id' => $bordereau->id,
                            'numero_bordereau' => $bordereau->numero_bordereau,
                        ]);
                    }
                }
            }
        });
    }

    protected $table = 'bordereaux_livraison';

    protected $fillable = [
        'numero_bordereau',
        'date_bordereau',
        'client_id',
        'agence_id',
        'facture_id',
        'bon_commande_id',
        'facture_normale_id',
        'facture_vente_direct_id',
        'source_location_id',
        'type_document',
        'adresse_livraison',
        'contact_livraison',
        'total_articles',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'transporteur_id',
        'date_livraison_prevue',
        'heure_livraison',
        'observations',
        'commentaire_impression',
        'statut',
        'cree_par',
        'valide_par',
        'date_validation',
        'annule_par',
        'date_annulation',
        'motif_annulation',

        'cree_par_uuid',
        'facture_vente_direct_uuid',
        'facture_normale_uuid',
        'bon_commande_uuid',
        'agence_uuid',
        'valide_par_uuid',
        'transporteur_uuid',
        'facture_uuid',
        'annule_par_uuid',
        'client_uuid', ];

    protected $casts = [
        'date_bordereau' => 'date',
        'date_livraison_prevue' => 'date',
        'heure_livraison' => 'datetime',
        'date_validation' => 'datetime',
        'date_annulation' => 'datetime',
        'total_articles' => 'integer',
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_precompte' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
        'facture_vente_direct_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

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
     * Relation avec la facture vente directe
     */
    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(FactureVenteDirect::class, 'facture_uuid', 'facture_id');
    }

    /**
     * Relation avec le bon de commande
     */
    public function bonCommande(): BelongsTo
    {
        return $this->syncBelongsTo(BonCommande::class, 'bon_commande_uuid', 'bon_commande_id');
    }

    /**
     * Relation avec la facture normale
     */
    public function factureNormale(): BelongsTo
    {
        return $this->syncBelongsTo(Facture::class, 'facture_normale_uuid', 'facture_normale_id');
    }

    public function locationSource()
    {
        return $this->syncBelongsTo(Location::class, 'source_location_uuid', 'source_location_id');
    }

    /**
     * Relation avec la facture vente directe
     */
    public function factureVenteDirecte(): BelongsTo
    {
        return $this->syncBelongsTo(FactureVenteDirect::class, 'facture_vente_direct_uuid', 'facture_vente_direct_id');
    }

    /**
     * Obtenir le document source (peu importe le type)
     */
    public function getDocumentSourceAttribute()
    {
        switch ($this->type_document) {
            case 'facture_vente_directe':
                return $this->factureVenteDirecte;
            case 'bon_commande':
                return $this->bonCommande;
            case 'facture_normale':
                return $this->factureNormale;
            default:
                return null;
        }
    }

    /**
     * Relation avec le transporteur
     */
    public function transporteur(): BelongsTo
    {
        return $this->syncBelongsTo(Transporteur::class, 'transporteur_uuid', 'transporteur_id');
    }

    /**
     * Relation avec les articles du bordereau
     */
    public function articles(): HasMany
    {
        return $this->syncHasMany(LigneBordereauLivraison::class, 'bordereau_livraison_uuid', 'bordereau_livraison_id');
    }

    /**
     * Relation avec les livraisons
     */
    public function livraisons(): HasMany
    {
        return $this->syncHasMany(Livraison::class, 'bordereau_uuid', 'bordereau_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé le bordereau
     */
    public function creeur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'cree_par_uuid', 'cree_par');
    }

    /**
     * Relation avec l'utilisateur qui a validé
     */
    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé
     */
    public function annuleur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'annule_par_uuid', 'annule_par');
    }

    /**
     * Scope pour les bordereaux validés
     */
    public function scopeValide($query)
    {
        return $query->where('statut', 'valide');
    }

    /**
     * Scope pour les bordereaux en attente
     */
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users'],
            'facture_vente_direct_id' => ['uuid' => 'facture_vente_direct_uuid', 'table' => 'facture_vente_directs'],
            'facture_normale_id' => ['uuid' => 'facture_normale_uuid', 'table' => 'factures'],
            'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'transporteur_id' => ['uuid' => 'transporteur_uuid', 'table' => 'transporteurs'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'facture_vente_directs'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
        ];
    }
}
