<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CompteBancaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'comptes_bancaires';

    protected $fillable = [
        'banque_id',
        'numero_compte',
        'intitule',
        'type_compte',
        'solde',
        'devise',
        'date_ouverture',
        'date_fermeture',
        'statut',
        'plafond_retrait',
        'plafond_virement',
        'notes'
    ];

    protected $casts = [
        'solde' => 'decimal:2',
        'plafond_retrait' => 'decimal:2',
        'plafond_virement' => 'decimal:2',
        'date_ouverture' => 'date',
        'date_fermeture' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    protected $attributes = [
        'devise' => 'FCFA',
        'statut' => 'actif',
        'solde' => 0.00
    ];

    // Relations
    public function banque()
    {
        return $this->belongsTo(Banque::class);
    }

    public function operations()
    {
        return $this->hasMany(OperationBancaire::class);
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeParBanque($query, $banqueId)
    {
        return $query->where('banque_id', $banqueId);
    }

    public function scopeParDevise($query, $devise)
    {
        return $query->where('devise', $devise);
    }

    // Méthodes
    public function getSoldeFormattedAttribute()
    {
        return number_format($this->solde, 2, ',', ' ') . ' ' . $this->devise;
    }

    public function isActive()
    {
        return $this->statut === 'actif';
    }

    public function fermer()
    {
        $this->update([
            'statut' => 'ferme',
            'date_fermeture' => now()
        ]);
    }

    public function reactiver()
    {
        $this->update([
            'statut' => 'actif',
            'date_fermeture' => null
        ]);
    }

    public function debiter($montant)
    {
        if ($this->solde >= $montant) {
            $this->decrement('solde', $montant);
            return true;
        }
        return false;
    }

    public function crediter($montant)
    {
        $this->increment('solde', $montant);
        return true;
    }
}
