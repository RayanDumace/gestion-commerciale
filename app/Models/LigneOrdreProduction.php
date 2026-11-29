<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneOrdreProduction extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'lignes_ordre_production';

    protected $fillable = [
        'ordre_production_id',
        'matiere_premiere_id',
        'quantite_requise',
        'quantite_consommee',
        'unite',

        'matiere_premiere_uuid',
        'ordre_production_uuid', ];

    protected $casts = [
        'quantite_requise' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
    ];

    public function ordreProduction(): BelongsTo
    {
        return $this->belongsTo(OrdreProduction::class, 'ordre_production_uuid', 'uuid');
    }

    public function matierePremiere(): BelongsTo
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function getQuantiteRestante()
    {
        return $this->quantite_requise - $this->quantite_consommee;
    }

    public function isComplete()
    {
        return $this->quantite_consommee >= $this->quantite_requise;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'matiere_premiere_id' => ['uuid' => 'matiere_premiere_uuid', 'table' => 'matieres_premieres'],
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordres_production'],
        ];
    }
}
