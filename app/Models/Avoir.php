<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class Avoir extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code_avoir',
        'date_avoir',
        'client_id',
        'facture_reference',
        'facture_type',
        'motif',
        'commentaire_impression',
        'motif_specifique',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'montant_avoir_direct',
        'donnees_motif',
        'observations',
        'statut',
        'motif_annulation',
        'date_annulation',
        'created_by',
        'valide_par',
        'annule_par',

        'client_uuid',
        'created_by_uuid',
        'valide_par_uuid',
        'annule_par_uuid', ];

    protected $casts = [
        'date_avoir' => 'date',
        'date_annulation' => 'datetime',
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_precompte' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
        'montant_avoir_direct' => \App\Casts\FcfaAmount::class,
        'donnees_motif' => 'array',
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
     * Relation avec le client
     */
    public function client(): BelongsTo
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    /**
     * Relation avec la facture de référence (FactureVenteDirect)
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_reference');
    }

    /**
     * Relation avec la facture convertie (Facture)
     */
    public function factureConvertie(): BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_reference');
    }

    /**
     * Relation avec les lignes d'avoir
     */
    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneAvoir::class, 'avoir_uuid', 'avoir_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé l'avoir
     */
    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'created_by_uuid', 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a validé l'avoir
     */
    public function validePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'valide_par_uuid', 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé l'avoir
     */
    public function annulePar(): BelongsTo
    {
        return $this->syncBelongsTo(\App\Models\User::class, 'annule_par_uuid', 'annule_par');
    }

    /**
     * Obtenir le libellé du motif
     */
    public function getMotifLabelAttribute(): string
    {
        $labels = [
            'retour_article' => 'Retour d\'article',
            'erreur_facturation' => 'Erreur de facturation',
            'remise_commerciale' => 'Remise commerciale',
            'annulation_commande' => 'Annulation de commande',
            'autre' => 'Autre',
        ];

        return $labels[$this->motif] ?? $this->motif;
    }

    /**
     * Obtenir le libellé du statut
     */
    public function getStatutLabelAttribute(): string
    {
        $labels = [
            'en_attente' => 'En attente',
            'valide' => 'Validé',
            'annule' => 'Annulé',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    /**
     * Vérifier si l'avoir peut être validé
     */
    public function peutEtreValide(): bool
    {
        return $this->statut === 'en_attente';
    }

    /**
     * Vérifier si l'avoir peut être annulé
     */
    public function peutEtreAnnule(): bool
    {
        return $this->statut !== 'annule';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a créé l'avoir
     */
    public function getCreeParNomAttribute()
    {
        if (! $this->created_by) {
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
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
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
            Log::debug('Erreur dans getCreeParNomAttribute Avoir', [
                'avoir_id' => $this->id,
                'created_by' => $this->created_by,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a validé l'avoir
     */
    public function getValideParNomAttribute()
    {
        if (! $this->valide_par) {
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
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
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
            Log::debug('Erreur dans getValideParNomAttribute Avoir', [
                'avoir_id' => $this->id,
                'valide_par' => $this->valide_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a annulé l'avoir
     */
    public function getAnnuleParNomAttribute()
    {
        if (! $this->annule_par) {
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
                if (! $user->relationLoaded('authenticatable')) {
                    $user->load('authenticatable');
                    if ($user->authenticatable) {
                        return $user->authenticatable->nom_complet ?? $user->authenticatable->nom ?? '-';
                    }
                }
                // Si authenticatable est null après chargement, utiliser le nom du User
                if ($user && ! $user->authenticatable) {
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
            Log::debug('Erreur dans getAnnuleParNomAttribute Avoir', [
                'avoir_id' => $this->id,
                'annule_par' => $this->annule_par,
                'error' => $e->getMessage(),
            ]);
        }

        return '-';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
        ];
    }
}
