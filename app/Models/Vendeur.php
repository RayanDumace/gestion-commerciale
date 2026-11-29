<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendeur extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $fillable = [
        'code',
        'nom',
        'prenom',
        'email',
        'telephone',
        'telephone_portable',
        'matricule',
        'date_embauche',
        'statut',
        'poste',
        'departement',
        'superviseur',
        'adresse',
        'ville',
        'pays',
        'zone_geographique',
        'commission_base',
        'commission_supplementaire',
        'objectif_mensuel',
        'objectif_annuel',
        'chiffre_affaires_actuel',
        'banque',
        'numero_compte',
        'code_banque',
        'numero_cni',
        'date_naissance',
        'lieu_naissance',
        'sexe',
        'notes',
        'competences',
        'langues_parlees',
        'vehicule_personnel',
        'permis_conduire',
        'contact_urgence_nom',
        'contact_urgence_telephone',
        'contact_urgence_relation',
        'agence_id',
        'actif',

        'agence_uuid', ];

    protected $casts = [
        'date_embauche' => 'date',
        'date_naissance' => 'date',
        'commission_base' => 'decimal:2',
        'commission_supplementaire' => 'decimal:2',
        'objectif_mensuel' => 'decimal:2',
        'objectif_annuel' => 'decimal:2',
        'chiffre_affaires_actuel' => 'decimal:2',
        'vehicule_personnel' => 'boolean',
        'actif' => 'boolean',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'pays' => 'Cameroun',
        'commission_base' => 0,
        'commission_supplementaire' => 0,
        'objectif_mensuel' => 0,
        'objectif_annuel' => 0,
        'chiffre_affaires_actuel' => 0,
        'vehicule_personnel' => false,
        'actif' => true,
    ];

    /**
     * Accesseurs à inclure lors de la sérialisation JSON
     */
    protected $appends = [
        'nom_complet',
        'statut_label',
        'realisation_mensuelle',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_uuid', 'uuid');
    }

    /**
     * Relation avec les factures
     */
    public function factures(): HasMany
    {
        return $this->hasMany(FactureVenteDirect::class, 'vendeur_uuid', 'uuid');
    }

    /**
     * Relation morphOne vers User (authentification)
     */
    public function user()
    {
        $columns = User::authenticatableColumns();

        return $this->morphOne(User::class, 'authenticatable', 'authenticatable_type', $columns['key'], $columns['owner_key']);
    }

    /**
     * Accesseur pour le nom complet
     */
    public function getNomCompletAttribute()
    {
        return trim($this->nom.' '.($this->prenom ?? ''));
    }

    /**
     * Accesseur pour le statut en français
     */
    public function getStatutLabelAttribute()
    {
        $labels = [
            'actif' => 'Actif',
            'inactif' => 'Inactif',
            'en_conge' => 'En congé',
            'licencie' => 'Licencié',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    /**
     * Accesseur pour le sexe en français
     */
    public function getSexeLabelAttribute()
    {
        $labels = ['M' => 'Masculin', 'F' => 'Féminin'];

        return $labels[$this->sexe] ?? $this->sexe;
    }

    /**
     * Accesseur pour l'âge
     */
    public function getAgeAttribute()
    {
        if (! $this->date_naissance) {
            return null;
        }

        return Carbon::parse($this->date_naissance)->age;
    }

    /**
     * Accesseur pour l'ancienneté
     */
    public function getAncienneteAttribute()
    {
        if (! $this->date_embauche) {
            return null;
        }

        return Carbon::parse($this->date_embauche)->diffInYears(Carbon::now());
    }

    /**
     * Accesseur pour la réalisation mensuelle
     */
    public function getRealisationMensuelleAttribute()
    {
        if ($this->objectif_mensuel <= 0) {
            return 0;
        }

        return ($this->chiffre_affaires_actuel / $this->objectif_mensuel) * 100;
    }

    /**
     * Accesseur pour la commission totale
     */
    public function getCommissionTotaleAttribute()
    {
        return $this->commission_base + $this->commission_supplementaire;
    }

    /**
     * Scope pour les vendeurs actifs
     */
    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif')->where('actif', true);
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour filtrer par zone géographique
     */
    public function scopeParZone($query, $zone)
    {
        return $query->where('zone_geographique', $zone);
    }

    /**
     * Scope pour filtrer par département
     */
    public function scopeParDepartement($query, $departement)
    {
        return $query->where('departement', $departement);
    }

    /**
     * Scope pour les vendeurs avec véhicule personnel
     */
    public function scopeAvecVehicule($query)
    {
        return $query->where('vehicule_personnel', true);
    }

    /**
     * Méthode pour mettre à jour le chiffre d'affaires
     */
    public function mettreAJourChiffreAffaires($montant)
    {
        $this->increment('chiffre_affaires_actuel', $montant);
    }

    /**
     * Méthode pour réinitialiser le chiffre d'affaires
     */
    public function reinitialiserChiffreAffaires()
    {
        $this->update(['chiffre_affaires_actuel' => 0]);
    }

    /**
     * Méthode pour vérifier si le vendeur est actif
     */
    public function estActif()
    {
        return $this->statut === 'actif' && $this->actif;
    }

    /**
     * Méthode pour vérifier si le vendeur peut vendre
     */
    public function peutVendre()
    {
        return $this->statut === 'actif' || $this->statut === 'en_conge';
    }

    /**
     * Calculer la commission totale pour une période donnée
     */
    public function calculerCommission($montantCA, $periode = 'mois')
    {
        $commissionBase = ($montantCA * $this->commission_base) / 100;
        $commissionSupplementaire = ($montantCA * $this->commission_supplementaire) / 100;

        return [
            'base' => $commissionBase,
            'supplementaire' => $commissionSupplementaire,
            'totale' => $commissionBase + $commissionSupplementaire,
        ];
    }

    /**
     * Calculer la performance sur une période donnée
     */
    public function calculerPerformance($dateDebut = null, $dateFin = null)
    {
        if (! $dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (! $dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $ventes = $this->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');
        $nombreVentes = $ventes->count();
        $moyenneVente = $nombreVentes > 0 ? $totalCA / $nombreVentes : 0;

        $realisation = $this->objectif_mensuel > 0 ?
            ($totalCA / $this->objectif_mensuel) * 100 : 0;

        $commissions = $this->calculerCommission($totalCA);

        return [
            'periode' => [
                'debut' => $dateDebut,
                'fin' => $dateFin,
            ],
            'ventes' => [
                'nombre' => $nombreVentes,
                'total_ca' => $totalCA,
                'moyenne' => $moyenneVente,
            ],
            'objectifs' => [
                'mensuel' => $this->objectif_mensuel,
                'realisation' => round($realisation, 1),
            ],
            'commissions' => $commissions,
        ];
    }

    /**
     * Obtenir les statistiques de performance par jour
     */
    public function performanceQuotidienne($dateDebut = null, $dateFin = null)
    {
        if (! $dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (! $dateFin) {
            $dateFin = now()->endOfMonth();
        }

        return $this->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->selectRaw('
                DATE(date_facture) as date,
                COUNT(*) as nombre_ventes,
                SUM(total_ttc) as ca_jour,
                AVG(total_ttc) as moyenne_vente
            ')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    /**
     * Obtenir les meilleurs clients
     */
    public function meilleursClients($limite = 10, $dateDebut = null, $dateFin = null)
    {
        if (! $dateDebut) {
            $dateDebut = now()->subMonths(3);
        }
        if (! $dateFin) {
            $dateFin = now();
        }

        $colonneClient = UuidForeignKeyResolver::columnFor('facture_vente_directs', 'client_uuid');

        return $this->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->selectRaw($colonneClient.',
                COUNT(*) as nombre_ventes,
                SUM(total_ttc) as ca_total,
                AVG(total_ttc) as moyenne_vente
            ')
            ->groupBy($colonneClient)
            ->orderBy('ca_total', 'desc')
            ->limit($limite)
            ->get();
    }

    /**
     * Calculer l'efficacité commerciale (CA par jour de travail)
     */
    public function calculerEfficacite($dateDebut = null, $dateFin = null)
    {
        if (! $dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (! $dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $ventes = $this->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');
        $nombreJours = $dateDebut->diffInDays($dateFin) + 1;
        $efficacite = $nombreJours > 0 ? $totalCA / $nombreJours : 0;

        return [
            'ca_total' => $totalCA,
            'nombre_jours' => $nombreJours,
            'efficacite_jour' => $efficacite,
            'nombre_ventes' => $ventes->count(),
        ];
    }

    /**
     * Obtenir l'évolution des performances sur plusieurs mois
     */
    public function evolutionPerformance($nombreMois = 6)
    {
        $evolution = [];

        for ($i = $nombreMois - 1; $i >= 0; $i--) {
            $dateDebut = now()->subMonths($i)->startOfMonth();
            $dateFin = now()->subMonths($i)->endOfMonth();

            $performance = $this->calculerPerformance($dateDebut, $dateFin);

            $evolution[] = [
                'mois' => $dateDebut->format('Y-m'),
                'periode' => $dateDebut->format('M Y'),
                'ca' => $performance['ventes']['total_ca'],
                'nombre_ventes' => $performance['ventes']['nombre'],
                'realisation' => $performance['objectifs']['realisation'],
                'commission' => $performance['commissions']['totale'],
            ];
        }

        return $evolution;
    }

    /**
     * Vérifier si le vendeur a atteint ses objectifs
     */
    public function objectifsAtteints($periode = 'mois')
    {
        $performance = $this->calculerPerformance();
        $realisation = $performance['objectifs']['realisation'];

        return [
            'atteint' => $realisation >= 100,
            'realisation' => $realisation,
            'objectif' => $this->objectif_mensuel,
            'ca_actuel' => $performance['ventes']['total_ca'],
        ];
    }

    /**
     * Calculer le bonus de performance
     */
    public function calculerBonus($seuilBonus = 120)
    {
        $performance = $this->calculerPerformance();
        $realisation = $performance['objectifs']['realisation'];

        if ($realisation >= $seuilBonus) {
            $bonus = ($realisation - 100) * 0.01; // 1% par point au-dessus de 100%

            return [
                'eligible' => true,
                'pourcentage_bonus' => $bonus,
                'montant_bonus' => $performance['ventes']['total_ca'] * ($bonus / 100),
            ];
        }

        return [
            'eligible' => false,
            'pourcentage_bonus' => 0,
            'montant_bonus' => 0,
        ];
    }

    /**
     * Obtenir les statistiques de produits vendus
     */
    public function statistiquesProduits($dateDebut = null, $dateFin = null)
    {
        if (! $dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (! $dateFin) {
            $dateFin = now()->endOfMonth();
        }

        return $this->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->with(['lignes.article'])
            ->get()
            ->flatMap(function ($facture) {
                return $facture->lignes;
            })
            ->groupBy('article_uuid')
            ->map(function ($lignes) {
                $article = $lignes->first()->article;

                return [
                    'article_id' => $article->id,
                    'article_nom' => $article->nom,
                    'quantite_vendue' => $lignes->sum('quantite'),
                    'ca_article' => $lignes->sum(function ($ligne) {
                        return $ligne->quantite * $ligne->prix_vente_ht;
                    }),
                    'nombre_ventes' => $lignes->count(),
                ];
            })
            ->sortByDesc('ca_article')
            ->values();
    }

    /**
     * Scope pour les vendeurs performants (réalisation > 100%)
     */
    public function scopePerformants($query)
    {
        return $query->whereRaw('(chiffre_affaires_actuel / objectif_mensuel) * 100 >= 100');
    }

    /**
     * Scope pour les vendeurs en difficulté (réalisation < 50%)
     */
    public function scopeEnDifficulte($query)
    {
        return $query->whereRaw('(chiffre_affaires_actuel / objectif_mensuel) * 100 < 50');
    }

    /**
     * Scope pour les vendeurs par ancienneté
     */
    public function scopeParAnciennete($query, $annees)
    {
        return $query->where('date_embauche', '<=', now()->subYears($annees));
    }

    /**
     * Méthode pour archiver un vendeur
     */
    public function archiver()
    {
        $this->update([
            'statut' => 'licencie',
            'actif' => false,
        ]);
    }

    /**
     * Méthode pour réactiver un vendeur
     */
    public function reactiver()
    {
        $this->update([
            'statut' => 'actif',
            'actif' => true,
        ]);
    }

    /**
     * Méthode pour mettre en congé un vendeur
     */
    public function mettreEnConge()
    {
        $this->update(['statut' => 'en_conge']);
    }

    /**
     * Méthode pour terminer le congé d'un vendeur
     */
    public function terminerConge()
    {
        $this->update(['statut' => 'actif']);
    }

    /**
     * Accesseur pour le statut détaillé
     */
    public function getStatutDetailleAttribute()
    {
        $labels = [
            'actif' => 'Actif',
            'inactif' => 'Inactif',
            'en_conge' => 'En congé',
            'licencie' => 'Licencié',
        ];

        $statut = $labels[$this->statut] ?? $this->statut;

        if ($this->statut === 'actif' && ! $this->actif) {
            $statut .= ' (Archivé)';
        }

        return $statut;
    }

    /**
     * Accesseur pour l'ancienneté formatée
     */
    public function getAncienneteFormateeAttribute()
    {
        if (! $this->anciennete) {
            return 'Non renseignée';
        }

        $annees = $this->anciennete;
        if ($annees == 0) {
            return 'Moins d\'un an';
        } elseif ($annees == 1) {
            return '1 an';
        } else {
            return $annees.' ans';
        }
    }

    /**
     * Accesseur pour la performance colorée
     */
    public function getPerformanceColorAttribute()
    {
        $realisation = $this->realisation_mensuelle;

        if ($realisation >= 100) {
            return 'success';
        } elseif ($realisation >= 80) {
            return 'warning';
        } elseif ($realisation >= 50) {
            return 'info';
        } else {
            return 'danger';
        }
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
        ];
    }
}
