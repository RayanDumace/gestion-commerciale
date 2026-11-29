<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code',
        'nom',
        'abrege',
        'type',
        'categorie',
        'remise',
        'commercial',
        'transporteur',
        'adresse',
        'ville_id',
        'ville_uuid',
        'lieu_de_livraison',
        'telephone',
        'email',
        'nui',
        'rcc',
        'bp',
        'info_libre_facture',
        'mode_livraison',
        'categorie_comptable',
        'solde',
        'delai_echeance',
        'credit',
        'plafond_credit',
        'taux_tva_id',
        'taux_tva_uuid',
        'taux_precompte_id',
        'taux_precompte_uuid',
        'is_export',
        'created_by',
        'created_by_uuid',
        'updated_by',
        'updated_by_uuid',
        'nom_contact',
        'tel_contact',
        'adresse_contact',
        'mail_contact',
    ];

    protected $casts = [
        'remise' => 'decimal:2',
        'solde' => 'decimal:2',
        'credit' => 'decimal:2',
        'plafond_credit' => 'decimal:2',
        'delai_echeance' => 'integer',
        'is_export' => 'boolean',
    ];

    protected $attributes = [
        'remise' => 0,
        'solde' => 0,
        'credit' => 0,
        'plafond_credit' => 0,
        'delai_echeance' => 30,
        'is_export' => false,
    ];

    /**
     * Relation avec les factures vente direct (ancien système)
     */
    public function factures()
    {
        return $this->syncHasMany(FactureVenteDirect::class, 'client_uuid', 'client_id');
    }

    /**
     * Relation avec les factures (nouveau système)
     */
    public function facturesTable()
    {
        return $this->syncHasMany(Facture::class, 'client_uuid', 'client_id');
    }

    /**
     * Relation avec le taux de TVA
     */
    public function tauxTva()
    {
        return $this->syncBelongsTo(TauxTva::class, 'taux_tva_uuid', 'taux_tva_id');
    }

    /**
     * Relation avec le taux de précompte
     */
    public function tauxPrecompte()
    {
        return $this->syncBelongsTo(TauxPrecompte::class, 'taux_precompte_uuid', 'taux_precompte_id');
    }

    /**
     * Relation avec la ville
     */
    public function ville()
    {
        return $this->syncBelongsTo(Ville::class, 'ville_uuid', 'ville_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé le client
     */
    public function createdBy()
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié le client
     */
    public function updatedBy()
    {
        return $this->syncBelongsTo(User::class, 'updated_by_uuid', 'updated_by');
    }

    /**
     * Accesseur pour le type de client
     */
    public function getTypeLabelAttribute()
    {
        $labels = [
            'societe' => 'Société',
            'commercial' => 'Commercial',
            'comptoire' => 'Comptoire',
        ];

        return $labels[$this->type] ?? $this->type;
    }

    /**
     * Accesseur pour le nom de l'utilisateur créateur
     */
    public function getCreatedByNameAttribute()
    {
        return $this->createdBy ? $this->createdBy->name : null;
    }

    /**
     * Accesseur pour le nom de l'utilisateur modificateur
     */
    public function getUpdatedByNameAttribute()
    {
        return $this->updatedBy ? $this->updatedBy->name : null;
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour les clients actifs (avec code)
     */
    public function scopeActifs($query)
    {
        return $query->whereNotNull('code');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ville_id' => ['uuid' => 'ville_uuid', 'table' => 'villes'],
            'taux_tva_id' => ['uuid' => 'taux_tva_uuid', 'table' => 'taux_tvas'],
            'taux_precompte_id' => ['uuid' => 'taux_precompte_uuid', 'table' => 'taux_precomptes'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
        ];
    }
}
