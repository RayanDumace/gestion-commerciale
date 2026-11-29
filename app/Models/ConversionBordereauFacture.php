<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversionBordereauFacture extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'conversions_bordereau_factures';

    protected $fillable = [
        'bordereau_id',
        'facture_id',
        'vendeur_id',
        'mode_paiement_id',
        'agence_id',
        'date_conversion',
        'date_facture',
        'date_echeance',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'remise',
        'conditions_paiement',
        'observations',
        'statut',

        'facture_uuid',
        'bordereau_uuid',
        'vendeur_uuid',
        'mode_paiement_uuid',
        'agence_uuid', ];

    protected $casts = [
        'date_conversion' => 'date',
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
        'remise' => 'decimal:2',
    ];

    /**
     * Relation avec le bordereau
     */
    public function bordereau(): BelongsTo
    {
        return $this->syncBelongsTo(
            BordereauLivraison::class,
            'bordereau_uuid',
            'bordereau_id',
        );
    }

    /**
     * Relation avec la facture (table factures)
     */
    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(
            Facture::class,
            'facture_uuid',
            'facture_id',
        );
    }

    /**
     * Relation avec le vendeur
     */
    public function vendeur(): BelongsTo
    {
        return $this->syncBelongsTo(
            Vendeur::class,
            'vendeur_uuid',
            'vendeur_id',
        );
    }

    /**
     * Relation avec le mode de paiement
     */
    public function modePaiement(): BelongsTo
    {
        return $this->syncBelongsTo(
            ModePaiement::class,
            'mode_paiement_uuid',
            'mode_paiement_id',
        );
    }

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(
            Agence::class,
            'agence_uuid',
            'agence_id',
        );
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'bordereau_id' => ['uuid' => 'bordereau_uuid', 'table' => 'bordereaux_livraison'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
        ];
    }
}
