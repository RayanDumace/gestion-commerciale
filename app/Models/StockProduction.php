<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockProduction extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'stock_production';

    protected $fillable = [
        'article_id',
        'entrepot_id',
        'emplacement',
        'quantite_disponible',
        'quantite_reservee',
        'quantite_en_transit',
        'quantite_totale',
        'seuil_alerte',
        'cout_moyen_unitaire',
        'valeur_stock',
        'date_derniere_entree',
        'date_derniere_sortie',
        'notes',

        'entrepot_uuid',
        'article_uuid', ];

    protected $casts = [
        'quantite_disponible' => 'decimal:3',
        'quantite_reservee' => 'decimal:3',
        'quantite_en_transit' => 'decimal:3',
        'quantite_totale' => 'decimal:3',
        'seuil_alerte' => 'decimal:3',
        'cout_moyen_unitaire' => 'decimal:2',
        'valeur_stock' => 'decimal:2',
        'date_derniere_entree' => 'date',
        'date_derniere_sortie' => 'date',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    // public function entrepot(): BelongsTo
    // {
    //     return $this->belongsTo(Entrepot::class, 'entrepot_uuid', 'uuid');
    // }

    public function getEstEnAlerteAttribute()
    {
        return $this->quantite_disponible <= $this->seuil_alerte;
    }

    public function getStockDisponibleAttribute()
    {
        return $this->quantite_disponible;
    }

    public function getStockReserveAttribute()
    {
        return $this->quantite_reservee;
    }

    public function getStockTotalAttribute()
    {
        return $this->quantite_totale;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
