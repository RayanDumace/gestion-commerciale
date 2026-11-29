<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompteBancaire extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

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
        'notes',

        'banque_uuid', ];

    protected $casts = [
        'solde' => 'decimal:2',
        'plafond_retrait' => 'decimal:2',
        'plafond_virement' => 'decimal:2',
        'date_ouverture' => 'date',
        'date_fermeture' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $attributes = [
        'devise' => 'FCFA',
        'statut' => 'actif',
        'solde' => 0.00,
    ];

    // Relations
    public function banque()
    {
        return $this->belongsTo(Banque::class, 'banque_uuid', 'uuid');
    }

    public function operations()
    {
        return $this->hasMany(OperationBancaire::class, 'compte_bancaire_uuid', 'uuid');
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeParBanque($query, $banqueId)
    {
        return $query->where('banque_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banqueId));
    }

    public function scopeParDevise($query, $devise)
    {
        return $query->where('devise', $devise);
    }

    // Méthodes
    public function getSoldeFormattedAttribute()
    {
        return number_format($this->solde, 2, ',', ' ').' '.$this->devise;
    }

    public function isActive()
    {
        return $this->statut === 'actif';
    }

    public function fermer()
    {
        $this->update([
            'statut' => 'ferme',
            'date_fermeture' => now(),
        ]);
    }

    public function reactiver()
    {
        $this->update([
            'statut' => 'actif',
            'date_fermeture' => null,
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

    protected function uuidForeignKeyMap(): array
    {
        return [
            'banque_id' => ['uuid' => 'banque_uuid', 'table' => 'banques'],
        ];
    }
}
