<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class CategorieComptable extends Model
{
    use HasSyncUuid;

    protected $table = 'categorie_comptables';

    protected $fillable = [
        'code',
        'libelle',
        'nature',
        'is_system',
        'is_active',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];
}
