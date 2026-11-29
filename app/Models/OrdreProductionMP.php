<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrdreProductionMP extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'ordre_production_m_p_s';

    protected $fillable = [
        'numero',
        'matiere_premiere_id',
        'quantite_a_produire',
        'quantite_produite',
        'date_debut',
        'date_fin_prevue',
        'date_fin_reelle',
        'statut',
        'priorite',
        'instructions',
        'observations',
        'cout_estime',
        'cout_reel',
        'responsable_id',
        'temps_estime_heures',
        'temps_reel_heures',
        'rendement',
        'qualite',
        'actif',

        'responsable_uuid',
        'matiere_premiere_uuid', ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'date_fin_reelle' => 'datetime',
        'quantite_a_produire' => 'decimal:2',
        'quantite_produite' => 'decimal:2',
        'cout_estime' => 'decimal:2',
        'cout_reel' => 'decimal:2',
        'temps_estime_heures' => 'decimal:2',
        'temps_reel_heures' => 'decimal:2',
        'rendement' => 'decimal:2',
        'qualite' => 'decimal:2',
        'actif' => 'boolean',
    ];

    // Relations
    public function matierePremiere()
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    public function lignes()
    {
        return $this->hasMany(LigneOrdreProductionMP::class, 'ordre_production_m_p_uuid', 'uuid');
    }

    public function productions()
    {
        return $this->hasMany(MatierePremiereProduite::class, 'ordre_production_m_p_uuid', 'uuid');
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeTermine($query)
    {
        return $query->where('statut', 'termine');
    }

    public function scopeAnnule($query)
    {
        return $query->where('statut', 'annule');
    }

    // Accesseurs
    public function getProgressionAttribute()
    {
        if ($this->quantite_a_produire <= 0) {
            return 0;
        }

        return min(100, ($this->quantite_produite / $this->quantite_a_produire) * 100);
    }

    public function getQuantiteRestanteAttribute()
    {
        return max(0, $this->quantite_a_produire - $this->quantite_produite);
    }

    public function getStatutLabelAttribute()
    {
        $labels = [
            'en_attente' => 'En attente',
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'annule' => 'Annulé',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    public function getPrioriteLabelAttribute()
    {
        $labels = [
            'basse' => 'Basse',
            'normale' => 'Normale',
            'haute' => 'Haute',
            'urgente' => 'Urgente',
        ];

        return $labels[$this->priorite] ?? $this->priorite;
    }

    // Méthodes
    public function peutEtreModifie()
    {
        return in_array($this->statut, ['en_attente']);
    }

    public function peutEtreDemarre()
    {
        return $this->statut === 'en_attente';
    }

    public function peutEtreTermine()
    {
        return $this->statut === 'en_cours';
    }

    public function demarrer()
    {
        if (! $this->peutEtreDemarre()) {
            throw new \Exception('Cet ordre ne peut pas être démarré');
        }

        $this->update([
            'statut' => 'en_cours',
            'date_debut' => now(),
        ]);
    }

    public function terminer($donneesProduction = null)
    {
        if (! $this->peutEtreTermine()) {
            throw new \Exception('Cet ordre ne peut pas être terminé');
        }

        DB::beginTransaction();
        try {
            // Mettre à jour l'ordre
            $updateData = [
                'statut' => 'termine',
                'date_fin_reelle' => now(),
                'quantite_produite' => $donneesProduction['quantite_produite'] ?? $this->quantite_a_produire,
            ];

            // Ajouter les champs optionnels seulement s'ils sont fournis
            if (isset($donneesProduction['temps_production_heures'])) {
                $updateData['temps_reel_heures'] = $donneesProduction['temps_production_heures'];
            }
            if (isset($donneesProduction['cout_total'])) {
                $updateData['cout_reel'] = $donneesProduction['cout_total'];
            }
            if (isset($donneesProduction['rendement'])) {
                $updateData['rendement'] = $donneesProduction['rendement'];
            }
            if (isset($donneesProduction['qualite'])) {
                $updateData['qualite'] = $donneesProduction['qualite'];
            }

            $this->update($updateData);

            // Créer l'enregistrement de production
            if ($donneesProduction) {
                $production = new \App\Models\MatierePremiereProduite;
                $production->numero_production = $production->genererNumero();
                $production->ordre_production_m_p_id = $this->id;
                $production->matiere_premiere_id = $this->matiere_premiere_id;
                $production->quantite_produite = $donneesProduction['quantite_produite'];
                $production->quantite_prevue = $this->quantite_a_produire;
                $production->temps_production_heures = $donneesProduction['temps_production_heures'] ?? null;
                $production->temps_prevue_heures = $this->temps_estime_heures;
                $production->cout_unitaire = $donneesProduction['cout_unitaire'] ?? null;
                $production->qualite = $donneesProduction['qualite'] ?? null;
                $production->observations = $donneesProduction['observations'] ?? null;
                $production->operateur = $donneesProduction['operateur'] ?? null;
                $production->atelier = $donneesProduction['atelier'] ?? null;
                $production->machine = $donneesProduction['machine'] ?? null;
                $production->statut_qualite = $donneesProduction['statut_qualite'] ?? 'conforme';
                $production->notes_qualite = $donneesProduction['notes_qualite'] ?? null;
                $production->date_production = now();

                // Calculer les écarts et rendements
                $production->calculerEcartQuantite();
                $production->calculerEcartTemps();
                $production->calculerRendement();
                $production->calculerCoutTotal();

                $production->save();

                // Mettre à jour le stock de la matière première produite
                $matierePremiere = $this->matierePremiere;
                $ancienStock = $matierePremiere->stock_actuel ?? 0;
                $quantiteProduite = $donneesProduction['quantite_produite'];
                $nouveauStock = $ancienStock + $quantiteProduite;

                $matierePremiere->stock_actuel = $nouveauStock;
                // Mettre à jour la valeur du stock
                $matierePremiere->valeur_stock = $nouveauStock * ($matierePremiere->prix_achat_moyen ?? 0);
                $matierePremiere->save();

                // Log pour debug
                Log::info('Mise à jour stock matière première après production', [
                    'matiere_premiere_id' => $matierePremiere->id,
                    'matiere_premiere_nom' => $matierePremiere->nom,
                    'ancien_stock' => $ancienStock,
                    'quantite_produite' => $quantiteProduite,
                    'nouveau_stock' => $nouveauStock,
                    'ordre_production_id' => $this->id,
                ]);

                // Mettre à jour les stocks des composants consommés
                if (isset($donneesProduction['composants_consommes'])) {
                    foreach ($donneesProduction['composants_consommes'] as $composantId => $quantiteConsommee) {
                        $ligne = $this->lignes()->where('composant_id', $composantId)->first();
                        if ($ligne) {
                            $ligne->update(['quantite_consommee' => $quantiteConsommee]);

                            // Mettre à jour le stock du composant
                            if ($ligne->composant_type === 'matiere_premiere') {
                                $composant = \App\Models\MatierePremiere::find($composantId);
                                if ($composant) {
                                    $composant->stock_actuel -= $quantiteConsommee;
                                    $composant->save();
                                }
                            } elseif ($ligne->composant_type === 'marchandise') {
                                $composant = \App\Models\Marchandise::find($composantId);
                                if ($composant) {
                                    $composant->stock_actuel -= $quantiteConsommee;
                                    $composant->save();
                                }
                            }
                        }
                    }
                }

                // Générer automatiquement les écritures comptables OHADA
                $controller = new \App\Http\Controllers\EcritureComptableProductionController;
                $controller->genererEcrituresProduction($production->id);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'matiere_premiere_id' => ['uuid' => 'matiere_premiere_uuid', 'table' => 'matieres_premieres'],
        ];
    }
}
