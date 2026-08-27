<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\FiltersByAgency;

class Caisse extends Model
{
    use HasFactory, FiltersByAgency;

    protected $table = 'caisses';

    protected $fillable = [
        'agence_id',
        'caissier_id',
        'nom_caisse',
        'solde_initial',
        'solde_actuel',
        'statut',
        'type',
        'description',
        'limite_journaliere',
    ];

    protected $casts = [
        'solde_initial' => 'decimal:2',
        'solde_actuel' => 'decimal:2',
        'limite_journaliere' => 'decimal:2',
    ];

    protected $attributes = [
        'statut' => 'active',
        'type' => 'principale',
        'solde_initial' => 0,
        'solde_actuel' => 0,
    ];

    /**
     * Relation avec l'agence
     */
    public function agence()
    {
        return $this->belongsTo(Agence::class, 'agence_id');
    }

    /**
     * Relation avec le caissier responsable
     */
    public function caissier()
    {
        return $this->belongsTo(Caissier::class, 'caissier_id');
    }

    /**
     * Relation avec les mouvements de caisse
     */
    public function mouvements()
    {
        return $this->hasMany(MouvementCaisse::class, 'caisse_id');
    }

    /**
     * Relation avec les mouvements de caisse comme destination (pour les transferts)
     */
    public function mouvementsDestination()
    {
        return $this->hasMany(MouvementCaisse::class, 'caisse_destination_id');
    }

    /**
     * Scope pour les caisses actives
     */
    public function scopeActive($query)
    {
        return $query->where('statut', 'active');
    }

    /**
     * Scope pour filtrer par agence
     */
    public function scopeParAgence($query, $agenceId)
    {
        return $query->where('agence_id', $agenceId);
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeParType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Calculer le total des entrées
     */
    public function getTotalEntreesAttribute()
    {
        return $this->mouvements()
            ->where('type_mouvement', 'entree')
            ->where('statut', 'valide')
            ->sum('montant');
    }

    /**
     * Calculer le total des sorties
     */
    public function getTotalSortiesAttribute()
    {
        return $this->mouvements()
            ->where('type_mouvement', 'sortie')
            ->where('statut', 'valide')
            ->sum('montant');
    }

    /**
     * Vérifier si la limite est atteinte
     */
    public function isLimiteAtteinte()
    {
        if (!$this->limite_journaliere) {
            return false;
        }
        return $this->solde_actuel >= $this->limite_journaliere;
    }

    /**
     * Mettre à jour le solde actuel
     */
    public function updateSolde($montant, $type)
    {
        if ($type === 'entree') {
            $this->solde_actuel += $montant;
        } elseif ($type === 'sortie') {
            $this->solde_actuel -= $montant;
        }
        $this->save();
    }

    /**
     * Recalculer le solde actuel à partir du solde initial et des mouvements validés
     * Solde actuel = Solde initial + (Encaissements validés - Décaissements validés)
     */
    public function recalculerSoldeActuel()
    {
        // Commencer avec le solde initial
        $solde = (float)$this->solde_initial;

        // Ajouter tous les encaissements validés
        $encaissements = $this->mouvements()
            ->whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->sum('montant');

        // Soustraire tous les décaissements validés
        $decaissements = $this->mouvements()
            ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
            ->where('statut', 'valide')
            ->sum('montant');

        // Ajouter les transferts reçus (mouvements où cette caisse est destination)
        $transfertsRecus = MouvementCaisse::where('caisse_destination_id', $this->id)
            ->where('type_mouvement', 'transfert')
            ->where('statut', 'valide')
            ->sum('montant');

        // Soustraire les transferts émis (mouvements où cette caisse est source)
        $transfertsEmis = $this->mouvements()
            ->where('type_mouvement', 'transfert')
            ->where('statut', 'valide')
            ->sum('montant');

        $solde = $solde + $encaissements - $decaissements + $transfertsRecus - $transfertsEmis;

        $this->solde_actuel = $solde;
        $this->save();

        return $solde;
    }

    /**
     * Obtenir le solde calculé (solde initial + mouvements validés)
     * Cette méthode calcule sans modifier la base de données
     */
    public function getSoldeCalculeAttribute()
    {
        // Commencer avec le solde initial
        $solde = (float)$this->solde_initial;

        // Ajouter tous les encaissements validés
        $encaissements = $this->mouvements()
            ->whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->sum('montant');

        // Soustraire tous les décaissements validés
        $decaissements = $this->mouvements()
            ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
            ->where('statut', 'valide')
            ->sum('montant');

        // Ajouter les transferts reçus
        $transfertsRecus = MouvementCaisse::where('caisse_destination_id', $this->id)
            ->where('type_mouvement', 'transfert')
            ->where('statut', 'valide')
            ->sum('montant');

        // Soustraire les transferts émis
        $transfertsEmis = $this->mouvements()
            ->where('type_mouvement', 'transfert')
            ->where('statut', 'valide')
            ->sum('montant');

        return $solde + $encaissements - $decaissements + $transfertsRecus - $transfertsEmis;
    }
}
