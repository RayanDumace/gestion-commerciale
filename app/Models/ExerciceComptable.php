<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ExerciceComptable extends Model
{
    protected $table = 'exercices_comptables';

    protected $fillable = [
        'uuid', 'societe_uuid', 'societe_id', 'libelle', 'date_debut', 'date_fin',
        'statut', 'cloture_at', 'cloture_par_uuid', 'created_by_uuid',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'cloture_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ExerciceComptable $exercice): void {
            if (empty($exercice->uuid)) {
                $exercice->uuid = (string) Str::uuid();
            }
        });
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeComptable::class, 'exercice_uuid', 'uuid');
    }

    public function estCloture(): bool
    {
        return $this->statut === 'cloture';
    }
}
