<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CompteAuxiliaire extends Model
{
    protected $table = 'comptes_auxiliaires';

    protected $fillable = ['uuid', 'societe_uuid', 'type_tiers', 'tiers_uuid', 'code', 'compte_collectif', 'intitule', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
