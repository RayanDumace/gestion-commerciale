<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerieLot extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'series_lots';

    protected $fillable = [
        'numero_lot',
        'matiere_premiere_id',
        'quantite',
        'quantite_restante',
        'prix_unitaire',
        'fournisseur_id',
        'date_reception',
        'date_fabrication',
        'date_peremption',
        'numero_facture',
        'observations',
        'statut',

        'fournisseur_uuid',
        'matiere_premiere_uuid', ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'quantite_restante' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'date_reception' => 'date',
        'date_fabrication' => 'date',
        'date_peremption' => 'date',
    ];

    public function matierePremiere(): BelongsTo
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'fournisseur_uuid', 'uuid');
    }

    public function isPerime()
    {
        return $this->date_peremption && $this->date_peremption < now();
    }

    public function isEpuise()
    {
        return $this->statut === 'epuise';
    }

    public function getStatutLabel()
    {
        if ($this->isPerime()) {
            return 'Périmé';
        }
        if ($this->isEpuise()) {
            return 'Épuisé';
        }

        return 'Actif';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'fournisseur_id' => ['uuid' => 'fournisseur_uuid', 'table' => 'clients'],
            'matiere_premiere_id' => ['uuid' => 'matiere_premiere_uuid', 'table' => 'matieres_premieres'],
        ];
    }
}
