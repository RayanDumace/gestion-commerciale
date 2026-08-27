<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OperationBancaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'operations_bancaires';

    protected $fillable = [
        'compte_bancaire_id',
        'type_operation',
        'montant',
        'devise',
        'date_operation',
        'date_valeur',
        'libelle',
        'reference',
        'categorie',
        'statut',
        'notes',
        'piece_jointe'
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_operation' => 'datetime',
        'date_valeur' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    protected $attributes = [
        'devise' => 'FCFA',
        'statut' => 'en_cours',
        'categorie' => 'divers'
    ];

    // Relations
    public function compteBancaire()
    {
        return $this->belongsTo(CompteBancaire::class);
    }

    public function banque()
    {
        return $this->hasOneThrough(Banque::class, CompteBancaire::class, 'id', 'id', 'compte_bancaire_id', 'banque_id');
    }

    // Scopes
    public function scopeParType($query, $type)
    {
        return $query->where('type_operation', $type);
    }

    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeParCategorie($query, $categorie)
    {
        return $query->where('categorie', $categorie);
    }

    public function scopeParPeriode($query, $debut, $fin)
    {
        return $query->whereBetween('date_operation', [$debut, $fin]);
    }

    // Méthodes
    public function getMontantFormattedAttribute()
    {
        $signe = in_array($this->type_operation, ['debit', 'retrait', 'virement_sortant']) ? '-' : '+';
        return $signe . number_format($this->montant, 2, ',', ' ') . ' ' . $this->devise;
    }

    public function getMontantAbsoluAttribute()
    {
        return abs($this->montant);
    }

    public function isCredit()
    {
        return in_array($this->type_operation, ['credit', 'versement', 'virement_entrant']);
    }

    public function isDebit()
    {
        return in_array($this->type_operation, ['debit', 'retrait', 'virement_sortant']);
    }

    public function valider()
    {
        $this->update(['statut' => 'valide']);
    }

    public function rejeter()
    {
        $this->update(['statut' => 'rejete']);
    }

    public function annuler()
    {
        $this->update(['statut' => 'annule']);
    }

    // Événements
    protected static function booted()
    {
        static::created(function ($operation) {
            // Mettre à jour le solde du compte
            if ($operation->isCredit()) {
                $operation->compteBancaire->crediter($operation->montant);
            } else {
                $operation->compteBancaire->debiter($operation->montant);
            }
        });
    }
}
