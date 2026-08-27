<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ville extends Model
{
    use HasFactory;

    protected $table = 'villes';

    protected $fillable = [
        'code',
        'nom',
        'pays',
        'code_postal',
        'zone_horaire',
        'langues_officielles',
        'monnaie',
        'created_by',
        'updated_by',
        'notes',
        'description',
        'site_web',
        'email_contact',
        'telephone_contact',
        'adresse_contact',
        'zone_livraison',
        'transporteur_principal',
        'conditions_livraison',
        'restrictions_livraison',
        'horaires_livraison',
        'actif'
    ];

    protected $casts = [
        'zone_livraison' => 'boolean',
        'actif' => 'boolean',
        'langues_officielles' => 'array',
        'horaires_livraison' => 'array',
        'conditions_livraison' => 'array',
        'restrictions_livraison' => 'array'
    ];

    protected $attributes = [
        'pays' => 'Cameroun',
        'zone_livraison' => true,
        'actif' => true,
        'langues_officielles' => '["français"]',
        'zone_horaire' => 'GMT+0',
        'monnaie' => 'FCFA'
    ];

    /**
     * Relations
     */
    public function agences(): HasMany
    {
        return $this->hasMany(Agence::class, 'ville_id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'ville_id');
    }


    /**
     * Scope pour les villes actives
     */
    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour les villes avec zone de livraison
     */
    public function scopeAvecZoneLivraison($query)
    {
        return $query->where('zone_livraison', true);
    }


    /**
     * Scope pour filtrer par pays
     */
    public function scopeParPays($query, $pays)
    {
        return $query->where('pays', $pays);
    }

    /**
     * Scope pour la recherche textuelle
     */
    public function scopeRecherche($query, $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('nom', 'like', "%{$terme}%")
              ->orWhere('code', 'like', "%{$terme}%")
              ->orWhere('code_postal', 'like', "%{$terme}%")
              ->orWhere('pays', 'like', "%{$terme}%");
        });
    }

    /**
     * Génère automatiquement le code ville
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ville) {
            if (empty($ville->code)) {
                $ville->code = strtoupper(substr($ville->nom, 0, 3)) . rand(100, 999);
            }
        });
    }
}
