<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeAvoir extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'types_avoir';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie',
        'actif',
        'exige_justificatif',
        'exige_autorisation',
        'delai_maximum_jours',
        'montant_minimum',
        'montant_maximum',
        'compte_comptable',
        'journal_comptable',
        'ordre_affichage',
        'couleur',
        'icone',
        'parametres_specifiques',
        'notes_internes',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'actif' => 'boolean',
        'exige_justificatif' => 'boolean',
        'exige_autorisation' => 'boolean',
        'delai_maximum_jours' => 'integer',
        'montant_minimum' => 'decimal:2',
        'montant_maximum' => 'decimal:2',
        'ordre_affichage' => 'integer',
        'parametres_specifiques' => 'array',
    ];

    // Relations
    public function avoirs(): HasMany
    {
        return $this->hasMany(Avoir::class, 'motif', 'code');
    }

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

    public function scopeParCategorie($query, $categorie)
    {
        return $query->where('categorie', $categorie);
    }

    public function scopeParOrdre($query)
    {
        return $query->orderBy('ordre_affichage')->orderBy('libelle');
    }

    public function scopeExigeJustificatif($query)
    {
        return $query->where('exige_justificatif', true);
    }

    public function scopeExigeAutorisation($query)
    {
        return $query->where('exige_autorisation', true);
    }

    // Accesseurs
    public function getCategorieLabelAttribute(): string
    {
        $labels = [
            'retour_produit' => '🔄 Retour produit',
            'erreur_facturation' => '❌ Erreur facturation',
            'remise_commerciale' => '💰 Remise commerciale',
            'erreur_prix' => '💸 Erreur prix',
            'autre' => '📝 Autre',
        ];

        return $labels[$this->categorie] ?? $this->categorie;
    }

    public function getCategorieClassAttribute(): string
    {
        $classes = [
            'retour_produit' => 'bg-orange-100 text-orange-800',
            'erreur_facturation' => 'bg-red-100 text-red-800',
            'remise_commerciale' => 'bg-green-100 text-green-800',
            'erreur_prix' => 'bg-yellow-100 text-yellow-800',
            'autre' => 'bg-gray-100 text-gray-800',
        ];

        return $classes[$this->categorie] ?? 'bg-gray-100 text-gray-800';
    }

    public function getStatutAttribute(): string
    {
        return $this->actif ? '✅ Actif' : '🔴 Inactif';
    }

    public function getStatutClassAttribute(): string
    {
        return $this->actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
    }

    public function getExigeJustificatifLabelAttribute(): string
    {
        return $this->exige_justificatif ? '🔒 Justificatif requis' : '🔓 Pas de justificatif';
    }

    public function getExigeAutorisationLabelAttribute(): string
    {
        return $this->exige_autorisation ? '🔐 Autorisation requise' : '🔓 Pas d\'autorisation';
    }

    // Méthodes métier
    public function estValidePourMontant(float $montant): bool
    {
        if ($this->montant_minimum && $montant < $this->montant_minimum) {
            return false;
        }

        if ($this->montant_maximum && $montant > $this->montant_maximum) {
            return false;
        }

        return true;
    }

    public function estValidePourDelai(int $joursDepuisFacture): bool
    {
        if ($this->delai_maximum_jours && $joursDepuisFacture > $this->delai_maximum_jours) {
            return false;
        }

        return true;
    }

    public function getMontantLimiteFormateAttribute(): string
    {
        $limites = [];

        if ($this->montant_minimum) {
            $limites[] = 'Min: '.number_format($this->montant_minimum, 2, ',', ' ').' FCFA';
        }

        if ($this->montant_maximum) {
            $limites[] = 'Max: '.number_format($this->montant_maximum, 2, ',', ' ').' FCFA';
        }

        return empty($limites) ? 'Aucune limite' : implode(' - ', $limites);
    }

    public function getDelaiFormateAttribute(): string
    {
        if ($this->delai_maximum_jours) {
            return $this->delai_maximum_jours.' jours maximum';
        }

        return 'Aucune limite';
    }

    public function getParametre(string $cle, $defaut = null)
    {
        return $this->parametres_specifiques[$cle] ?? $defaut;
    }

    public function setParametre(string $cle, $valeur): void
    {
        $parametres = $this->parametres_specifiques ?? [];
        $parametres[$cle] = $valeur;
        $this->parametres_specifiques = $parametres;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
