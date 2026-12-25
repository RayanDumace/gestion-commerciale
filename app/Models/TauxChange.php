<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TauxChange extends Model
{
    protected $table = 'taux_changes';

    protected $fillable = ['uuid', 'devise_source', 'devise_cible', 'taux', 'date_effet', 'actif'];

    protected $casts = ['taux' => 'float', 'date_effet' => 'date', 'actif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
