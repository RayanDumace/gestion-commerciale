<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AutreTier extends Model
{
    protected $table = 'autre_tiers';

    protected $fillable = [
        'uuid',
        'code',
        'nom',
        'type_tier',
        'compte_general',
        'compte_auxiliaire',
        'telephone',
        'email',
        'adresse',
        'notes',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (! $model->uuid) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }
}
