<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TauxTva extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'taux_tva',
        'type_tva',
        'categorie_taxe',
        'nature_calcul',
        'montant_fixe',
        'action_taxe',
        'regime_tva',
        'taux_assujettissement',
        'perimetre',
        'actif',
        'date_debut',
        'date_fin',
        'compte_comptable',
        'compte_taxe_numero',
        'compte_taxe_libelle',
        'comptes_application',
        'notes',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'taux_tva' => 'decimal:2',
        'montant_fixe' => 'decimal:2',
        'taux_assujettissement' => 'decimal:2',
        'comptes_application' => 'array',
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
        return $query->where('type_tva', $type);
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
    public function getTypeTvaLabelAttribute(): string
    {
        $labels = [
            'standard' => '🟢 Standard',
            'reduit' => '🟡 Réduit',
            'super_reduit' => '🟠 Super Réduit',
            'zero' => '⚪ Zéro',
            'exonere' => '🔵 Exonéré',
        ];

        return $labels[$this->type_tva] ?? $this->type_tva;
    }

    public function getTypeTvaClassAttribute(): string
    {
        $classes = [
            'standard' => 'bg-green-100 text-green-800',
            'reduit' => 'bg-yellow-100 text-yellow-800',
            'super_reduit' => 'bg-orange-100 text-orange-800',
            'zero' => 'bg-gray-100 text-gray-800',
            'exonere' => 'bg-blue-100 text-blue-800',
        ];

        return $classes[$this->type_tva] ?? 'bg-gray-100 text-gray-800';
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

        return '✅ Actif';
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
            return 'bg-orange-100 text-orange-800';
        }

        return 'bg-green-100 text-green-800';
    }

    // Méthodes métier
    public function estValide(): bool
    {
        if (! $this->actif) {
            return false;
        }

        $now = now()->toDateString();

        if ($this->date_debut && $this->date_debut > $now) {
            return false;
        }

        if ($this->date_fin && $this->date_fin < $now) {
            return false;
        }

        return true;
    }

    public function calculerTVA(float $montantHT): float
    {
        return $montantHT * ($this->taux_tva / 100);
    }

    public function calculerMontantTTC(float $montantHT): float
    {
        return $montantHT + $this->calculerTVA($montantHT);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
