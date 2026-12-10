<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use App\Traits\Loggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commercial extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, Loggable, SyncsUuidForeignKeys;

    protected $table = 'commerciaux';

    protected $fillable = [
        'code',
        'nom',
        'prenom',
        'email',
        'telephone',
        'telephone_portable',
        'matricule',
        'date_embauche',
        'statut',
        'poste',
        'departement',
        'superviseur',
        'adresse',
        'ville',
        'pays',
        'zone_geographique',
        'agence_id',
        'agence_uuid',
        'commission_base',
        'commission_supplementaire',
        'objectif_mensuel',
        'objectif_annuel',
        'chiffre_affaires_actuel',
        'banque',
        'numero_compte',
        'code_banque',
        'numero_cni',
        'date_naissance',
        'lieu_naissance',
        'sexe',
        'notes',
        'competences',
        'langues_parlees',
        'vehicule_personnel',
        'permis_conduire',
        'contact_urgence_nom',
        'contact_urgence_telephone',
        'contact_urgence_relation',
    ];

    protected $casts = [
        'date_embauche' => 'date',
        'date_naissance' => 'date',
        'commission_base' => 'decimal:2',
        'commission_supplementaire' => 'decimal:2',
        'objectif_mensuel' => 'decimal:2',
        'objectif_annuel' => 'decimal:2',
        'chiffre_affaires_actuel' => 'decimal:2',
        'vehicule_personnel' => 'boolean',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'pays' => 'Cameroun',
        'commission_base' => 0,
        'commission_supplementaire' => 0,
        'objectif_mensuel' => 0,
        'objectif_annuel' => 0,
        'chiffre_affaires_actuel' => 0,
        'vehicule_personnel' => false,
    ];

    /**
     * Les accesseurs à inclure dans les tableaux/JSON
     */
    protected $appends = [
        'nom_complet',
        'statut_label',
        'sexe_label',
        'age',
        'anciennete',
        'realisation_mensuelle',
        'commission_totale',
    ];

    /**
     * Accesseur pour le nom complet
     */
    public function getNomCompletAttribute()
    {
        $nom = $this->nom ?? '';
        $prenom = $this->prenom ?? '';
        $nomComplet = trim($nom.' '.$prenom);

        return $nomComplet ?: $nom ?: $prenom ?: 'Non renseigné';
    }

    /**
     * Accesseur pour le statut en français
     */
    public function getStatutLabelAttribute()
    {
        $labels = [
            'actif' => 'Actif',
            'inactif' => 'Inactif',
            'en_conge' => 'En congé',
            'licencie' => 'Licencié',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    /**
     * Accesseur pour le sexe en français
     */
    public function getSexeLabelAttribute()
    {
        $labels = [
            'M' => 'Masculin',
            'F' => 'Féminin',
        ];

        return $labels[$this->sexe] ?? $this->sexe;
    }

    /**
     * Calculer l'âge du commercial
     */
    public function getAgeAttribute()
    {
        if (! $this->date_naissance) {
            return null;
        }

        return $this->date_naissance->age;
    }

    /**
     * Calculer l'ancienneté
     */
    public function getAncienneteAttribute()
    {
        if (! $this->date_embauche) {
            return null;
        }

        return $this->date_embauche->diffInYears(now());
    }

    /**
     * Calculer le pourcentage de réalisation de l'objectif mensuel
     */
    public function getRealisationMensuelleAttribute()
    {
        if ($this->objectif_mensuel <= 0) {
            return 0;
        }

        return ($this->chiffre_affaires_actuel / $this->objectif_mensuel) * 100;
    }

    /**
     * Calculer la commission totale
     */
    public function getCommissionTotaleAttribute()
    {
        return $this->commission_base + $this->commission_supplementaire;
    }

    /**
     * Relations
     */
    public function factures()
    {
        return $this->hasMany(FactureVenteDirect::class, 'commercial_uuid', 'uuid')
            ->where('type_document', 'facture');
    }

    public function proformas()
    {
        return $this->hasMany(FactureVenteDirect::class, 'commercial_uuid', 'uuid')
            ->where('type_document', 'proforma');
    }

    public function clients()
    {
        return $this->hasMany(Client::class, 'commercial', 'nom');
    }

    public function agence()
    {
        $foreignKey = \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'agence_uuid') ? 'agence_uuid' : 'agence_id';
        $ownerKey = $foreignKey === 'agence_uuid' ? 'uuid' : 'id';

        return $this->belongsTo(Agence::class, $foreignKey, $ownerKey);
    }

    /**
     * Relation morphOne vers User (authentification)
     */
    public function user()
    {
        $columns = User::authenticatableColumns();

        return $this->morphOne(User::class, 'authenticatable', 'authenticatable_type', $columns['key'], $columns['owner_key']);
    }

    /**
     * Scopes
     */
    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeParZone($query, $zone)
    {
        return $query->where('zone_geographique', $zone);
    }

    public function scopeParDepartement($query, $departement)
    {
        return $query->where('departement', $departement);
    }

    public function scopeAvecVehicule($query)
    {
        return $query->where('vehicule_personnel', true);
    }

    /**
     * Méthodes métier
     */
    public function mettreAJourChiffreAffaires($montant)
    {
        $this->increment('chiffre_affaires_actuel', $montant);
    }

    public function reinitialiserChiffreAffaires()
    {
        $this->update(['chiffre_affaires_actuel' => 0]);
    }

    public function estActif()
    {
        return $this->statut === 'actif';
    }

    public function peutVendre()
    {
        return $this->statut === 'actif' || $this->statut === 'en_conge';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
        ];
    }
}
