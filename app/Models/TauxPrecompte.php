<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TauxPrecompte extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'taux_precompte',
        'type_precompte',
        'categorie_client',
        'montant_minimum',
        'montant_maximum',
        'actif',
        'date_debut',
        'date_fin',
        'compte_comptable',
        'notes',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'taux_precompte' => 'decimal:2',
        'montant_minimum' => 'decimal:2',
        'montant_maximum' => 'decimal:2',
        'actif' => 'boolean',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    // Relations
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_uuid', 'uuid');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type_precompte', $type);
    }

    public function scopeParCategorie($query, $categorie)
    {
        return $query->where('categorie_client', $categorie);
    }

    public function scopeValides($query)
    {
        $now = now()->toDateString();

        return $query->where(function ($q) use ($now) {
            $q->whereNull('date_debut')
                ->orWhere('date_debut', '<=', $now);
        })->where(function ($q) use ($now) {
            $q->whereNull('date_fin')
                ->orWhere('date_fin', '>=', $now);
        });
    }

    // Accesseurs
    public function getTypePrecompteLabelAttribute(): string
    {
        $labels = [
            'standard' => '🟢 Standard',
            'reduit' => '🟡 Réduit',
            'exonere' => '🔵 Exonéré',
            'special' => '🟠 Spécial',
        ];

        return $labels[$this->type_precompte] ?? $this->type_precompte;
    }

    public function getTypePrecompteClassAttribute(): string
    {
        $classes = [
            'standard' => 'bg-green-100 text-green-800',
            'reduit' => 'bg-yellow-100 text-yellow-800',
            'exonere' => 'bg-blue-100 text-blue-800',
            'special' => 'bg-orange-100 text-orange-800',
        ];

        return $classes[$this->type_precompte] ?? 'bg-gray-100 text-gray-800';
    }

    public function getCategorieClientLabelAttribute(): string
    {
        $labels = [
            'particulier' => '👤 Particulier',
            'professionnel' => '🏢 Professionnel',
            'gros_client' => '🏭 Gros Client',
            'distributeur' => '🚚 Distributeur',
            'tous' => '🌐 Tous',
        ];

        return $labels[$this->categorie_client] ?? $this->categorie_client;
    }

    public function getStatutAttribute(): string
    {
        if (! $this->actif) {
            return '🔴 Inactif';
        }

        $now = now()->toDateString();

        if ($this->date_debut && $this->date_debut > $now) {
            return '⏳ En attente';
        }

        if ($this->date_fin && $this->date_fin < $now) {
            return '⏰ Expiré';
        }

        return '🟢 Actif';
    }

    public function getStatutClassAttribute(): string
    {
        if (! $this->actif) {
            return 'bg-red-100 text-red-800';
        }

        $now = now()->toDateString();

        if ($this->date_debut && $this->date_debut > $now) {
            return 'bg-yellow-100 text-yellow-800';
        }

        if ($this->date_fin && $this->date_fin < $now) {
            return 'bg-gray-100 text-gray-800';
        }

        return 'bg-green-100 text-green-800';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
