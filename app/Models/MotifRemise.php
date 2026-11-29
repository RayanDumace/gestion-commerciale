<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MotifRemise extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'motifs_remise';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie',
        'icone',
        'couleur',
        'actif',
        'ordre',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    // Relations
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by_uuid', 'uuid');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by_uuid', 'uuid');
    }

    public function remises(): BelongsToMany
    {
        return $this->belongsToMany(Remise::class, 'remise_motif', 'motif_remise_uuid', 'remise_uuid', 'uuid', 'uuid')
            ->withTimestamps();
    }

    // Scopes
    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function scopeParCategorie(Builder $query, string $categorie): Builder
    {
        return $query->where('categorie', $categorie);
    }

    public function scopeOrdonnes(Builder $query): Builder
    {
        // Utiliser orderByRaw avec COALESCE pour gérer les valeurs null de la colonne ordre
        // Si la colonne ordre n'existe pas, Laravel générera une erreur SQL que le contrôleur capturera
        return $query->orderByRaw('COALESCE(ordre, 999999) ASC')->orderBy('libelle', 'ASC');
    }

    // Accesseurs pour l'affichage
    public function getCategorieLabelAttribute(): string
    {
        $categorie = $this->categorie ?? 'autre';

        return match ($categorie) {
            'fidelite' => '👥 Fidélité',
            'promotion' => '🌺 Promotion',
            'volume' => '📦 Volume',
            'nouveau' => '🎉 Nouveau Client',
            'paiement' => '💵 Paiement',
            'gros_client' => '🏢 Gros Client',
            'distributeur' => '🚚 Distributeur',
            'correction' => '🔧 Correction',
            'negociation' => '🤝 Négociation',
            'autre' => '📝 Autre',
            default => '❓ Inconnu'
        };
    }

    public function getCategorieClassAttribute(): string
    {
        $categorie = $this->categorie ?? 'autre';

        return match ($categorie) {
            'fidelite' => 'bg-blue-100 text-blue-800',
            'promotion' => 'bg-green-100 text-green-800',
            'volume' => 'bg-purple-100 text-purple-800',
            'nouveau' => 'bg-yellow-100 text-yellow-800',
            'paiement' => 'bg-green-100 text-green-800',
            'gros_client' => 'bg-orange-100 text-orange-800',
            'distributeur' => 'bg-red-100 text-red-800',
            'correction' => 'bg-gray-100 text-gray-800',
            'negociation' => 'bg-blue-100 text-blue-800',
            'autre' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    public function getCouleurClassAttribute(): string
    {
        $couleur = $this->couleur ?? 'gray';

        return match ($couleur) {
            'blue' => 'bg-blue-100 text-blue-800 border-blue-200',
            'green' => 'bg-green-100 text-green-800 border-green-200',
            'purple' => 'bg-purple-100 text-purple-800 border-purple-200',
            'yellow' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'orange' => 'bg-orange-100 text-orange-800 border-orange-200',
            'red' => 'bg-red-100 text-red-800 border-red-200',
            'gray' => 'bg-gray-100 text-gray-800 border-gray-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200'
        };
    }

    public function getAffichageCompletAttribute(): string
    {
        $icone = $this->icone ?? '';
        $libelle = $this->libelle ?? '';

        return trim($icone.' '.$libelle);
    }

    // Méthodes utilitaires
    public function getNombreRemisesAttribute(): int
    {
        return $this->remises()->count();
    }

    public function estUtilise(): bool
    {
        return $this->remises()->exists();
    }

    // Méthodes statiques pour les catégories
    public static function getCategories(): array
    {
        return [
            'fidelite' => '👥 Fidélité',
            'promotion' => '🌺 Promotion',
            'volume' => '📦 Volume',
            'nouveau' => '🎉 Nouveau Client',
            'paiement' => '💵 Paiement',
            'gros_client' => '🏢 Gros Client',
            'distributeur' => '🚚 Distributeur',
            'correction' => '🔧 Correction',
            'negociation' => '🤝 Négociation',
            'autre' => '📝 Autre',
        ];
    }

    public static function getCouleurs(): array
    {
        return [
            'blue' => '🔵 Bleu',
            'green' => '🟢 Vert',
            'purple' => '🟣 Violet',
            'yellow' => '🟡 Jaune',
            'orange' => '🟠 Orange',
            'red' => '🔴 Rouge',
            'gray' => '⚫ Gris',
        ];
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
