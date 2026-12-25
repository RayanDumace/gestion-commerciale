<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcritureComptable extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $table = 'ecritures_comptables';

    protected $fillable = [
        'facture_id',
        'numero',
        'date_ecriture',
        'libelle',
        'montant',
        'statut',
        'type_source',
        'source_id',

        'facture_uuid', ];

    protected $casts = [
        'date_ecriture' => 'date',
        'date_valeur' => 'date',
        'montant' => 'decimal:2',
    ];

    /**
     * Relation avec les lignes d'écriture
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneEcriture::class, 'ecriture_uuid', 'uuid');
    }

    /**
     * Relation avec la facture (si applicable)
     */
    public function facture()
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_uuid', 'uuid');
    }

    /**
     * Obtenir le total des débits
     */
    public function getTotalDebitAttribute()
    {
        return $this->lignes->sum('debit');
    }

    /**
     * Obtenir le total des crédits
     */
    public function getTotalCreditAttribute()
    {
        return $this->lignes->sum('credit');
    }

    /**
     * Vérifier si l'écriture est équilibrée
     */
    public function getEstEquilibreeAttribute()
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'facture_vente_directs'],
        ];
    }
}
