<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\Loggable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agence extends Model
{
    use HasSyncUuid, Loggable, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'identifiant',
        'libelle',
        'ville',
        'ville_id',
        'pays',
        'code_postal',
        'region',
        'quartier',
        'localisation',
        'depot',
        'tel_1',
        'tel_2',
        'fax',
        'email',
        'site_web',
        'contact_urgence',
        'tel_urgence',
        'responsable',
        'blocage_prix',
        'code_comptable',
        'compte_bancaire',
        'banque',
        'swift_code',
        'iban',
        'numero_contribuable',
        'registre_commerce',
        'numero_cnss',
        'type_agence',
        'statut',
        'date_ouverture',
        'date_fermeture',
        'capacite_stockage',
        'capacite_vente',
        'nombre_employes',
        'horaires_ouverture',
        'jours_fermeture',
        'systeme_securite',
        'camera_surveillance',
        'garde_securite',
        'zone_livraison',
        'zone_couverture',
        'rayon_livraison',
        'notes_maintenance',
        'equipements',
        'commentaires',
        'created_by',
        'updated_by',
        'last_activity',

        'ville_uuid', ];

    protected $casts = [
        'date_ouverture' => 'date',
        'date_fermeture' => 'date',
        'last_activity' => 'datetime',
        'systeme_securite' => 'boolean',
        'camera_surveillance' => 'boolean',
        'garde_securite' => 'boolean',
        'zone_livraison' => 'boolean',
        'rayon_livraison' => 'decimal:2',
        'capacite_stockage' => 'integer',
        'capacite_vente' => 'integer',
        'nombre_employes' => 'integer',
        'blocage_prix' => 'integer',
    ];

    protected $attributes = [
        'type_agence' => 'agence',
        'statut' => 'active',
        'systeme_securite' => false,
        'camera_surveillance' => false,
        'garde_securite' => false,
        'zone_livraison' => true,
    ];

    // Relations
    public function ville(): BelongsTo
    {
        return $this->syncBelongsTo(Ville::class, 'ville_uuid', 'ville_id');
    }

    public function vendeurs(): HasMany
    {
        return $this->syncHasMany(Vendeur::class, 'agence_uuid', 'agence_id');
    }

    public function factures(): HasMany
    {
        return $this->syncHasMany(FactureVenteDirect::class, 'agence_uuid', 'agence_id');
    }

    public function bordereauxLivraison(): HasMany
    {
        return $this->syncHasMany(BordereauLivraison::class, 'agence_uuid', 'agence_id');
    }

    public function stocksParEntrepot(): HasMany
    {
        return $this->syncHasMany(StockParEntrepot::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function entreesStock(): HasMany
    {
        return $this->syncHasMany(EntreeStock::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function sortiesStock(): HasMany
    {
        return $this->syncHasMany(SortieStock::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function mouvementsStock(): HasMany
    {
        return $this->syncHasMany(MouvementStock::class, 'agence_uuid', 'agence_id');
    }

    public function articles(): HasMany
    {
        return $this->syncHasMany(Article::class, 'localisation_uuid', 'localisation');
    }

    // Scopes pour le filtrage
    public function scopeActive($query)
    {
        return $query->where('statut', 'active');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_agence', $type);
    }

    public function scopeByRegion($query, $region)
    {
        return $query->where('region', $region);
    }

    public function scopeByVille($query, $ville)
    {
        return $query->where('ville', $ville);
    }

    public function scopeEntrepots($query)
    {
        return $query->where('type_agence', 'entrepot');
    }

    public function scopeAgences($query)
    {
        return $query->where('type_agence', 'agence');
    }

    /**
     * Scope pour exclure les agences en construction selon les paramètres société
     * Si l'option afficher_agences_construction n'est pas activée, exclure les agences en construction
     * Même les super admins ne verront pas ces agences si l'option n'est pas activée
     */
    public function scopeExcludeConstruction($query)
    {
        $parametreSociete = \App\Models\ParametreSociete::first();
        $afficherAgencesConstruction = $parametreSociete && $parametreSociete->afficher_agences_construction;

        // Si l'option n'est pas activée, exclure les agences en construction
        if (! $afficherAgencesConstruction) {
            $query->where('statut', '!=', 'en_construction');
        }

        return $query;
    }

    /**
     * Méthode statique pour obtenir les IDs des agences valides (excluant les agences en construction si l'option n'est pas activée)
     * Utile pour les requêtes avec whereIn('agence_id', ...) ou whereIn('entrepot_id', ...)
     */
    public static function getValidAgencyIds(): array
    {
        return static::excludeConstruction()->pluck('id')->toArray();
    }

    // Méthodes utilitaires
    public function getAdresseCompleteAttribute(): string
    {
        $adresse = $this->localisation;
        if ($this->quartier) {
            $adresse .= ', '.$this->quartier;
        }
        if ($this->attributes['ville'] ?? null) {
            $adresse .= ', '.$this->attributes['ville'];
        }
        if ($this->region) {
            $adresse .= ', '.$this->region;
        }
        if ($this->code_postal) {
            $adresse .= ' '.$this->code_postal;
        }

        // Utiliser uniquement le pays de la ville associée enregistré dans la table villes
        // Utiliser la relation ville() via ville_id si disponible
        $pays = null;
        if ($this->ville_id) {
            // Vérifier si la relation est chargée
            if ($this->relationLoaded('ville')) {
                $pays = $this->getRelation('ville')?->pays;
            } else {
                // Charger la relation si elle n'est pas déjà chargée
                $pays = $this->ville()->first()?->pays;
            }
        }

        // Afficher le pays seulement s'il existe et n'est pas vide
        if ($pays && trim($pays) !== '') {
            $adresse .= ', '.$pays;
        }

        return $adresse;
    }

    public function getStatutColorAttribute(): string
    {
        return match ($this->statut) {
            'active' => 'green',
            'inactive' => 'red',
            'en_construction' => 'yellow',
            'fermee' => 'gray',
            default => 'blue'
        };
    }

    public function getTypeAgenceColorAttribute(): string
    {
        return match ($this->type_agence) {
            'entrepot' => 'orange',
            'depot_principale' => 'purple',
            'agence' => 'blue',
            'bureau' => 'green',
            'direction' => 'indigo',
            default => 'gray'
        };
    }

    public function getAgeAttribute(): int
    {
        if (! $this->date_ouverture) {
            return 0;
        }

        return Carbon::parse($this->date_ouverture)->age;
    }

    public function isEntrepot(): bool
    {
        return $this->type_agence === 'entrepot';
    }

    public function isActive(): bool
    {
        return $this->statut === 'active';
    }

    public function canDeliver(): bool
    {
        return $this->zone_livraison && $this->isActive();
    }

    // Méthodes pour les statistiques
    public function getChiffreAffairesMensuel($mois = null, $annee = null): float
    {
        $query = $this->factures()->where('statut', 'validee');

        if ($mois && $annee) {
            $query->whereYear('date_facture', $annee)->whereMonth('date_facture', $mois);
        }

        return $query->sum('montant_total_ttc');
    }

    public function getNombreVendeursAttribute(): int
    {
        return $this->vendeurs()->where('actif', true)->count();
    }

    public function getStockTotalAttribute(): float
    {
        return $this->stocksParEntrepot()->sum('stock_actuel');
    }

    public function getNombreArticlesAttribute(): int
    {
        return $this->articles()->count();
    }

    // Méthodes pour les alertes
    public function getAlertesStock(): array
    {
        $alertes = [];

        $stocksFaibles = $this->stocksParEntrepot()
            ->where('stock_actuel', '<=', 'seuil_alerte')
            ->with('article')
            ->get();

        foreach ($stocksFaibles as $stock) {
            $alertes[] = [
                'type' => 'stock_faible',
                'message' => "Stock faible pour {$stock->article->nom}",
                'article' => $stock->article->nom,
                'stock_actuel' => $stock->stock_actuel,
                'seuil_alerte' => $stock->seuil_alerte,
            ];
        }

        return $alertes;
    }

    // Méthodes pour la maintenance
    public function updateLastActivity(): void
    {
        $this->update(['last_activity' => now()]);
    }

    public function getDerniereActiviteAttribute(): string
    {
        if (! $this->last_activity) {
            return 'Jamais';
        }

        return $this->last_activity->diffForHumans();
    }

    // Méthodes pour les exports
    public function toExportArray(): array
    {
        return [
            'Identifiant' => $this->identifiant,
            'Libellé' => $this->libelle,
            'Type' => $this->type_agence,
            'Statut' => $this->statut,
            'Ville' => $this->ville,
            'Région' => $this->region,
            'Adresse complète' => $this->adresse_complete,
            'Téléphone principal' => $this->tel_1,
            'Email' => $this->email,
            'Responsable' => $this->responsable,
            'Date d\'ouverture' => $this->date_ouverture?->format('d/m/Y'),
            'Nombre d\'employés' => $this->nombre_employes,
            'Capacité de stockage (m²)' => $this->capacite_stockage,
            'Zone de livraison' => $this->zone_livraison ? 'Oui' : 'Non',
            'Rayon de livraison (km)' => $this->rayon_livraison,
            'Chiffre d\'affaires mensuel' => number_format($this->getChiffreAffairesMensuel(), 0, ',', ' '),
            'Nombre de vendeurs' => $this->nombre_vendeurs,
            'Stock total' => number_format($this->stock_total, 2, ',', ' '),
            'Dernière activité' => $this->derniere_activite,
        ];
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ville_id' => ['uuid' => 'ville_uuid', 'table' => 'villes'],
        ];
    }
}
