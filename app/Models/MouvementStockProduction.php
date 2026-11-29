<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStockProduction extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'mouvements_stock_production';

    protected $fillable = [
        'article_id',
        'entrepot_id',
        'emplacement',
        'type_mouvement',
        'quantite',
        'quantite_avant',
        'quantite_apres',
        'cout_unitaire',
        'valeur_mouvement',
        'reference',
        'motif',
        'description',
        'utilisateur_id',
        'date_mouvement',

        'utilisateur_uuid',
        'entrepot_uuid',
        'article_uuid', ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'quantite_avant' => 'decimal:3',
        'quantite_apres' => 'decimal:3',
        'cout_unitaire' => 'decimal:2',
        'valeur_mouvement' => 'decimal:2',
        'date_mouvement' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    // public function entrepot(): BelongsTo
    // {
    //     return $this->belongsTo(Entrepot::class, 'entrepot_uuid', 'uuid');
    // }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_uuid', 'uuid');
    }

    public function getTypeMouvementLabel()
    {
        return match ($this->type_mouvement) {
            'entree' => 'Entrée',
            'sortie' => 'Sortie',
            'transfert' => 'Transfert',
            'ajustement' => 'Ajustement',
            default => 'Inconnu'
        };
    }

    public function isEntree()
    {
        return $this->type_mouvement === 'entree';
    }

    public function isSortie()
    {
        return $this->type_mouvement === 'sortie';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'utilisateur_id' => ['uuid' => 'utilisateur_uuid', 'table' => 'users'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
