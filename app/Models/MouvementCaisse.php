<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MouvementCaisse extends Model
{
    use HasFactory;

    protected $table = 'mouvements_caisse';

    protected $fillable = [
        'caisse_id',
        'type_mouvement',
        'montant',
        'description',
        'caissier_id',
        'date_operation',
        'reference',
        'statut',
        'caisse_destination_id',
        'motif',
        'document',
        'modified_by',
        'modified_at',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_operation' => 'datetime',
        'modified_at' => 'datetime',
    ];

    protected $attributes = [
        'statut' => 'valide',
        'type_mouvement' => 'entree',
    ];

    /**
     * Boot method pour générer la référence automatiquement
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($mouvement) {
            if (!$mouvement->reference) {
                $mouvement->reference = self::genererReference();
            } else {
                // Vérifier si la référence existe déjà et générer une référence unique si nécessaire
                $referenceExists = self::where('reference', $mouvement->reference)->exists();
                if ($referenceExists) {
                    // Générer une référence unique en ajoutant un suffixe
                    $mouvement->reference = $mouvement->reference . '-' . strtoupper(substr(uniqid(), -6));
                }
            }
        });

        // Mettre à jour le solde de la caisse après validation
        static::created(function ($mouvement) {
            if ($mouvement->statut === 'valide') {
                $mouvement->appliquerMouvement();
            }
        });
    }

    /**
     * Relation avec la caisse
     */
    public function caisse()
    {
        return $this->belongsTo(Caisse::class, 'caisse_id');
    }

    /**
     * Relation avec le caissier qui a effectué l'opération
     */
    public function caissier()
    {
        return $this->belongsTo(Caissier::class, 'caissier_id');
    }

    /**
     * Relation avec la caisse de destination (pour les transferts)
     */
    public function caisseDestination()
    {
        return $this->belongsTo(Caisse::class, 'caisse_destination_id');
    }

    /**
     * Relation avec l'utilisateur qui a modifié le mouvement
     */
    public function modifiedBy()
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    /**
     * Scope pour filtrer par type de mouvement
     */
    public function scopeParType($query, $type)
    {
        return $query->where('type_mouvement', $type);
    }

    /**
     * Scope pour filtrer par caisse
     */
    public function scopeParCaisse($query, $caisseId)
    {
        return $query->where('caisse_id', $caisseId);
    }

    /**
     * Scope pour filtrer par période
     */
    public function scopeParPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_operation', [$dateDebut, $dateFin]);
    }

    /**
     * Scope pour les mouvements validés
     */
    public function scopeValide($query)
    {
        return $query->where('statut', 'valide');
    }

    /**
     * Générer une référence unique pour le mouvement
     */
    public static function genererReference()
    {
        $prefix = 'MV';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));
        return "{$prefix}{$date}{$random}";
    }

    /**
     * Appliquer le mouvement sur le solde de la caisse
     */
    public function appliquerMouvement()
    {
        $caisse = $this->caisse;

        // Types qui augmentent le solde (entrées)
        if (in_array($this->type_mouvement, ['entree', 'encaissement'])) {
            $caisse->solde_actuel += $this->montant;
            $caisse->save();
        }
        // Types qui diminuent le solde (sorties)
        elseif (in_array($this->type_mouvement, ['sortie', 'decaissement', 'avance'])) {
            $caisse->solde_actuel -= $this->montant;
            $caisse->save();
        }
        // Transfert entre caisses
        elseif ($this->type_mouvement === 'transfert' && $this->caisse_destination_id) {
            // Débiter la caisse source
            $caisse->solde_actuel -= $this->montant;
            $caisse->save();

            // Créditer la caisse destination
            $caisseDestination = $this->caisseDestination;
            if ($caisseDestination) {
                $caisseDestination->solde_actuel += $this->montant;
                $caisseDestination->save();
            }
        }
    }

    /**
     * Annuler un mouvement
     */
    public function annuler()
    {
        if ($this->statut !== 'valide') {
            return false;
        }

        $caisse = $this->caisse;

        // Inverser le mouvement selon le type
        if (in_array($this->type_mouvement, ['entree', 'encaissement'])) {
            $caisse->solde_actuel -= $this->montant;
            $caisse->save();
        } elseif (in_array($this->type_mouvement, ['sortie', 'decaissement', 'avance'])) {
            $caisse->solde_actuel += $this->montant;
            $caisse->save();
        } elseif ($this->type_mouvement === 'transfert' && $this->caisse_destination_id) {
            // Recréditer la caisse source
            $caisse->solde_actuel += $this->montant;
            $caisse->save();

            // Redébiter la caisse destination
            $caisseDestination = $this->caisseDestination;
            if ($caisseDestination) {
                $caisseDestination->solde_actuel -= $this->montant;
                $caisseDestination->save();
            }
        }

        $this->statut = 'annule';
        $this->save();

        return true;
    }
}
