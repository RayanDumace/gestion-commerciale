<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrdreProduction extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'ordres_production';

    protected $fillable = [
        'numero_ordre',
        'article_produit_id',
        'quantite_a_produire',
        'quantite_produite',
        'date_debut',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
        'priorite',
        'statut',
        'instructions',
        'observations',
        'description',
        'cout_matieres',
        'cout_main_oeuvre',
        'cout_total_estime',
        'responsable_id',

        'responsable_uuid',
        'article_produit_uuid', ];

    protected $casts = [
        'quantite_a_produire' => 'decimal:2',
        'quantite_produite' => 'decimal:2',
        'date_debut' => 'date',
        'date_fin_prevue' => 'date',
        'date_debut_reelle' => 'date',
        'date_fin_reelle' => 'date',
        'cout_matieres' => 'decimal:2',
        'cout_main_oeuvre' => 'decimal:2',
        'cout_total_estime' => 'decimal:2',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_produit_uuid', 'uuid');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    public function composants(): HasMany
    {
        return $this->hasMany(ComposantOrdreProduction::class, 'ordre_production_uuid', 'uuid');
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class, 'ordre_production_uuid', 'uuid');
    }

    // Scopes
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

    public function scopeParPriorite($query, $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    // Accesseurs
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

    public function getProgressionAttribute()
    {
        if ($this->quantite_a_produire <= 0) {
            return 0;
        }

        return round(($this->quantite_produite / $this->quantite_a_produire) * 100, 2);
    }

    public function getCoutTotalReelAttribute()
    {
        return $this->cout_matieres + $this->cout_main_oeuvre;
    }

    // Méthodes de validation
    public function peutEtreDemarre()
    {
        return $this->statut === 'en_attente';
    }

    public function peutEtreTermine()
    {
        return $this->statut === 'en_cours';
    }

    public function peutEtreModifie()
    {
        return in_array($this->statut, ['en_attente']);
    }

    public function peutEtreSupprime()
    {
        return in_array($this->statut, ['en_attente', 'annule']);
    }

    // Méthodes d'action
    public function demarrer()
    {
        if (! $this->peutEtreDemarre()) {
            throw new \Exception('Cet ordre ne peut pas être démarré. Statut actuel: '.$this->statut);
        }

        $this->update([
            'statut' => 'en_cours',
            'date_debut_reelle' => now(),
        ]);

        return $this;
    }

    public function terminer($donneesProduction = [])
    {
        if (! $this->peutEtreTermine()) {
            throw new \Exception('Cet ordre ne peut pas être terminé. Statut actuel: '.$this->statut);
        }

        // Debug: Log des données reçues
        Log::info('Données de production reçues dans le modèle:', [
            'ordre_id' => $this->id,
            'quantite_produite' => $donneesProduction['quantite_produite'] ?? 'non définie',
            'type_quantite' => isset($donneesProduction['quantite_produite']) ? gettype($donneesProduction['quantite_produite']) : 'non définie',
        ]);

        // Validation des données de production
        if (! isset($donneesProduction['quantite_produite']) || $donneesProduction['quantite_produite'] <= 0) {
            throw new \Exception('La quantité produite doit être supérieure à 0');
        }

        DB::beginTransaction();
        try {
            // Mise à jour de l'ordre
            $this->update([
                'statut' => 'termine',
                'quantite_produite' => $donneesProduction['quantite_produite'],
                'date_fin_reelle' => now(),
            ]);

            // Debug: Log après mise à jour
            Log::info('Ordre mis à jour:', [
                'ordre_id' => $this->id,
                'quantite_produite_sauvegardee' => $this->fresh()->quantite_produite,
                'statut' => $this->fresh()->statut,
            ]);

            // Création de l'enregistrement de production
            $production = Production::create([
                'numero' => $this->genererNumeroProduction(),
                'ordre_production_uuid' => \App\Services\UuidForeignKeyResolver::routeIdentifier($this),
                'article_uuid' => $this->article_produit_uuid ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $this->article_produit_id),
                'quantite_produite' => $donneesProduction['quantite_produite'],
                'quantite_conforme' => $donneesProduction['quantite_produite'],
                'quantite_defectueuse' => 0,
                'date_production' => now()->toDateString(),
                'heure_debut' => now()->format('H:i:s'),
                'heure_fin' => now()->format('H:i:s'),
                'cout_materiaux' => $this->cout_matieres ?? 0,
                'cout_main_oeuvre' => $this->cout_main_oeuvre ?? 0,
                'cout_indirect' => 0,
                'cout_total' => ($this->cout_matieres ?? 0) + ($this->cout_main_oeuvre ?? 0),
                'cout_unitaire' => $donneesProduction['quantite_produite'] > 0 ?
                    (($this->cout_matieres ?? 0) + ($this->cout_main_oeuvre ?? 0)) / $donneesProduction['quantite_produite'] : 0,
                'statut' => 'termine',
                'observations_qualite' => $donneesProduction['observations_qualite'] ?? null,
                'responsable_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                'notes' => $donneesProduction['notes'] ?? null,
                'valide' => true,
                'date_validation' => now(),
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
            ]);

            // Mise à jour des composants consommés
            $this->mettreAJourComposants($donneesProduction['quantite_produite']);

            // Mise à jour des stocks (placeholder pour future implémentation)
            $this->mettreAJourStocks($donneesProduction['quantite_produite']);

            // Création des écritures comptables OHADA
            $this->creerEcrituresComptablesOHADA($production, $donneesProduction['quantite_produite']);

            DB::commit();

            return [
                'ordre' => $this->fresh(['article', 'responsable', 'composants.article']),
                'production' => $production,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function annuler($raison = null)
    {
        if (! in_array($this->statut, ['en_attente', 'en_cours'])) {
            throw new \Exception('Cet ordre ne peut pas être annulé. Statut actuel: '.$this->statut);
        }

        $this->update([
            'statut' => 'annule',
            'observations' => $raison ? ($this->observations."\n\nAnnulé le ".now()->format('d/m/Y H:i').' - Raison: '.$raison) : $this->observations,
        ]);

        return $this;
    }

    // Méthodes utilitaires
    private function genererNumeroProduction()
    {
        $prefix = 'PROD';
        $annee = date('Y');
        $mois = date('m');

        $derniereProduction = \App\Models\Production::where('numero', 'like', $prefix.$annee.$mois.'%')
            ->orderBy('numero', 'desc')
            ->first();

        if ($derniereProduction) {
            $dernierNumero = intval(substr($derniereProduction->numero, -4));
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        return $prefix.$annee.$mois.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
    }

    private function mettreAJourComposants($quantiteProduite)
    {
        try {
            if ($this->composants) {
                foreach ($this->composants as $composant) {
                    $ratio = $quantiteProduite / $this->quantite_a_produire;
                    $quantiteConsommee = $composant->quantite_requise * $ratio;

                    $composant->update([
                        'quantite_consommee' => $quantiteConsommee,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour des composants: '.$e->getMessage());
        }
    }

    private function mettreAJourStocks($quantiteProduite)
    {
        try {
            // Placeholder pour la logique de mise à jour des stocks
            // Cette méthode sera implémentée selon les besoins spécifiques
            Log::info('Mise à jour des stocks pour l\'ordre '.$this->numero_ordre.' - Quantité produite: '.$quantiteProduite);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour des stocks: '.$e->getMessage());
        }
    }

    private function creerEcrituresComptablesOHADA($production, $quantiteProduite)
    {
        try {
            // Récupération des paramètres comptables OHADA
            $comptes = ParametreComptableGespro::getComptesProduction();

            // Calcul du coût total de production
            $coutTotal = ($this->cout_matieres ?? 0) + ($this->cout_main_oeuvre ?? 0);
            $coutUnitaire = $quantiteProduite > 0 ? $coutTotal / $quantiteProduite : 0;

            // 1. ÉCRITURE : Sortie des matières premières consommées
            // Débit : 6011 - Achats de matières premières consommées
            // Crédit : 31 - Stock de matières premières
            if (($this->cout_matieres ?? 0) > 0) {
                $this->creerEcritureComptable([
                    'type_ecriture' => 'consommation_mp',
                    'libelle' => 'Consommation MP - Ordre '.$this->numero_ordre,
                    'description' => 'Sortie des matières premières consommées pour la production',
                    'compte_debit' => $comptes['consommation_mp'] ?? '6011',
                    'compte_credit' => $comptes['variation_stock_mp'] ?? '31',
                    'montant_debit' => $this->cout_matieres,
                    'montant_credit' => $this->cout_matieres,
                    'montant_ht' => $this->cout_matieres,
                    'type_production' => 'mp',
                ]);
            }

            // 2. ÉCRITURE : Main d'œuvre directe
            // Débit : 621 - Personnel
            // Crédit : 421 - Personnel - Rémunérations dues
            if (($this->cout_main_oeuvre ?? 0) > 0) {
                $this->creerEcritureComptable([
                    'type_ecriture' => 'main_oeuvre_directe',
                    'libelle' => 'Main d\'œuvre directe - Ordre '.$this->numero_ordre,
                    'description' => 'Charges de main d\'œuvre directe de production',
                    'compte_debit' => $comptes['main_oeuvre_directe'] ?? '621',
                    'compte_credit' => $comptes['cout_production'] ?? '37',
                    'montant_debit' => $this->cout_main_oeuvre,
                    'montant_credit' => $this->cout_main_oeuvre,
                    'montant_ht' => $this->cout_main_oeuvre,
                    'type_production' => 'mp',
                ]);
            }

            // 3. ÉCRITURE : Entrée en stock des produits finis
            // Débit : 35 - Stock de produits finis
            // Crédit : 37 - Production en cours
            $this->creerEcritureComptable([
                'type_ecriture' => 'fin_production',
                'libelle' => 'Entrée en stock PF - Ordre '.$this->numero_ordre,
                'description' => 'Entrée en stock des produits finis selon normes OHADA',
                'compte_debit' => $comptes['stock_produits_finis'] ?? '35',
                'compte_credit' => $comptes['stock_en_cours'] ?? '37',
                'montant_debit' => $coutTotal,
                'montant_credit' => $coutTotal,
                'montant_ht' => $coutTotal,
                'type_production' => 'mp',
            ]);

            Log::info('Écritures comptables OHADA créées pour l\'ordre '.$this->numero_ordre);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création des écritures comptables OHADA: '.$e->getMessage());
            throw $e;
        }
    }

    private function creerEcritureComptable($donnees)
    {
        $ecriture = EcritureComptableProduction::create([
            'numero_ecriture' => (new EcritureComptableProduction)->genererNumero(),
            'date_ecriture' => now()->toDateString(),
            'libelle' => $donnees['libelle'],
            'description' => $donnees['description'],
            'ordre_production_id' => $this->id,

            'ordre_production_uuid' => \App\Services\UuidForeignKeyResolver::routeIdentifier($this),
            // Utiliser le bon champ
            'compte_debit' => $donnees['compte_debit'],
            'compte_credit' => $donnees['compte_credit'],
            'montant_debit' => $donnees['montant_debit'],
            'montant_credit' => $donnees['montant_credit'],
            'montant_ht' => $donnees['montant_ht'],
            'montant_tva' => 0, // Pas de TVA sur les écritures de production
            'montant_ttc' => $donnees['montant_ht'],
            'type_ecriture' => $donnees['type_ecriture'],
            'type_production' => $donnees['type_production'],
            'statut' => 'brouillon',
            'responsable_id' => Auth::id(),

            'responsable_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),

            'notes' => 'Créée automatiquement lors de la finalisation de l\'ordre de production',
        ]);

        return $ecriture;
    }

    // Accesseurs calculés
    public function getQuantiteRestanteAttribute()
    {
        return max(0, $this->quantite_a_produire - $this->quantite_produite);
    }

    public function getDureeEstimeeAttribute()
    {
        if (! $this->date_debut || ! $this->date_fin_prevue) {
            return 0;
        }

        return \Carbon\Carbon::parse($this->date_debut)->diffInDays($this->date_fin_prevue);
    }

    public function getDureeReelleAttribute()
    {
        if (! $this->date_debut_reelle || ! $this->date_fin_reelle) {
            return 0;
        }

        return \Carbon\Carbon::parse($this->date_debut_reelle)->diffInDays($this->date_fin_reelle);
    }

    public function getEcartDureeAttribute()
    {
        return $this->duree_reelle - $this->duree_estimee;
    }

    public function getEcartQuantiteAttribute()
    {
        return $this->quantite_produite - $this->quantite_a_produire;
    }

    public function getRendementAttribute()
    {
        if ($this->quantite_a_produire <= 0) {
            return 0;
        }

        return round(($this->quantite_produite / $this->quantite_a_produire) * 100, 2);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'article_produit_id' => ['uuid' => 'article_produit_uuid', 'table' => 'articles'],
        ];
    }
}
