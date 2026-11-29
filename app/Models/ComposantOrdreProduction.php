<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComposantOrdreProduction extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'composants_ordre_production';

    protected $fillable = [
        'ordre_production_id',
        'article_id',
        'quantite_requise',
        'quantite_consommee',
        'cout_unitaire',
        'cout_total',
        'notes',

        'article_uuid',
        'ordre_production_uuid', ];

    protected $casts = [
        'quantite_requise' => 'decimal:3',
        'quantite_consommee' => 'decimal:3',
        'cout_unitaire' => 'decimal:2',
        'cout_total' => 'decimal:2',
    ];

    public function ordreProduction(): BelongsTo
    {
        return $this->belongsTo(OrdreProduction::class, 'ordre_production_uuid', 'uuid');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    // Accesseurs
    public function getStockDisponibleAttribute()
    {
        return $this->article ? $this->article->stock_actuel : 0;
    }

    public function getQuantiteRestanteAttribute()
    {
        return $this->quantite_requise - $this->quantite_consommee;
    }

    public function getProgressionConsommationAttribute()
    {
        if ($this->quantite_requise <= 0) {
            return 0;
        }

        return round(($this->quantite_consommee / $this->quantite_requise) * 100, 2);
    }

    public function getDisponibiliteAttribute()
    {
        if ($this->quantite_requise <= 0) {
            return 100;
        }

        return round(($this->stock_disponible / $this->quantite_requise) * 100, 2);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordres_production'],
        ];
    }
}
