<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncPivotKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Caissier extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncPivotKeys, SyncsUuidForeignKeys;

    protected $table = 'caissiers';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'matricule',
        'agence_id',
        'statut',
        'role',
        'limite_journaliere',
        'date_affectation',
        'notes',

        'agence_uuid', ];

    protected $casts = [
        'date_affectation' => 'date',
        'limite_journaliere' => 'decimal:2',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'role' => 'caissier',
        'limite_journaliere' => 0,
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
     * Relation historique 1-1 conservée pour compatibilité.
     * La source de vérité est désormais la relation many-to-many `caisses()`.
     */
    public function caisse()
    {
        return $this->hasOne(Caisse::class, 'caissier_uuid', 'uuid');
    }

    /**
     * Caisses attribuées au caissier.
     */
    public function caisses()
    {
        return $this->syncBelongsToMany(
            Caisse::class,
            'caissier_caisse',
            'caissier_uuid',
            'caisse_uuid',
            ['is_principale']
        )->withTimestamps();
    }

    /**
     * Caisse principale du caissier.
     */
    public function caissePrincipale()
    {
        return $this->caisses()->wherePivot('is_principale', true);
    }

    /**
     * IDs des caisses attribuées.
     *
     * @return array<int, int>
     */
    public function getAssignedCaisseIds(): array
    {
        if ($this->relationLoaded('caisses')) {
            return $this->caisses->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        }

        return $this->caisses()->pluck('caisses.id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Vérifie si le caissier a au moins une caisse attribuée.
     */
    public function hasAssignedCaisses(): bool
    {
        if ($this->relationLoaded('caisses')) {
            return $this->caisses->isNotEmpty();
        }

        return $this->caisses()->exists();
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
     * Scope pour les caissiers actifs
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
        $column = UuidForeignKeyResolver::columnFor('caissiers', 'agence_id');
        $value = str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::pivotValue('caissiers', $column, 'agences', $agenceId)
            : UuidForeignKeyResolver::idForUuid('agences', $agenceId);

        return $query->where($column, $value);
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
