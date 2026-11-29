<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComposantProduction extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'composants_production';

    protected $fillable = [
        'production_id',
        'article_id',
        'quantite_necessaire',
        'quantite_consommee',
        'cout_unitaire',
        'cout_total',

        'article_uuid',
        'production_uuid', ];

    protected $casts = [
        'quantite_necessaire' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'cout_unitaire' => 'decimal:2',
        'cout_total' => 'decimal:2',
    ];

    // Relations
    public function production()
    {
        return $this->belongsTo(Production::class, 'production_uuid', 'uuid');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    // Accesseurs
    public function getStockDisponibleAttribute()
    {
        // TODO: Implémenter la logique de stock
        return 0;
    }

    public function getProgressionConsommationAttribute()
    {
        if ($this->quantite_necessaire <= 0) {
            return 0;
        }

        return min(($this->quantite_consommee / $this->quantite_necessaire) * 100, 100);
    }

    public function getDisponibiliteAttribute()
    {
        return $this->stock_disponible >= $this->quantite_necessaire;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'production_id' => ['uuid' => 'production_uuid', 'table' => 'productions'],
        ];
    }
}
