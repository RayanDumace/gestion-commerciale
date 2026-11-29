<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrdreProductionMarchandise extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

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
        'updated_by',

        'marchandise_uuid',
        'responsable_uuid',
        'created_by_uuid',
        'updated_by_uuid',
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
        'priorite' => 'string',
    ];

    public function marchandise()
    {
        return $this->belongsTo(Marchandise::class, 'marchandise_uuid', 'uuid');
    }

    public function lignes()
    {
        return $this->hasMany(LigneOrdreProductionMarchandise::class, 'ordre_production_marchandise_uuid', 'uuid');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_uuid', 'uuid');
    }

    public function productions()
    {
        return $this->hasMany(MarchandiseProduite::class, 'ordre_production_uuid', 'uuid');
    }

    public function scopeActifs($query)
    {
        return $query->whereIn('statut', ['en_cours', 'planifie', 'en_attente']);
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

    public function scopeParResponsable($query, $responsable)
    {
        return $query->where('responsable_uuid', UuidForeignKeyResolver::uuidForId('users', $responsable));
    }

    public function scopeParMarchandise($query, $marchandise)
    {
        return $query->where('marchandise_uuid', UuidForeignKeyResolver::uuidForId('marchandises', $marchandise));
    }

    public function scopeParDate($query, $dateDebut, $dateFin = null)
    {
        if ($dateFin) {
            return $query->whereBetween('date_debut', [$dateDebut, $dateFin]);
        }

        return $query->whereDate('date_debut', $dateDebut);
    }

    public function getStatutLabelAttribute()
    {
        $statuts = [
            'en_attente' => 'En attente',
            'planifie' => 'Planifié',
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'annule' => 'Annulé',
            'en_pause' => 'En pause',
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutClassAttribute()
    {
        $classes = [
            'en_attente' => 'bg-yellow-100 text-yellow-800',
            'planifie' => 'bg-blue-100 text-blue-800',
            'en_cours' => 'bg-yellow-100 text-yellow-800',
            'termine' => 'bg-green-100 text-green-800',
            'annule' => 'bg-red-100 text-red-800',
            'en_pause' => 'bg-orange-100 text-orange-800',
        ];

        return $classes[$this->statut] ?? 'bg-gray-100 text-gray-800';
    }

    public function getPrioriteLabelAttribute()
    {
        $priorites = [
            'basse' => 'Basse',
            'normale' => 'Normale',
            'haute' => 'Haute',
            'urgente' => 'Urgente',
        ];

        return $priorites[$this->priorite] ?? $this->priorite;
    }

    public function getPrioriteClassAttribute()
    {
        $classes = [
            'basse' => 'bg-green-100 text-green-800',
            'normale' => 'bg-blue-100 text-blue-800',
            'haute' => 'bg-orange-100 text-orange-800',
            'urgente' => 'bg-red-100 text-red-800',
        ];

        return $classes[$this->priorite] ?? 'bg-gray-100 text-gray-800';
    }

    public function getProgressionAttribute()
    {
        if ($this->quantite_a_produire <= 0) {
            return 0;
        }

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
        if ($this->quantite_a_produire <= 0) {
            return 0;
        }

        return ($this->quantite_produite / $this->quantite_a_produire) * 100;
    }

    public static function genererNumero(): string
    {
        $prefix = 'OPM';
        $annee = date('Y');
        $mois = date('m');

        $dernierNumero = self::where('numero', 'like', $prefix.$annee.$mois.'%')
            ->orderBy('numero', 'desc')
            ->value('numero');

        $sequence = $dernierNumero ? intval(substr($dernierNumero, -4)) + 1 : 1;

        return $prefix.$annee.$mois.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $donneesProduction
     */
    public function terminer(array $donneesProduction = []): MarchandiseProduite
    {
        DB::beginTransaction();

        try {
            $quantiteProduite = $donneesProduction['quantite_produite'] ?? $this->quantite_produite;
            $coutReel = $donneesProduction['cout_reel'] ?? $this->cout_reel;
            $coutTotal = $donneesProduction['cout_total'] ?? $this->cout_total;

            $this->update(UuidForeignKeyResolver::pivotAttributes($this->getTable(), [
                'statut' => 'termine',
                'quantite_produite' => $quantiteProduite,
                'date_fin_reelle' => now(),
                'cout_reel' => $coutReel,
                'cout_total' => $coutTotal,
                'temps_reel_heures' => $donneesProduction['temps_reel_heures'] ?? $this->temps_reel_heures,
                'qualite_reelle' => $donneesProduction['qualite_reelle'] ?? $this->qualite_reelle,
                'observations' => $donneesProduction['observations'] ?? $this->observations,
            ]));

            $marchandiseProduite = MarchandiseProduite::create(UuidForeignKeyResolver::pivotAttributes('marchandises_produites', [
                'numero' => MarchandiseProduite::genererNumero(),
                'ordre_production_uuid' => UuidForeignKeyResolver::routeIdentifier($this),
                'marchandise_uuid' => $this->marchandise_uuid,
                'quantite_prevue' => $this->quantite_a_produire,
                'quantite_produite' => $quantiteProduite,
                'cout_prevue' => $this->cout_prevue,
                'cout_reel' => $coutReel,
                'cout_total' => $coutTotal,
                'temps_prevue_heures' => $this->temps_prevue_heures,
                'temps_reel_heures' => $donneesProduction['temps_reel_heures'] ?? $this->temps_reel_heures,
                'qualite_prevue' => $this->qualite_prevue,
                'qualite_reelle' => $donneesProduction['qualite_reelle'] ?? $this->qualite_reelle,
                'date_production' => now(),
                'operateur_uuid' => $donneesProduction['operateur_uuid'] ?? null,
                'notes' => $donneesProduction['observations'] ?? null,
            ]));

            $marchandise = $this->marchandise;
            if ($marchandise) {
                $ancienStock = $marchandise->stock_actuel ?? 0;
                $nouveauStock = $ancienStock + $quantiteProduite;
                $marchandise->stock_actuel = $nouveauStock;
                $marchandise->valeur_stock = $nouveauStock * ($marchandise->prix_achat_moyen ?? 0);
                $marchandise->save();

                Log::info('Mise à jour stock marchandise après production', [
                    'marchandise_id' => $marchandise->getKey(),
                    'ancien_stock' => $ancienStock,
                    'quantite_produite' => $quantiteProduite,
                    'nouveau_stock' => $nouveauStock,
                ]);
            }

            foreach ($this->lignes as $ligne) {
                $quantiteConsommee = $donneesProduction['composants_consommes'][$ligne->getKey()]
                    ?? $donneesProduction['composants_consommes'][$ligne->composant_id]
                    ?? $ligne->quantite_requise;

                $composant = $ligne->composant_type === 'marchandise'
                    ? Marchandise::find($ligne->composant_id)
                    : MatierePremiere::find($ligne->composant_id);

                if ($composant) {
                    $ancienStockComposant = $composant->stock_actuel ?? 0;
                    $nouveauStockComposant = max(0, $ancienStockComposant - $quantiteConsommee);
                    $composant->stock_actuel = $nouveauStockComposant;
                    $composant->valeur_stock = $nouveauStockComposant * ($composant->prix_achat_moyen ?? 0);
                    $composant->save();
                }

                $ligne->update(UuidForeignKeyResolver::pivotAttributes($ligne->getTable(), [
                    'quantite_consommee' => $quantiteConsommee,
                    'cout_reel' => $donneesProduction['composants_couts'][$ligne->getKey()]
                        ?? $donneesProduction['composants_couts'][$ligne->composant_id]
                        ?? $ligne->cout_prevue,
                ]));
            }

            $controller = new \App\Http\Controllers\EcritureComptableProductionController;
            $controller->genererEcrituresProduction(
                UuidForeignKeyResolver::routeIdentifier($marchandiseProduite),
                'marchandise'
            );

            DB::commit();

            Log::info('Ordre de production marchandise terminé', [
                'ordre_id' => $this->getKey(),
                'marchandise_produite_id' => $marchandiseProduite->getKey(),
            ]);

            return $marchandiseProduite;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la finalisation de l\'ordre de production marchandise', [
                'ordre_id' => $this->getKey(),
                'erreur' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function annuler(): void
    {
        $this->update(['statut' => 'annule']);
        Log::info('Ordre de production marchandise annulé', ['ordre_id' => $this->getKey()]);
    }

    public function reprendre(): void
    {
        $this->update(['statut' => 'en_cours']);
        Log::info('Ordre de production marchandise repris', ['ordre_id' => $this->getKey()]);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'marchandise_id' => ['uuid' => 'marchandise_uuid', 'table' => 'marchandises'],
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
        ];
    }
}
