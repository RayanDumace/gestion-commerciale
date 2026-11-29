<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationBancaire extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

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
        'piece_jointe',

        'compte_bancaire_uuid', ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_operation' => 'datetime',
        'date_valeur' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $attributes = [
        'devise' => 'FCFA',
        'statut' => 'en_cours',
        'categorie' => 'divers',
    ];

    // Relations
    public function compteBancaire()
    {
        return $this->belongsTo(CompteBancaire::class, 'compte_bancaire_uuid', 'uuid');
    }

    public function banque()
    {
        return $this->hasOneThrough(Banque::class, CompteBancaire::class, 'id', 'id', 'compte_bancaire_uuid', 'banque_uuid');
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

        return $signe.number_format($this->montant, 2, ',', ' ').' '.$this->devise;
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

    protected function uuidForeignKeyMap(): array
    {
        return [
            'compte_bancaire_id' => ['uuid' => 'compte_bancaire_uuid', 'table' => 'comptes_bancaires'],
        ];
    }
}
