<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AmortissementImmobilisation extends Model
{
    protected $table = 'amortissements_immobilisations';

    protected $fillable = ['uuid', 'immobilisation_uuid', 'ecriture_uuid', 'date_echeance', 'montant', 'cumul', 'vnc', 'statut'];

    protected $casts = ['date_echeance' => 'date', 'montant' => 'float', 'cumul' => 'float', 'vnc' => 'float'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function immobilisation()
    {
        return $this->belongsTo(Immobilisation::class, 'immobilisation_uuid', 'uuid');
    }
}
