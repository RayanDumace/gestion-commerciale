<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Magasinier extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'magasiniers';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'matricule',
        'agence_id',
        'statut',
        'role',
        'date_affectation',
        'notes',

        'agence_uuid', ];

    protected $casts = [
        'date_affectation' => 'date',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'role' => 'magasinier',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence()
    {
        return $this->belongsTo(Agence::class, 'agence_uuid', 'uuid');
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
     * Accesseur pour le nom complet
     */
    public function getNomCompletAttribute()
    {
        return trim($this->nom.' '.$this->prenom);
    }

    /**
     * Accesseur pour les initiales
     */
    public function getInitialsAttribute()
    {
        $nom = strtoupper(substr($this->nom, 0, 1));
        $prenom = $this->prenom ? strtoupper(substr($this->prenom, 0, 1)) : '';

        return $nom.$prenom;
    }

    /**
     * Scope pour les magasiniers actifs
     */
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    /**
     * Scope pour filtrer par agence
     */
    public function scopeParAgence($query, $agenceId)
    {
        return $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
        ];
    }
}
