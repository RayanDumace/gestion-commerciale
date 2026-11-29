<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncPivotKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Remise extends Model
{
    use HasSyncUuid, ResolvesSyncPivotKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'taux_remise',
        'type_remise',
        'categorie_client',
        'actif',
        'date_debut',
        'date_fin',
        'montant_minimum',
        'montant_maximum',
        'quantite_minimum',
        'quantite_maximum',
        'cumulable',
        'compte_comptable',
        'notes',
        'created_by',
        'updated_by',
        'created_by_uuid',
        'updated_by_uuid',
    ];

    protected $casts = [
        'taux_remise' => 'decimal:2',
        'actif' => 'boolean',
        'date_debut' => 'date',
        'date_fin' => 'date',
        'montant_minimum' => 'decimal:2',
        'montant_maximum' => 'decimal:2',
        'cumulable' => 'boolean',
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

    public function motifs(): BelongsToMany
    {
        return $this->syncBelongsToMany(
            MotifRemise::class,
            'remise_motif',
            'remise_uuid',
            'motif_remise_uuid'
        )->withTimestamps();
    }

    // Scopes
    protected function uuidForeignKeyMap(): array
    {
        return [
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
        ];
    }

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function scopeParType(Builder $query, string $type): Builder
    {
        return $query->where('type_remise', $type);
    }

    public function scopeParCategorieClient(Builder $query, string $categorie): Builder
    {
        return $query->where('categorie_client', $categorie);
    }

    public function scopeValides(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('date_debut')
                ->orWhere('date_debut', '<=', now());
        })->where(function ($q) {
            $q->whereNull('date_fin')
                ->orWhere('date_fin', '>=', now());
        });
    }

    // Accesseurs pour l'affichage
    public function getTypeRemiseLabelAttribute(): string
    {
        return match ($this->type_remise) {
            'pourcentage' => '📊 Pourcentage',
            'montant_fixe' => '💰 Montant Fixe',
            'quantite' => '📦 Quantité',
            default => '❓ Inconnu'
        };
    }

    public function getTypeRemiseClassAttribute(): string
    {
        return match ($this->type_remise) {
            'pourcentage' => 'bg-blue-100 text-blue-800',
            'montant_fixe' => 'bg-green-100 text-green-800',
            'quantite' => 'bg-purple-100 text-purple-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    public function getCategorieClientLabelAttribute(): string
    {
        return match ($this->categorie_client) {
            'particulier' => '👤 Particulier',
            'professionnel' => '🏢 Professionnel',
            'gros_client' => '🏭 Gros Client',
            'distributeur' => '🚚 Distributeur',
            'tous' => '🌍 Tous',
            default => '❓ Inconnu'
        };
    }

    public function getCategorieClientClassAttribute(): string
    {
        return match ($this->categorie_client) {
            'particulier' => 'bg-blue-100 text-blue-800',
            'professionnel' => 'bg-green-100 text-green-800',
            'gros_client' => 'bg-purple-100 text-purple-800',
            'distributeur' => 'bg-orange-100 text-orange-800',
            'tous' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    public function getStatutAttribute(): string
    {
        if (! $this->actif) {
            return 'Inactif';
        }

        if ($this->date_fin && $this->date_fin < now()) {
            return 'Expiré';
        }

        if ($this->date_debut && $this->date_debut > now()) {
            return 'En attente';
        }

        return 'Actif';
    }

    public function getStatutClassAttribute(): string
    {
        return match ($this->statut) {
            'Actif' => 'bg-green-100 text-green-800',
            'Inactif' => 'bg-red-100 text-red-800',
            'En attente' => 'bg-yellow-100 text-yellow-800',
            'Expiré' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    // Méthodes métier
    public function estValide(): bool
    {
        if (! $this->actif) {
            return false;
        }

        if ($this->date_debut && $this->date_debut > now()) {
            return false;
        }

        if ($this->date_fin && $this->date_fin < now()) {
            return false;
        }

        return true;
    }

    public function calculerRemise(float $montantHT, int $quantite = 1): float
    {
        if (! $this->estValide()) {
            return 0;
        }

        // Vérifier les conditions de montant
        if ($this->montant_minimum && $montantHT < $this->montant_minimum) {
            return 0;
        }

        if ($this->montant_maximum && $montantHT > $this->montant_maximum) {
            return 0;
        }

        // Vérifier les conditions de quantité
        if ($this->quantite_minimum && $quantite < $this->quantite_minimum) {
            return 0;
        }

        if ($this->quantite_maximum && $quantite > $this->quantite_maximum) {
            return 0;
        }

        // Calculer la remise selon le type
        return match ($this->type_remise) {
            'pourcentage' => ($montantHT * $this->taux_remise) / 100,
            'montant_fixe' => $this->taux_remise,
            'quantite' => $this->taux_remise * $quantite,
            default => 0
        };
    }

    public function getMontantRemiseFormateAttribute(): string
    {
        return match ($this->type_remise) {
            'pourcentage' => $this->taux_remise.'%',
            'montant_fixe' => number_format($this->taux_remise, 2).' FCFA',
            'quantite' => $this->taux_remise.' FCFA/unité',
            default => $this->taux_remise
        };
    }

    public function getMotifsListeAttribute(): string
    {
        return $this->motifs->pluck('libelle')->implode(', ');
    }

    public function getMotifsAffichageAttribute(): string
    {
        return $this->motifs->map(function ($motif) {
            return $motif->icone.' '.$motif->libelle;
        })->implode(', ');
    }
}
