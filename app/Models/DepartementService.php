<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DepartementService extends Model
{
    protected $table = 'departements_services';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'libelle', 'type', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
