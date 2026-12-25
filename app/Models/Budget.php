<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Budget extends Model
{
    protected $table = 'budgets';

    protected $fillable = ['uuid', 'societe_uuid', 'exercice_uuid', 'code', 'libelle', 'statut'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneBudget::class, 'budget_uuid', 'uuid');
    }
}
