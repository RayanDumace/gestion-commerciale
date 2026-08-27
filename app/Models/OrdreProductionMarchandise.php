<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrdreProductionMarchandise extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ordre_production_marchandises';

    protected $fillable = [
        'numero',
        'marchandise_id',
        'quantite_a_produire',
        'quantite_produite',
        'date_debut',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
        'cout_prevue',
        'cout_reel',
        'cout_total',
        'temps_prevue_heures',
        'temps_reel_heures',
        'qualite_prevue',
        'qualite_reelle',
        'statut',
        'priorite',
        'instructions',
        'observations',
        'responsable_id',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'date_debut_reelle' => 'datetime',
        'date_fin_reelle' => 'datetime',
        'quantite_a_produire' => 'decimal:2',
        'quantite_produite' => 'decimal:2',
        'cout_prevue' => 'decimal:2',
        'cout_reel' => 'decimal:2',
        'cout_total' => 'decimal:2',
        'temps_prevue_heures' => 'decimal:2',
        'temps_reel_heures' => 'decimal:2',
        'qualite_prevue' => 'decimal:2',
        'qualite_reelle' => 'decimal:2',
        'statut' => 'string',
        'priorite' => 'string'
    ];

    // Relations
    public function marchandise()
    {
        return $this->belongsTo(Marchandise::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneOrdreProductionMarchandise::class);
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function productions()
    {
        return $this->hasMany(MarchandiseProduite::class);
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->whereIn('statut', ['en_cours', 'planifie']);
    }

    public function scopeTermines($query)
    {
        return $query->where('statut', 'termine');
    }

    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeParPriorite($query, $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    public function scopeParResponsable($query, $responsableId)
    {
        return $query->where('responsable_id', $responsableId);
    }

    public function scopeParMarchandise($query, $marchandiseId)
    {
        return $query->where('marchandise_id', $marchandiseId);
    }

    public function scopeParDate($query, $dateDebut, $dateFin = null)
    {
        if ($dateFin) {
            return $query->whereBetween('date_debut_prevue', [$dateDebut, $dateFin]);
        }
        return $query->whereDate('date_debut_prevue', $dateDebut);
    }

    // Accesseurs
    public function getStatutLabelAttribute()
    {
        $statuts = [
            'planifie' => 'Planifié',
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'annule' => 'Annulé',
            'en_pause' => 'En pause'
        ];
        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutClassAttribute()
    {
        $classes = [
            'planifie' => 'bg-blue-100 text-blue-800',
            'en_cours' => 'bg-yellow-100 text-yellow-800',
            'termine' => 'bg-green-100 text-green-800',
            'annule' => 'bg-red-100 text-red-800',
            'en_pause' => 'bg-orange-100 text-orange-800'
        ];
        return $classes[$this->statut] ?? 'bg-gray-100 text-gray-800';
    }

    public function getPrioriteLabelAttribute()
    {
        $priorites = [
            'basse' => 'Basse',
            'normale' => 'Normale',
            'haute' => 'Haute',
            'urgente' => 'Urgente'
        ];
        return $priorites[$this->priorite] ?? $this->priorite;
    }

    public function getPrioriteClassAttribute()
    {
        $classes = [
            'basse' => 'bg-green-100 text-green-800',
            'normale' => 'bg-blue-100 text-blue-800',
            'haute' => 'bg-orange-100 text-orange-800',
            'urgente' => 'bg-red-100 text-red-800'
        ];
        return $classes[$this->priorite] ?? 'bg-gray-100 text-gray-800';
    }

    public function getProgressionAttribute()
    {
        if ($this->quantite_a_produire <= 0) return 0;
        return min(100, ($this->quantite_produite / $this->quantite_a_produire) * 100);
    }

    public function getEcartQuantiteAttribute()
    {
        return $this->quantite_produite - $this->quantite_a_produire;
    }

    public function getEcartCoutAttribute()
    {
        return $this->cout_reel - $this->cout_prevue;
    }

    public function getEcartTempsAttribute()
    {
        return $this->temps_reel_heures - $this->temps_prevue_heures;
    }

    public function getRendementAttribute()
    {
        if ($this->quantite_a_produire <= 0) return 0;
        return ($this->quantite_produite / $this->quantite_a_produire) * 100;
    }

    // Méthodes
    public static function genererNumero()
    {
        $prefix = 'OPM';
        $annee = date('Y');
        $mois = date('m');

        $dernierNumero = self::where('numero', 'like', $prefix . $annee . $mois . '%')
            ->orderBy('numero', 'desc')
            ->value('numero');

        if ($dernierNumero) {
            $sequence = intval(substr($dernierNumero, -4)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $annee . $mois . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function terminer($donneesProduction = [])
    {
        DB::beginTransaction();

        try {
            // Mettre à jour l'ordre avec les données de production réelles
            $this->update([
                'statut' => 'termine',
                'quantite_produite' => $donneesProduction['quantite_produite'] ?? $this->quantite_produite,
                'date_fin_reelle' => now(),
                'cout_reel' => $donneesProduction['cout_reel'] ?? $this->cout_reel,
                'cout_total' => $donneesProduction['cout_total'] ?? $this->cout_total,
                'temps_reel_heures' => $donneesProduction['temps_reel_heures'] ?? $this->temps_reel_heures,
                'qualite_reelle' => $donneesProduction['qualite_reelle'] ?? $this->qualite_reelle,
                'notes' => $donneesProduction['notes'] ?? $this->notes
            ]);

            // Créer un enregistrement de marchandise produite
            $marchandiseProduite = MarchandiseProduite::create([
                'numero' => MarchandiseProduite::genererNumero(),
                'ordre_production_id' => $this->id,
                'marchandise_id' => $this->marchandise_id,
                'quantite_prevue' => $this->quantite_a_produire,
                'quantite_produite' => $donneesProduction['quantite_produite'] ?? $this->quantite_produite,
                'cout_prevue' => $this->cout_prevue,
                'cout_reel' => $donneesProduction['cout_reel'] ?? $this->cout_reel,
                'cout_total' => $donneesProduction['cout_total'] ?? $this->cout_total,
                'temps_prevue_heures' => $this->temps_prevue_heures,
                'temps_reel_heures' => $donneesProduction['temps_reel_heures'] ?? $this->temps_reel_heures,
                'qualite_prevue' => $this->qualite_prevue,
                'qualite_reelle' => $donneesProduction['qualite_reelle'] ?? $this->qualite_reelle,
                'date_production' => now(),
                'operateur_id' => $donneesProduction['operateur_id'] ?? null,
                'notes' => $donneesProduction['notes'] ?? null
            ]);

            // Mettre à jour le stock de la marchandise produite
            $marchandise = $this->marchandise;
            $ancienStock = $marchandise->stock_actuel ?? 0;
            $quantiteProduite = $donneesProduction['quantite_produite'] ?? $this->quantite_produite;
            $nouveauStock = $ancienStock + $quantiteProduite;

            $marchandise->stock_actuel = $nouveauStock;
            // Mettre à jour la valeur du stock
            $marchandise->valeur_stock = $nouveauStock * ($marchandise->prix_achat_moyen ?? 0);
            $marchandise->save();

            // Log pour debug
            Log::info('Mise à jour stock marchandise après production', [
                'marchandise_id' => $marchandise->id,
                'marchandise_nom' => $marchandise->libelle,
                'ancien_stock' => $ancienStock,
                'quantite_produite' => $quantiteProduite,
                'nouveau_stock' => $nouveauStock,
                'ordre_production_id' => $this->id
            ]);

            // Mettre à jour le stock des composants consommés
            foreach ($this->lignes as $ligne) {
                $quantiteConsommee = $donneesProduction['composants_consommes'][$ligne->id] ?? $ligne->quantite_requise;

                // Pour l'instant, on suppose que tous les composants sont des matières premières
                $composant = MatierePremiere::find($ligne->composant_id);

                if ($composant) {
                    $ancienStockComposant = $composant->stock_actuel ?? 0;
                    $nouveauStockComposant = max(0, $ancienStockComposant - $quantiteConsommee);

                    $composant->stock_actuel = $nouveauStockComposant;
                    $composant->valeur_stock = $nouveauStockComposant * ($composant->prix_achat_moyen ?? 0);
                    $composant->save();

                    // Log pour debug
                    Log::info('Mise à jour stock composant consommé', [
                        'composant_id' => $composant->id,
                        'composant_nom' => $composant->nom ?? $composant->libelle,
                        'ancien_stock' => $ancienStockComposant,
                        'quantite_consommee' => $quantiteConsommee,
                        'nouveau_stock' => $nouveauStockComposant,
                        'ordre_production_id' => $this->id
                    ]);
                }

                // Mettre à jour la ligne avec les quantités réelles
                $ligne->update([
                    'quantite_consommee' => $quantiteConsommee,
                    'cout_reel' => $donneesProduction['composants_couts'][$ligne->id] ?? $ligne->cout_prevue
                ]);
            }

            // Générer les écritures comptables
            $controller = new \App\Http\Controllers\EcritureComptableProductionController();
            $resultat = $controller->genererEcrituresProduction($marchandiseProduite->id, 'marchandise');

            Log::info('Écritures comptables générées pour la production marchandise', [
                'marchandise_produite_id' => $marchandiseProduite->id,
                'resultat' => $resultat
            ]);

            DB::commit();

            Log::info('Ordre de production marchandise terminé', [
                'ordre_id' => $this->id,
                'marchandise_produite_id' => $marchandiseProduite->id
            ]);

            return $marchandiseProduite;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la finalisation de l\'ordre de production marchandise', [
                'ordre_id' => $this->id,
                'erreur' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function annuler()
    {
        $this->update(['statut' => 'annule']);
        Log::info('Ordre de production marchandise annulé', ['ordre_id' => $this->id]);
    }

    public function reprendre()
    {
        $this->update(['statut' => 'en_cours']);
        Log::info('Ordre de production marchandise repris', ['ordre_id' => $this->id]);
    }
}
