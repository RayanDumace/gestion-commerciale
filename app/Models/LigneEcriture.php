<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneEcriture extends Model
{
    use HasFactory;

    protected $table = 'lignes_ecritures';

    protected $fillable = [
        'ecriture_id',
        'compte',
        'libelle',
        'debit',
        'credit'
    ];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2'
    ];

    /**
     * Relation avec l'écriture comptable
     */
    public function ecriture(): BelongsTo
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_id');
    }

    /**
     * Obtenir le montant (débit ou crédit)
     */
    public function getMontantAttribute()
    {
        return $this->debit > 0 ? $this->debit : $this->credit;
    }

    /**
     * Obtenir le type de mouvement (débit ou crédit)
     */
    public function getTypeMouvementAttribute()
    {
        return $this->debit > 0 ? 'debit' : 'credit';
    }
}
