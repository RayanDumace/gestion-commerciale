<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LettrageComptable extends Model
{
    protected $table = 'lettrages_comptables';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'compte_auxiliaire_uuid', 'compte_collectif', 'date_lettrage', 'statut'];

    protected $casts = ['date_lettrage' => 'date'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
