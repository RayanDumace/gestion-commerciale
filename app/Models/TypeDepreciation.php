<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeDepreciation extends Model
{
    use HasFactory, HasSyncUuid;

    protected $table = 'types_depreciations';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'taux_defaut',
        'compte_charge',
        'compte_provision',
        'compte_reprise',
        'actif',
        'ordre',
    ];

    protected $casts = [
        'taux_defaut' => 'decimal:2',
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function depreciations(): HasMany
    {
        return $this->hasMany(Depreciation::class, 'type_depreciation_uuid', 'uuid');
    }

    /**
     * @param  Builder<TypeDepreciation>  $query
     * @return Builder<TypeDepreciation>
     */
    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true)->orderBy('ordre')->orderBy('libelle');
    }
}
