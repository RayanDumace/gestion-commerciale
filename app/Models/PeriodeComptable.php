<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PeriodeComptable extends Model
{
    protected $table = 'periodes_comptables';

    protected $fillable = [
        'uuid', 'exercice_uuid', 'exercice_id', 'libelle', 'date_debut', 'date_fin',
        'statut', 'verroulee', 'verrouille_at', 'verrouille_par_uuid', 'cloture_at',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'verroulee' => 'boolean',
        'verrouille_at' => 'datetime',
        'cloture_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (PeriodeComptable $periode): void {
            if (empty($periode->uuid)) {
                $periode->uuid = (string) Str::uuid();
            }
            if (Schema::hasColumn($periode->getTable(), 'date_edition') && empty($periode->date_edition)) {
                $periode->date_edition = now();
            }
        });
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercice_uuid', 'uuid');
    }
}
