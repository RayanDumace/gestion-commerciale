<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventaire extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'numero',
        'date_inventaire',
        'entrepot_id',
        'total_articles',
        'articles_comptes',
        'articles_avec_ecarts',
        'total_ecarts',
        'valeur_ecarts',
        'entrees_creees',
        'sorties_creees',
        'statut',
        'valide_par',
        'date_validation',
        'commentaire',
        'created_by',

        'created_by_uuid',
        'valide_par_uuid',
        'entrepot_uuid', ];

    protected $casts = [
        'date_inventaire' => 'date',
        'date_validation' => 'datetime',
        'total_ecarts' => 'decimal:2',
        'valeur_ecarts' => 'decimal:2',
    ];

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'valide_par_uuid', 'valide_par');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'created_by_uuid', 'created_by');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneInventaire::class, 'inventaire_uuid', 'inventaire_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
        ];
    }
}
