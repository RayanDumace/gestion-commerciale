<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;

class FactureVenteDirect extends Model
{
    use FiltersByAgency;
    protected $fillable = [
        'type_facture',
        'type_document',
        'reference_externe',
        'code_facture',
        'client_id',
        'agence_id',
        'client_detail',
        'commercial_id',
        'acheteur',
        'vendeur',
        'vendeur_id',
        'mode_paiement',
        'mode_paiement_id',
        'remise',
        'remise_id',
        'motif_remise_id',
        'justification_remise',
        'escompte',
        'tva',
        'precompte',
        'acompte',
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
        'statut',
        'converti',
        'motif_annulation',
        'date_annulation',
        'annule_par',
        'confirme_par',
        'valide_par',
        'created_by'
    ];

    protected $casts = [
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'date_annulation' => 'datetime',
        'remise' => 'decimal:2',
        'escompte' => 'decimal:2',
        'tva' => 'decimal:2',
        'precompte' => 'decimal:2',
        'acompte' => 'decimal:2',
        'total_ht' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'total_ttc' => 'decimal:2',
    ];

    /**
     * Attributs supplémentaires à inclure lors de la sérialisation JSON
     */
    protected $appends = [
        'cree_par_nom',
        'valide_par_nom',
        'annule_par_nom',
    ];

    /**
     * Génère automatiquement le code facture au format FV + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($facture) {
            if (empty($facture->code_facture)) {
                $facture->code_facture = self::genererNumeroFacture($facture);
            }
            // Définir automatiquement le type_document à 'bon_livraison'
            if (empty($facture->type_document)) {
                $facture->type_document = 'bon_livraison';
            }
            // Définir le statut initial à 'en_attente' au lieu de 'validée'
            if (empty($facture->statut)) {
                $facture->statut = 'en_attente';
            }
        });
    }

    /**
     * Génère le numéro de facture selon le nouveau format
     */
    public static function genererNumeroFacture($facture = null)
    {
        $now = Carbon::now();

        // Format: FV + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
        $prefix = 'FV';

        // ID ville (2 caractères) - utiliser l'ID de l'agence si disponible
        $villeId = '00'; // Valeur par défaut
        if ($facture && $facture->agence_id) {
            $agence = \App\Models\Agence::find($facture->agence_id);
            if ($agence && $agence->ville_id) {
                $villeId = str_pad($agence->ville_id, 2, '0', STR_PAD_LEFT);
            }
        }

        // Code agence (2 caractères) - utiliser l'ID de l'agence
        $codeAgence = '00'; // Valeur par défaut
        if ($facture && $facture->agence_id) {
            $codeAgence = str_pad($facture->agence_id, 2, '0', STR_PAD_LEFT);
        }

        // Année (2 caractères)
        $annee = $now->format('y');

        // Date et heure: MM JJ HH MM SS
        $dateHeure = $now->format('mdHis');

        return $prefix . $villeId . $codeAgence . $annee . $dateHeure;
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

    public function remiseSelectionnee(): BelongsTo
    {
        return $this->belongsTo(Remise::class, 'remise_id');
    }

    public function motifRemise(): BelongsTo
    {
        return $this->belongsTo(MotifRemise::class, 'motif_remise_id');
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
     * Relation avec les lignes de la facture
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneFactureVenteDirect::class);
    }

    /**
     * Relation avec les articles de la facture (alias pour compatibilité)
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
        return $this->hasMany(Paiement::class, 'facture_vente_direct_id');
    }

    /**
     * Relation avec les avoirs (facture_reference = id de cette FactureVenteDirect).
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
     * Relation avec le suivi des créances
     */
    public function suiviCreance(): HasMany
    {
        return $this->hasMany(SuiviCreance::class, 'facture_id');
    }

    /**
     * Indique si cette FVD est un document créance (créance manuelle, proforma)
     * et peut recevoir un encaissement "créance" via la caisse.
     * Une FVD "vente directe" (payée à la caisse à la facturation) ne doit pas être une créance.
     */
    public function isDocumentCreance(): bool
    {
        if (in_array($this->type_document, ['creance_manuelle', 'proforma'], true)) {
            return true;
        }
        return $this->suiviCreance()->exists();
    }

    /**
     * Relation avec les alertes de créances
     */
    public function alertesCreances(): HasMany
    {
        return $this->hasMany(AlerteCreance::class, 'creance_id');
    }

    /**
     * Relation avec l'utilisateur qui a annulé la facture
     */
    public function annulePar(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'annule_par');
    }

    /**
     * Relation avec l'utilisateur qui a confirmé la facture
     */
    public function confirmePar(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'confirme_par');
    }

    /**
     * Relation avec l'utilisateur qui a validé la facture
     */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a créé la facture
     */
    public function creePar(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a créé la facture
     */
    public function getCreeParNomAttribute()
    {
        // Utiliser created_by qui correspond à l'utilisateur connecté qui a créé le document
        if (!$this->created_by) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('creePar') && $this->creePar) {
                $user = $this->creePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (!$user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && !$user->authenticatable) {
                    return $user->name ?? '-';
                }
            }
            
            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->created_by);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }
            
            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            // Log pour debug
            Log::debug('Erreur dans getCreeParNomAttribute', [
                'facture_id' => $this->id,
                'created_by' => $this->created_by,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a validé la facture
     */
    public function getValideParNomAttribute()
    {
        if (!$this->valide_par) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('validePar') && $this->validePar) {
                $user = $this->validePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (!$user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && !$user->authenticatable) {
                    return $user->name ?? '-';
                }
            }
            
            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->valide_par);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }
            
            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            // Log pour debug
            Log::debug('Erreur dans getValideParNomAttribute', [
                'facture_id' => $this->id,
                'valide_par' => $this->valide_par,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a annulé la facture
     */
    public function getAnnuleParNomAttribute()
    {
        if (!$this->annule_par) {
            return '-';
        }
        try {
            // Essayer d'abord avec la relation si elle est chargée
            if ($this->relationLoaded('annulePar') && $this->annulePar) {
                $user = $this->annulePar;
                if ($user->relationLoaded('authenticatable') && $user->authenticatable) {
                    return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                }
                // Charger authenticatable si pas encore chargé
                if (!$user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && !$user->authenticatable) {
                    return $user->name ?? '-';
                }
            }
            
            // Si la relation n'est pas chargée, charger directement depuis la base
            $user = User::with('authenticatable')->find($this->annule_par);
            if ($user && $user->authenticatable) {
                return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
            }
            
            // Fallback : utiliser le nom du User si authenticatable n'existe pas
            if ($user) {
                return $user->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::debug('Erreur dans getAnnuleParNomAttribute', [
                'facture_id' => $this->id,
                'annule_par' => $this->annule_par,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        return '-';
    }

    /**
     * Calcule le total HT de la facture
     */
    public function getTotalHTAttribute($value)
    {
        if ($value) {
            return $value;
        }

        return $this->articles->sum(function ($article) {
            return $article->quantite * $article->prix_vente_ht;
        });
    }

    /**
     * Calcule le total TTC de la facture
     */
    public function getTotalTTCAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $totalHT = $this->getTotalHTAttribute($value);
        $remise = $totalHT * ($this->remise / 100);
        $escompte = ($totalHT - $remise) * ($this->escompte / 100);
        $baseTVA = $totalHT - $remise - $escompte;
        $tva = $baseTVA * ($this->tva / 100);

        return $baseTVA + $tva;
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
     * Valider une facture (changer le statut et le type_document)
     */
    public function valider(?int $caisseId = null)
    {
        DB::beginTransaction();
        try {
            // Changer le statut et le type_document
            // Utiliser 'validee' sans accent (cohérent avec la migration de normalisation)
            // Inclure valide_par s'il a été défini avant (par exemple dans le contrôleur)
            // Sinon, définir valide_par avec l'utilisateur actuellement connecté
            $updateData = [
                'statut' => 'validee', // Sans accent, cohérent avec la base de données
                'type_document' => 'facture'
            ];
            
            // Toujours définir valide_par avec l'utilisateur connecté lors de la validation
            // Utiliser Auth::id() directement pour être sûr
            if (Auth::check() && Schema::hasColumn('facture_vente_directs', 'valide_par')) {
                $updateData['valide_par'] = Auth::id();
            }
            
            $this->update($updateData);
            
            // Recharger depuis la base pour s'assurer que valide_par est bien là
            $this->refresh();
            
            // Vérifier directement dans la base que valide_par est bien enregistré
            $valideParFromDb = DB::table('facture_vente_directs')->where('id', $this->id)->value('valide_par');
            
            Log::info('Facture validée avec valide_par', [
                'facture_id' => $this->id,
                'code_facture' => $this->code_facture,
                'valide_par_in_model' => $this->valide_par,
                'valide_par_from_db' => $valideParFromDb,
                'auth_id' => Auth::id(),
                'statut' => $this->statut
            ]);

            // Diminuer le stock par agence pour chaque ligne de facture
            // Les services n'ont pas de stock et sont exclus de cette déduction
            foreach ($this->lignes as $ligne) {
                // Vérifier si l'article est un service (pas de déduction de stock)
                $article = $ligne->article;
                if ($article && $article->type === 'service') {
                    Log::info('Service détecté - pas de déduction de stock', [
                        'facture_id' => $this->id,
                        'article_id' => $ligne->article_id,
                        'article_nom' => $ligne->designation
                    ]);
                    continue; // Passer au prochain article sans déduire de stock
                }

                // Calculer la quantité réelle à déduire en tenant compte du prix_pour et du multiplicateur
                $prixPour = $ligne->prix_pour ?? 'pack';
                $multiplicateur = floatval($ligne->multiplicateur ?? 1);
                $quantite = floatval($ligne->quantite);
                
                // Le stock est toujours en pièces dans la base de données
                // Le multiplicateur indique combien de pièces il y a dans un pack
                if ($prixPour === 'pack') {
                    // Prix pour 1 pack : quantité (en packs) × multiplicateur (pièces/pack) = quantité en pièces
                    // Ex: 2 packs × 24 pièces/pack = 48 pièces
                    $quantiteADeduire = $quantite * $multiplicateur;
                } else {
                    // Prix pour 1 pièce : la quantité est déjà en pièces, pas besoin de multiplier par le multiplicateur
                    // Ex: 2 pièces = 2 pièces (le multiplicateur ne s'applique pas ici)
                    $quantiteADeduire = $quantite;
                }
                
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_id', $ligne->article_id)
                    ->where('entrepot_id', $this->agence_id)
                    ->first();

                if ($stockParEntrepot) {
                    // Vérifier le stock disponible avec conversion explicite en float
                    $stockDisponible = (float) $stockParEntrepot->stock_actuel;
                    $quantiteADeduireFloat = (float) $quantiteADeduire;
                    
                    if ($stockDisponible < $quantiteADeduireFloat) {
                        $uniteAffichage = $prixPour === 'pack' 
                            ? "{$quantite} packs ({$quantiteADeduireFloat} pièces)" 
                            : "{$quantiteADeduireFloat} pièces";
                        throw new \Exception(
                            "Stock insuffisant pour l'article '{$ligne->designation}'. " .
                            "Stock disponible: {$stockDisponible} pièces, " .
                            "Quantité demandée: {$uniteAffichage}"
                        );
                    }
                    
                    $stockParEntrepot->retirerStock($quantiteADeduireFloat);

                    Log::info('Stock diminué lors de la validation de la facture', [
                        'facture_id' => $this->id,
                        'article_id' => $ligne->article_id,
                        'agence_id' => $this->agence_id,
                        'quantite_facture' => $ligne->quantite,
                        'prix_pour' => $prixPour,
                        'multiplicateur' => $multiplicateur,
                        'quantite_retiree' => $quantiteADeduire,
                        'nouveau_stock' => $stockParEntrepot->stock_actuel
                    ]);
                } else {
                    // Créer un enregistrement avec stock négatif si nécessaire
                    \App\Models\StockParEntrepot::create([
                        'article_id' => $ligne->article_id,
                        'entrepot_id' => $this->agence_id,
                        'stock_actuel' => -$quantiteADeduire,
                        'stock_min' => $ligne->article->stock_min ?? 0,
                        'stock_max' => $ligne->article->stock_max ?? 0,
                        'seuil_alerte' => $ligne->article->seuil_alerte ?? 0
                    ]);

                    Log::info('Stock négatif créé lors de la validation de la facture', [
                        'facture_id' => $this->id,
                        'article_id' => $ligne->article_id,
                        'agence_id' => $this->agence_id,
                        'quantite_facture' => $ligne->quantite,
                        'prix_pour' => $prixPour,
                        'multiplicateur' => $multiplicateur,
                        'stock_negatif' => -$quantiteADeduire
                    ]);
                }
            }

            // Valider la sortie de stock associée
            $sortieStock = \App\Models\SortieStock::where('numero', 'SD-' . $this->code_facture)->first();
            if ($sortieStock && $sortieStock->statut === 'en_attente') {
                $sortieStock->update([
                    'statut' => 'validee', // Sans accent pour la contrainte CHECK
                    'valide_par' => Auth::id(),
                    'date_validation' => now()
                ]);

                Log::info('Sortie de stock validée automatiquement avec la facture', [
                    'facture_id' => $this->id,
                    'sortie_stock_id' => $sortieStock->id,
                    'numero_sortie' => $sortieStock->numero
                ]);
            }

            // Créer un encaissement automatiquement avec le caisse_id fourni
            $this->creerEncaissement($caisseId);

            DB::commit();
            return $this;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de la facture et diminution du stock', [
                'facture_id' => $this->id,
                'erreur' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Créer un encaissement automatiquement lors de la validation de la facture
     */
    protected function creerEncaissement(?int $caisseId = null)
    {
        // Vérifier qu'il y a une agence
        if (!$this->agence_id) {
            Log::warning('Impossible de créer un encaissement : agence non définie', [
                'facture_id' => $this->id,
                'code_facture' => $this->code_facture
            ]);
            return;
        }

        // Si un caisse_id est fourni, l'utiliser directement
        if ($caisseId) {
            $caisse = \App\Models\Caisse::find($caisseId);
            if (!$caisse || $caisse->statut !== 'active') {
                Log::warning('Impossible de créer un encaissement : caisse spécifiée introuvable ou inactive', [
                    'facture_id' => $this->id,
                    'code_facture' => $this->code_facture,
                    'caisse_id' => $caisseId
                ]);
                return;
            }
        } else {
            // Trouver la caisse principale active de l'agence
            $caisse = \App\Models\Caisse::where('agence_id', $this->agence_id)
                ->where('statut', 'active')
                ->where('type', 'principale')
                ->first();

            // Si pas de caisse principale, prendre n'importe quelle caisse active
            if (!$caisse) {
                $caisse = \App\Models\Caisse::where('agence_id', $this->agence_id)
                    ->where('statut', 'active')
                    ->first();
            }

            // Si toujours pas de caisse, logger et sortir
            if (!$caisse) {
                Log::warning('Impossible de créer un encaissement : aucune caisse active trouvée', [
                    'facture_id' => $this->id,
                    'code_facture' => $this->code_facture,
                    'agence_id' => $this->agence_id
                ]);
                return;
            }
        }

        // Trouver le caissier responsable de la caisse ou un caissier actif de l'agence
        $caissier = $caisse->caissier;

        if (!$caissier) {
            $caissier = \App\Models\Caissier::where('agence_id', $this->agence_id)
                ->where('statut', 'actif')
                ->first();
        }

        // Si pas de caissier trouvé, logger et sortir sans créer l'encaissement
        if (!$caissier) {
            Log::warning('Impossible de créer un encaissement : aucun caissier actif trouvé', [
                'facture_id' => $this->id,
                'code_facture' => $this->code_facture,
                'agence_id' => $this->agence_id,
                'caisse_id' => $caisse->id
            ]);
            return;
        }

        // Créer le mouvement d'encaissement (utiliser 'entree' pour compatibilité SQLite)
        $mouvement = \App\Models\MouvementCaisse::create([
            'caisse_id' => $caisse->id,
            'caissier_id' => $caissier->id,
            'type_mouvement' => 'entree',
            'montant' => $this->total_ttc ?? 0,
            'description' => "Encaissement facture {$this->code_facture} - Client: {$this->acheteur}",
            'date_operation' => now(),
            'statut' => 'valide',
            'motif' => 'Validation de facture',
            'document' => $this->code_facture
        ]);

        Log::info('Encaissement créé automatiquement lors de la validation de la facture', [
            'facture_id' => $this->id,
            'code_facture' => $this->code_facture,
            'mouvement_id' => $mouvement->id,
            'caisse_id' => $caisse->id,
            'caissier_id' => $caissier->id,
            'montant' => $this->total_ttc
        ]);
    }

    /**
     * Vérifier si la facture est en attente de validation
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
}
