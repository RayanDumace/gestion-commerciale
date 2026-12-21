<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncPivotKeys;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transporteur extends Model
{
    use HasFactory, HasSyncUuid, ResolvesSyncPivotKeys, ResolvesSyncRelationKeys;

    protected $table = 'transporteurs';

    protected $fillable = [
        'agence_id',
        'agence_uuid',
        'nom',
        'adresse',
        'telephone',
        'email',
        'contact_principal',
        'numero_agrement',
        'actif',
        'frais_expedition_actif',
        'ville',
        'pays',
        'zone_geographique',
        'type_vehicule',
        'capacite_charge',
        'zone_couverture',
        'tarif_base',
        'tarif_km',
        'tarif_kg',
        'notes',
        'date_agrement',
        'date_expiration_agrement',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'frais_expedition_actif' => 'boolean',
        'date_agrement' => 'date',
        'date_expiration_agrement' => 'date',
        'tarif_base' => 'decimal:2',
        'tarif_km' => 'decimal:2',
        'tarif_kg' => 'decimal:2',
        'capacite_charge' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $attributes = [
        'actif' => true,
        'pays' => 'Burkina Faso',
        'tarif_base' => 0,
        'capacite_charge' => 0,
    ];

    public function agence()
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    /**
     * Agences auxquelles le transporteur est rattaché (relation many-to-many).
     * L'agence unique historique reste synchronisée avec la première sélection.
     */
    public function agences()
    {
        return $this->syncBelongsToMany(
            Agence::class,
            'transporteur_agences',
            'transporteur_uuid',
            'agence_uuid'
        )->withTimestamps();
    }

    /**
     * Relation avec les bordereaux de livraison
     */
    public function bordereauxLivraison()
    {
        return $this->syncHasMany(BordereauLivraison::class, 'transporteur_uuid', 'transporteur_id');
    }

    /**
     * Relation avec les livraisons
     */
    public function livraisons()
    {
        return $this->syncHasMany(Livraison::class, 'transporteur_uuid', 'transporteur_id');
    }

    /**
     * Règles de frais d'expédition configurées pour ce transporteur.
     */
    public function fraisExpeditions()
    {
        return $this->syncHasMany(TransporteurFraisExpedition::class, 'transporteur_uuid', 'transporteur_id')
            ->orderBy('ordre')
            ->orderBy('id');
    }

    /**
     * Compte de connexion associé (le transporteur est aussi livreur)
     */
    public function user()
    {
        $columns = User::authenticatableColumns();

        return $this->morphOne(User::class, 'authenticatable', 'authenticatable_type', $columns['key'], $columns['owner_key']);
    }

    /**
     * Relation avec les clients (via livraisons)
     */
    public function clients()
    {
        return $this->hasManyThrough(Client::class, Livraison::class);
    }

    /**
     * Scope pour les transporteurs actifs
     */
    public function scopeActif(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour les transporteurs inactifs
     */
    public function scopeInactif(Builder $query): Builder
    {
        return $query->where('actif', false);
    }

    /**
     * Scope pour rechercher par nom ou contact
     */
    public function scopeRecherche(Builder $query, string $term): Builder
    {
        return $query->where(function ($q) use ($term) {
            $q->where('nom', 'like', "%{$term}%")
                ->orWhere('contact_principal', 'like', "%{$term}%")
                ->orWhere('telephone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    /**
     * Scope pour filtrer par zone géographique
     */
    public function scopeParZone(Builder $query, string $zone): Builder
    {
        return $query->where('zone_geographique', $zone);
    }

    /**
     * Scope pour filtrer par type de véhicule
     */
    public function scopeParTypeVehicule(Builder $query, string $type): Builder
    {
        return $query->where('type_vehicule', $type);
    }

    /**
     * Accesseur pour le nom complet avec statut
     */
    public function getNomCompletAttribute(): string
    {
        $statut = $this->actif ? ' (Actif)' : ' (Inactif)';

        return $this->nom.$statut;
    }

    /**
     * Accesseur pour l'adresse complète
     */
    public function getAdresseCompleteAttribute(): string
    {
        $adresse = $this->adresse ?? '';
        $ville = $this->ville ? ", {$this->ville}" : '';
        $pays = $this->pays ? ", {$this->pays}" : '';

        return trim($adresse.$ville.$pays, ', ');
    }

    /**
     * Accesseur pour le contact principal formaté
     */
    public function getContactFormateAttribute(): string
    {
        $contact = $this->contact_principal ?? '';
        $telephone = $this->telephone ? " - {$this->telephone}" : '';
        $email = $this->email ? " ({$this->email})" : '';

        return $contact.$telephone.$email;
    }

    /**
     * Accesseur pour vérifier si l'agrément est expiré
     */
    public function getAgrementExpireAttribute(): bool
    {
        if (! $this->date_expiration_agrement) {
            return false;
        }

        return $this->date_expiration_agrement->isPast();
    }

    /**
     * Accesseur pour le statut de l'agrément
     */
    public function getStatutAgrementAttribute(): string
    {
        if (! $this->numero_agrement) {
            return 'Non renseigné';
        }

        if ($this->agrement_expire) {
            return 'Expiré';
        }

        if ($this->date_expiration_agrement && $this->date_expiration_agrement->diffInDays(now()) <= 30) {
            return 'Expire bientôt';
        }

        return 'Valide';
    }

    /**
     * Accesseur pour les statistiques de performance
     */
    public function getStatistiquesPerformanceAttribute(): array
    {
        $totalLivraisons = $this->livraisons()->count();
        $livraisonsTerminees = $this->livraisons()->where('statut', 'terminee')->count();
        $tauxReussite = $totalLivraisons > 0 ? round(($livraisonsTerminees / $totalLivraisons) * 100, 2) : 0;

        return [
            'total_livraisons' => $totalLivraisons,
            'livraisons_terminees' => $livraisonsTerminees,
            'taux_reussite' => $tauxReussite,
            'bordereaux_valides' => $this->bordereauxLivraison()->where('statut', 'valide')->count(),
            'bordereaux_en_attente' => $this->bordereauxLivraison()->where('statut', 'en_attente')->count(),
        ];
    }

    /**
     * Méthode pour activer le transporteur
     */
    public function activer(): bool
    {
        $this->actif = true;

        return $this->save();
    }

    /**
     * Méthode pour désactiver le transporteur
     */
    public function desactiver(): bool
    {
        $this->actif = false;

        return $this->save();
    }

    /**
     * Méthode pour basculer le statut
     */
    public function toggleStatut(): bool
    {
        $this->actif = ! $this->actif;

        return $this->save();
    }

    /**
     * Méthode pour vérifier si le transporteur peut être supprimé
     */
    public function peutEtreSupprime(): bool
    {
        return $this->livraisons()->count() === 0 && $this->bordereauxLivraison()->count() === 0;
    }

    /**
     * Méthode pour obtenir les informations de suppression
     */
    public function getInfoSuppression(): array
    {
        $livraisonsCount = $this->livraisons()->count();
        $bordereauxCount = $this->bordereauxLivraison()->count();

        return [
            'peut_supprimer' => $this->peutEtreSupprime(),
            'livraisons_count' => $livraisonsCount,
            'bordereaux_count' => $bordereauxCount,
            'message' => $this->peutEtreSupprime()
                ? 'Ce transporteur peut être supprimé.'
                : "Ce transporteur a {$livraisonsCount} livraison(s) et {$bordereauxCount} bordereau(x) associé(s). Supprimez d'abord ces éléments.",
        ];
    }

    /**
     * Méthode pour obtenir les zones de couverture
     */
    public function getZonesCouverture(): array
    {
        if (! $this->zone_couverture) {
            return [];
        }

        return array_map('trim', explode(',', $this->zone_couverture));
    }

    /**
     * Méthode pour définir les zones de couverture
     */
    public function setZonesCouverture(array $zones): void
    {
        $this->zone_couverture = implode(', ', array_filter($zones));
    }

    /**
     * Méthode pour vérifier si le transporteur couvre une zone
     */
    public function couvreZone(string $zone): bool
    {
        $zones = $this->getZonesCouverture();

        return in_array($zone, $zones);
    }

    /**
     * Méthode pour calculer le tarif pour une livraison
     */
    public function calculerTarif(float $distance = 0, float $poids = 0, ?string $mode = null, float $quantite = 0, float $duree = 0): float
    {
        // Si des règles de frais d'expédition sont activées, on les utilise.
        if ($this->frais_expedition_actif) {
            $regles = $this->relationLoaded('fraisExpeditions')
                ? $this->fraisExpeditions
                : $this->fraisExpeditions()->get();

            $reglesActives = $regles->where('actif', true)->values();

            if ($reglesActives->isNotEmpty()) {
                $regle = null;

                if ($mode) {
                    $regle = $reglesActives->firstWhere('mode_calcul', $mode);
                }

                if (! $regle) {
                    $regle = $reglesActives->firstWhere('par_defaut', true) ?? $reglesActives->first();
                }

                $valeur = match ($regle->mode_calcul) {
                    'quantite' => $quantite,
                    'poids' => $poids,
                    'distance' => $distance,
                    'temps' => $duree,
                    default => 0.0,
                };

                return $regle->calculerMontant((float) $valeur);
            }
        }

        // Repli: calcul historique basé sur les tarifs de base.
        $tarif = (float) $this->tarif_base;

        if ($distance > 0) {
            $tarifKm = (float) ($this->tarif_km ?? 0);
            $tarif += $distance * $tarifKm;
        }

        if ($poids > 0) {
            $tarifKg = (float) ($this->tarif_kg ?? 0);
            $tarif += $poids * $tarifKg;
        }

        return round($tarif, 2);
    }

    /**
     * Méthode pour obtenir les statistiques mensuelles
     */
    public function getStatistiquesMensuelles(?int $mois = null, ?int $annee = null): array
    {
        $mois = $mois ?? now()->month;
        $annee = $annee ?? now()->year;

        $livraisons = $this->livraisons()
            ->whereYear('date_livraison', $annee)
            ->whereMonth('date_livraison', $mois);

        return [
            'mois' => $mois,
            'annee' => $annee,
            'total_livraisons' => $livraisons->count(),
            'livraisons_terminees' => $livraisons->where('statut', 'terminee')->count(),
            'livraisons_en_cours' => $livraisons->where('statut', 'en_cours')->count(),
            'bordereaux_valides' => $this->bordereauxLivraison()
                ->whereYear('date_bordereau', $annee)
                ->whereMonth('date_bordereau', $mois)
                ->where('statut', 'valide')
                ->count(),
        ];
    }
}
