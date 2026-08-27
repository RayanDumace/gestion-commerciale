<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class ParametreSociete extends Model
{
    protected $table = 'parametre_societes';

    protected $fillable = [
        'nom',
        'nom_court',
        'activite',
        'description',
        'num_contribuable',
        'siret',
        'centre_rattachement',
        'adresse',
        'tel_1',
        'tel_2',
        'fax',
        'bp',
        'email',
        'site_web',
        'contact1_nom',
        'contact1_fonction',
        'contact1_telephone',
        'contact1_email',
        'contact2_nom',
        'contact2_fonction',
        'contact2_telephone',
        'contact2_email',
        'contact3_nom',
        'contact3_fonction',
        'contact3_telephone',
        'contact3_email',
        'devise',
        'devise_custom',
        'tva',
        'modele_header',
        'modele_footer',
        'modele_facture_type',
        'modele_facture_complet',
        'afficher_agences_construction',
        'is_active',
        'logo_path',
    ];

    protected $casts = [
        'tva' => 'decimal:2',
        'afficher_agences_construction' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'logo_url',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('active_company_first', function (Builder $builder) {
            if (Schema::hasColumn((new self())->getTable(), 'is_active')) {
                $builder->orderByDesc('is_active');
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'is_active')) {
            return $query->where('is_active', true);
        }

        return $query;
    }

    /**
     * Accesseur pour le nom complet formaté
     */
    public function getNomCompletAttribute()
    {
        return $this->nom . ' (' . $this->nom_court . ')';
    }

    /**
     * Accesseur pour la devise formatée
     */
    public function getDeviseLabelAttribute()
    {
        $devises = [
            'XAF' => 'Franc CFA',
            'EUR' => 'Euro',
            'USD' => 'Dollar US',
            'GBP' => 'Livre Sterling'
        ];

        if ($this->devise === 'CUSTOM' && $this->devise_custom) {
            return $this->devise_custom;
        }

        return $devises[$this->devise] ?? $this->devise;
    }

    /**
     * Accesseur pour obtenir la devise effective (standard ou personnalisée)
     */
    public function getDeviseEffectiveAttribute()
    {
        if ($this->devise === 'CUSTOM' && $this->devise_custom) {
            return $this->devise_custom;
        }

        return $this->devise;
    }

    /**
     * Accesseur pour le taux de TVA formaté
     */
    public function getTvaFormattedAttribute()
    {
        return number_format((float) $this->tva, 2) . '%';
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }

        return asset($this->logo_path);
    }

    /**
     * Vérifier si la société est configurée
     */
    public static function isConfigured()
    {
        return self::count() > 0;
    }

    /**
     * Obtenir la société configurée ou créer une instance vide
     */
    public static function getConfigured()
    {
        return self::active()->first() ?? self::first() ?? new self();
    }
}
