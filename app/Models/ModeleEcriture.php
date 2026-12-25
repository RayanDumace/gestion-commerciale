<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ModeleEcriture extends Model
{
    protected $table = 'modeles_ecritures';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'libelle', 'journal_code', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function lignes()
    {
        return $this->hasMany(LigneModeleEcriture::class, 'modele_uuid', 'uuid')->orderBy('ordre');
    }
}
