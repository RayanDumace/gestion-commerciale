<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TauxRemise extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'remises';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'type_remise',
        'taux_remise',
        'categorie_client',
        'montant_minimum',
        'montant_maximum',
        'date_debut',
        'date_fin',
        'actif',
        'compte_comptable',
        'notes',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'taux_remise' => 'decimal:2',
        'montant_minimum' => 'decimal:2',
        'montant_maximum' => 'decimal:2',
        'actif' => 'boolean',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    // Relations
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function modificateur(): BelongsTo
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
        return $query->where('type_remise', $type);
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
    public function getTypeRemiseLabelAttribute(): string
    {
        $labels = [
            'pourcentage' => '📊 Pourcentage',
            'montant_fixe' => '💰 Montant fixe',
            'quantite' => '📦 Par quantité',
        ];

        return $labels[$this->type_remise] ?? $this->type_remise;
    }

    public function getTypeRemiseClassAttribute(): string
    {
        $classes = [
            'pourcentage' => 'bg-blue-100 text-blue-800',
            'montant_fixe' => 'bg-green-100 text-green-800',
            'quantite' => 'bg-purple-100 text-purple-800',
        ];

        return $classes[$this->type_remise] ?? 'bg-gray-100 text-gray-800';
    }

    public function getCategorieClientLabelAttribute(): string
    {
        $labels = [
            'particulier' => '👤 Particulier',
            'professionnel' => '🏢 Professionnel',
            'gros_client' => '📦 Gros Client',
            'distributeur' => '🛒 Distributeur',
            'tous' => '🌍 Tous',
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

    public function calculerRemise(float $montant, int $quantite = 1): float
    {
        if (! $this->estValide()) {
            return 0;
        }

        switch ($this->type_remise) {
            case 'pourcentage':
                return $montant * ($this->taux_remise / 100);

            case 'montant_fixe':
                return $this->taux_remise;

            case 'quantite':
                return $this->taux_remise * $quantite;

            default:
                return 0;
        }
    }

    public function estApplicablePourMontant(float $montant): bool
    {
        if ($this->montant_minimum && $montant < $this->montant_minimum) {
            return false;
        }

        if ($this->montant_maximum && $montant > $this->montant_maximum) {
            return false;
        }

        return true;
    }

    public function estApplicablePourCategorie(string $categorie): bool
    {
        return $this->categorie_client === $categorie || $this->categorie_client === 'tous';
    }

    public function getMontantRemiseFormateAttribute(): string
    {
        switch ($this->type_remise) {
            case 'pourcentage':
                return $this->taux_remise.'%';

            case 'montant_fixe':
                return number_format($this->taux_remise, 2, ',', ' ').' FCFA';

            case 'quantite':
                return number_format($this->taux_remise, 2, ',', ' ').' FCFA/unité';

            default:
                return $this->taux_remise;
        }
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
