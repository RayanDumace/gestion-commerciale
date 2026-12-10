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
        'code_client',
        'nom',
        'raison_sociale',
        'abrege',
        'sigle',
        'type',
        'forme_juridique',
        'secteur_activite',
        'date_creation_entreprise',
        'capital_social',
        'categorie',
        'remise',
        'commercial',
        'transporteur',
        'adresse',
        'ville_id',
        'ville_uuid',
        'pays',
        'region',
        'departement',
        'quartier',
        'rue',
        'code_postal',
        'lieu_de_livraison',
        'telephone',
        'telephone_2',
        'whatsapp',
        'fax',
        'email',
        'site_web',
        'nui',
        'siret',
        'numero_contribuable',
        'rcc',
        'num_cnps',
        'statut_client',
        'langue',
        'devise',
        'reference_externe',
        'compte_auxiliaire',
        'compte_collectif',
        'compte_collectif_libelle',
        'notes_internes',
        'bp',
        'info_libre_facture',
        'mode_livraison',
        'categorie_comptable',
        'solde',
        'solde_actuel',
        'encours',
        'delai_echeance',
        'credit',
        'credit_utilise',
        'plafond_credit',
        'statut_credit',
        'blocage_automatique',
        'taux_tva_id',
        'taux_tva_uuid',
        'taux_precompte_id',
        'taux_precompte_uuid',
        'is_export',
        'tarif_categorie',
        'type_remise',
        'remise_max',
        'majoration',
        'mode_paiement',
        'devise_tarif',
        'incoterm',
        'minimum_commande',
        'franco_de_port',
        'grille_tarifaire',
        'mode_reglement',
        'conditions_paiement',
        'escompte_paiement',
        'penalite_retard',
        'banque',
        'rib',
        'iban',
        'numero_compte_bancaire',
        'assurance_credit',
        'organisme_assurance',
        'garantie',
        'depot_garantie',
        'chiffre_affaires_annuel',
        'date_derniere_transaction',
        'date_derniere_relance',
        'created_by',
        'created_by_uuid',
        'updated_by',
        'updated_by_uuid',
        'nom_contact',
        'tel_contact',
        'contact_fonction',
        'adresse_contact',
        'mail_contact',
        'contact_2_nom',
        'contact_2_tel',
        'contact_2_email',
        'adresse_facturation',
        'coordonnees_gps',
    ];

    protected $casts = [
        'remise' => 'decimal:2',
        'solde' => 'decimal:2',
        'solde_actuel' => 'decimal:2',
        'encours' => 'decimal:2',
        'credit' => 'decimal:2',
        'credit_utilise' => 'decimal:2',
        'plafond_credit' => 'decimal:2',
        'delai_echeance' => 'integer',
        'is_export' => 'boolean',
        'capital_social' => 'decimal:2',
        'date_creation_entreprise' => 'date',
        'remise_max' => 'decimal:2',
        'majoration' => 'decimal:2',
        'minimum_commande' => 'decimal:2',
        'franco_de_port' => 'boolean',
        'escompte_paiement' => 'decimal:2',
        'penalite_retard' => 'decimal:2',
        'blocage_automatique' => 'boolean',
        'assurance_credit' => 'boolean',
        'depot_garantie' => 'decimal:2',
        'chiffre_affaires_annuel' => 'decimal:2',
        'date_derniere_transaction' => 'date',
        'date_derniere_relance' => 'date',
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
