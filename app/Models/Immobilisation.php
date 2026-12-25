<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Immobilisation extends Model
{
    protected $table = 'immobilisations';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'libelle', 'compte_immobilisation', 'compte_amortissement', 'compte_dotation', 'date_acquisition', 'date_mise_en_service', 'valeur_brute', 'valeur_residuelle', 'duree_mois', 'methode', 'statut'];

    protected $casts = ['date_acquisition' => 'date', 'date_mise_en_service' => 'date', 'valeur_brute' => 'float', 'valeur_residuelle' => 'float', 'duree_mois' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function amortissements(): HasMany
    {
        return $this->hasMany(AmortissementImmobilisation::class, 'immobilisation_uuid', 'uuid');
    }
}
