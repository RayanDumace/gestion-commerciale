<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;

class Facture extends Model
{
    use FiltersByAgency;
    protected $fillable = [
        'code_facture',
        'reference_externe',
        'client_id',
        'client_detail',
        'agence_id',
        'commercial_id',
        'acheteur',
        'vendeur_id',
        'vendeur',
        'mode_paiement',
        'mode_paiement_id',
        'remise',
        'escompte',
        'tva',
        'precompte',
        'acompte',
        'avance',
        'dernier_versement',
        'date_dernier_versement',
        'total_ht',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'total_ttc',
        'date_facture',
        'date_echeance',
        'commentaire',
        'commentaire_impression',
        'conditions_paiement',
        'source_bordereau_id',
        'source_proforma_id',
        'source_bon_commande_id',
        'statut',
        'motif_annulation',
        'date_annulation'
    ];

    protected $casts = [
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'date_annulation' => 'datetime',
        'date_dernier_versement' => 'datetime',
        'remise' => 'decimal:2',
        'escompte' => 'decimal:2',
        'tva' => 'decimal:2',
        'precompte' => 'decimal:2',
        'acompte' => 'decimal:2',
        'avance' => 'decimal:2',
        'dernier_versement' => 'decimal:2',
        'total_ht' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'total_ttc' => 'decimal:2',
    ];

    /**
     * Génère automatiquement le code facture
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($facture) {
            if (empty($facture->code_facture)) {
                $facture->code_facture = self::genererCodeFacture($facture);
            }
            if (empty($facture->statut)) {
                $facture->statut = 'en_attente';
            }
        });
    }

    /**
     * Génère le code de la facture au format FAC-VVAA-MMJJHHMMSS
     * VV = ID ville, AA = ID agence
     */
    public static function genererCodeFacture($facture = null)
    {
        $now = Carbon::now();
        $prefix = 'FAC';

        // ID ville (2 caractères)
        $villeId = '00';
        if ($facture && $facture->agence_id) {
            $agence = Agence::find($facture->agence_id);
            if ($agence && $agence->ville_id) {
                $villeId = str_pad($agence->ville_id, 2, '0', STR_PAD_LEFT);
            }
        }

        // Code agence (2 caractères)
        $codeAgence = '00';
        if ($facture && $facture->agence_id) {
            $codeAgence = str_pad($facture->agence_id, 2, '0', STR_PAD_LEFT);
        }

        // Année (2 caractères)
        $annee = $now->format('y');

        // Date et heure: MM JJ HH MM SS
        $dateHeure = $now->format('mdHis');

        return $prefix . '-' . $villeId . $codeAgence . $annee . '-' . $dateHeure;
    }

    /**
     * Relation avec le client
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    /**
     * Relation avec le commercial
     */
    public function commercial(): BelongsTo
    {
        return $this->belongsTo(Commercial::class);
    }

    /**
     * Relation avec le vendeur
     */
    public function vendeur(): BelongsTo
    {
        return $this->belongsTo(Vendeur::class);
    }

    /**
     * Relation avec le mode de paiement
     */
    public function modePaiement(): BelongsTo
    {
        return $this->belongsTo(ModePaiement::class);
    }

    /**
     * Relation avec le bordereau source
     */
    public function bordereauSource(): BelongsTo
    {
        return $this->belongsTo(BordereauLivraison::class, 'source_bordereau_id');
    }

    /**
     * Relation avec le proforma source
     */
    public function proformaSource(): BelongsTo
    {
        return $this->belongsTo(Proforma::class, 'source_proforma_id');
    }

    /**
     * Relation avec le bon de commande source
     */
    public function bonCommandeSource(): BelongsTo
    {
        return $this->belongsTo(BonCommande::class, 'source_bon_commande_id');
    }

    /**
     * Relation avec les lignes de la facture
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneFacture::class);
    }

    /**
     * Relation avec les articles (alias pour compatibilité)
     */
    public function articles(): HasMany
    {
        return $this->lignes();
    }

    /**
     * Relation avec les paiements
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'facture_id');
    }

    /**
     * Relation avec le suivi des créances
     */
    public function suiviCreance(): HasMany
    {
        return $this->hasMany(SuiviCreance::class, 'facture_id');
    }

    /**
     * Relation avec les avoirs
     */
    public function avoirs(): HasMany
    {
        return $this->hasMany(Avoir::class, 'facture_reference');
    }

    /**
     * Relation avec les avoirs validés uniquement (pour le calcul du reste à payer).
     */
    public function avoirsValides(): HasMany
    {
        return $this->hasMany(Avoir::class, 'facture_reference')->where('statut', 'valide');
    }

    /**
     * Somme TTC des avoirs validés liés à cette facture.
     */
    public function getAvoirsValidesMontantTtcAttribute(): float
    {
        if ($this->relationLoaded('avoirsValides')) {
            return (float) $this->avoirsValides->sum('montant_ttc');
        }
        return (float) $this->avoirs()->where('statut', 'valide')->sum('montant_ttc');
    }

    /**
     * Calcule le reste à payer (total TTC − acompte − paiements − avoirs validés).
     */
    public function getResteAPayerAttribute()
    {
        $totalTtc = (float) ($this->total_ttc ?? 0);
        $acompte = (float) ($this->acompte ?? 0);
        $paiements = (float) $this->paiements()->sum('montant');
        $avoirsValides = $this->avoirs_valides_montant_ttc;
        return $totalTtc - $acompte - $paiements - $avoirsValides;
    }

    /**
     * Vérifie si la facture est complètement payée
     */
    public function getEstCompletementPayeeAttribute()
    {
        return $this->reste_a_payer <= 0;
    }

    /**
     * Calcule le total payé (acompte + paiements). Les avoirs validés réduisent le reste à payer, pas ce total.
     */
    public function getTotalPayeAttribute()
    {
        return $this->acompte + $this->paiements()->sum('montant');
    }

    /**
     * Valider une facture
     */
    public function valider()
    {
        DB::beginTransaction();
        try {
            $this->update(['statut' => 'validee']);

            // Diminuer le stock pour chaque ligne de facture
            foreach ($this->lignes as $ligne) {
                if ($ligne->article_id) {
                    // Calculer la quantité réelle à déduire en tenant compte du type d'unité
                    $quantiteADeduire = $ligne->quantite;
                    if (isset($ligne->type_unite) && $ligne->type_unite === 'pack') {
                        $quantiteADeduire = $ligne->quantite * 24; // Pack de 24 pièces
                    }
                    
                    $stockParEntrepot = StockParEntrepot::where('article_id', $ligne->article_id)
                        ->where('entrepot_id', $this->agence_id)
                        ->first();

                    if ($stockParEntrepot) {
                        // Vérifier le stock disponible
                        if ($stockParEntrepot->stock_actuel < $quantiteADeduire) {
                            $uniteAffichage = $ligne->type_unite === 'pack' 
                                ? "{$ligne->quantite} packs ({$quantiteADeduire} pièces)" 
                                : "{$quantiteADeduire} pièces";
                            throw new \Exception(
                                "Stock insuffisant pour l'article '{$ligne->nom}'. " .
                                "Stock disponible: {$stockParEntrepot->stock_actuel} pièces, " .
                                "Quantité demandée: {$uniteAffichage}"
                            );
                        }
                        
                        $stockParEntrepot->retirerStock($quantiteADeduire);
                        
                        Log::info('Stock déduit pour validation facture', [
                            'facture_id' => $this->id,
                            'article_id' => $ligne->article_id,
                            'quantite_facture' => $ligne->quantite,
                            'type_unite' => $ligne->type_unite ?? 'pack',
                            'quantite_deduite' => $quantiteADeduire,
                            'stock_restant' => $stockParEntrepot->stock_actuel
                        ]);
                    }
                }
            }

            // Créer un encaissement automatique
            $this->creerEncaissement();

            DB::commit();
            return $this;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de la facture', [
                'facture_id' => $this->id,
                'erreur' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Annuler une facture
     */
    public function annuler($motif = null)
    {
        $this->update([
            'statut' => 'annulee',
            'motif_annulation' => $motif,
            'date_annulation' => now()
        ]);

        return $this;
    }

    /**
     * Créer un encaissement automatique
     */
    protected function creerEncaissement()
    {
        if (!$this->agence_id) {
            return;
        }

        $caisse = Caisse::where('agence_id', $this->agence_id)
            ->where('statut', 'active')
            ->where('type', 'principale')
            ->first();

        if (!$caisse) {
            $caisse = Caisse::where('agence_id', $this->agence_id)
                ->where('statut', 'active')
                ->first();
        }

        if (!$caisse) {
            return;
        }

        $caissier = $caisse->caissier ?? Caissier::where('agence_id', $this->agence_id)
            ->where('statut', 'actif')
            ->first();

        if (!$caissier) {
            return;
        }

        MouvementCaisse::create([
            'caisse_id' => $caisse->id,
            'caissier_id' => $caissier->id,
            'type_mouvement' => 'entree',
            'montant' => $this->total_ttc ?? 0,
            'description' => "Encaissement facture {$this->code_facture}",
            'date_operation' => now(),
            'statut' => 'valide',
            'motif' => 'Validation de facture',
            'document' => $this->code_facture
        ]);
    }

    /**
     * Vérifier si la facture est en attente
     */
    public function isEnAttente()
    {
        return $this->statut === 'en_attente';
    }

    /**
     * Vérifier si la facture est validée
     */
    public function isValidee()
    {
        return $this->statut === 'validee';
    }

    /**
     * Vérifier si la facture est annulée
     */
    public function isAnnulee()
    {
        return $this->statut === 'annulee';
    }
}

