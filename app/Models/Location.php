<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use FiltersByAgency, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code_location',
        'reference_externe',
        'client_id',
        'client_detail',
        'agence_id',
        'commercial_id',
        'acheteur',
        'vendeur_id',
        'vendeur',
        'mode_paiement_id',
        'mode_paiement',
        'date_location',
        'date_debut',
        'date_fin_prevue',
        'date_echeance',
        'date_fin_effective',
        'duree_valeur',
        'duree_unite',
        'lieu_nom',
        'adresse_location',
        'ville_libre',
        'ville_id',
        'contact_sur_place',
        'telephone_sur_place',
        'instructions_lieu',
        'mode_facturation',
        'detail_mode_facturation',
        'prorata_actif',
        'prorata_base',
        'tarif_global_ht',
        'tarif_journalier_ht',
        'distance_km',
        'tarif_distance_ht',
        'remise',
        'escompte',
        'tva',
        'precompte',
        'acompte',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'total_ht',
        'total_ttc',
        'caution_active',
        'montant_caution',
        'type_caution',
        'statut_caution',
        'date_encaissement_caution',
        'date_restitution_caution',
        'montant_caution_retenu',
        'motif_retenue_caution',
        'facture_id',
        'proforma_id',
        'bon_commande_id',
        'bordereau_livraison_id',
        'statut',
        'date_validation',
        'valide_par',
        'motif_annulation',
        'motif_fin',
        'date_annulation',
        'annule_par',
        'created_by',
        'commentaire',
        'commentaire_impression',
        'conditions_paiement',
    ];

    protected $casts = [
        'date_location' => 'date',
        'date_debut' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'date_echeance' => 'date',
        'date_fin_effective' => 'datetime',
        'date_validation' => 'datetime',
        'date_annulation' => 'datetime',
        'date_encaissement_caution' => 'date',
        'date_restitution_caution' => 'date',
        'detail_mode_facturation' => 'array',
        'prorata_actif' => 'boolean',
        'caution_active' => 'boolean',
        'duree_valeur' => 'decimal:2',
        'tarif_global_ht' => \App\Casts\FcfaAmount::class,
        'tarif_journalier_ht' => \App\Casts\FcfaAmount::class,
        'distance_km' => 'decimal:2',
        'tarif_distance_ht' => \App\Casts\FcfaAmount::class,
        'remise' => 'decimal:2',
        'escompte' => 'decimal:2',
        'tva' => 'decimal:2',
        'precompte' => 'decimal:2',
        'acompte' => \App\Casts\FcfaAmount::class,
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_precompte' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
        'total_ht' => \App\Casts\FcfaAmount::class,
        'total_ttc' => \App\Casts\FcfaAmount::class,
        'montant_caution' => \App\Casts\FcfaAmount::class,
        'montant_caution_retenu' => \App\Casts\FcfaAmount::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $location) {
            if (empty($location->code_location)) {
                $location->code_location = self::genererCodeLocation($location);
            }
            if (empty($location->statut)) {
                $location->statut = 'brouillon';
            }
            if (empty($location->date_location)) {
                $location->date_location = now()->toDateString();
            }
        });
    }

    public static function genererCodeLocation(?self $location = null): string
    {
        $now = Carbon::now();
        $villeId = '00';
        $codeAgence = '00';

        if ($location && $location->agence_id) {
            $agence = Agence::find($location->agence_id);
            if ($agence && $agence->ville_id) {
                $villeId = str_pad((string) $agence->ville_id, 2, '0', STR_PAD_LEFT);
            }
            $codeAgence = str_pad((string) $location->agence_id, 2, '0', STR_PAD_LEFT);
        }

        $base = 'LOC-'.$villeId.$codeAgence.$now->format('y').'-'.$now->format('mdHis');
        $code = $base;
        $i = 1;
        while (self::where('code_location', $code)->exists()) {
            $code = $base.$i;
            $i++;
        }

        return $code;
    }

    public function client(): BelongsTo
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    public function commercial(): BelongsTo
    {
        return $this->syncBelongsTo(Commercial::class, 'commercial_uuid', 'commercial_id');
    }

    public function vendeur(): BelongsTo
    {
        return $this->syncBelongsTo(Vendeur::class, 'vendeur_uuid', 'vendeur_id');
    }

    public function modePaiement(): BelongsTo
    {
        return $this->syncBelongsTo(ModePaiement::class, 'mode_paiement_uuid', 'mode_paiement_id');
    }

    public function ville(): BelongsTo
    {
        return $this->syncBelongsTo(Ville::class, 'ville_uuid', 'ville_id');
    }

    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(Facture::class, 'facture_uuid', 'facture_id');
    }

    public function proforma(): BelongsTo
    {
        return $this->syncBelongsTo(Proforma::class, 'proforma_uuid', 'proforma_id');
    }

    public function bonCommande(): BelongsTo
    {
        return $this->syncBelongsTo(BonCommande::class, 'bon_commande_uuid', 'bon_commande_id');
    }

    public function bordereauLivraison(): BelongsTo
    {
        return $this->syncBelongsTo(BordereauLivraison::class, 'bordereau_livraison_uuid', 'bordereau_livraison_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneLocation::class, 'location_uuid', 'location_id');
    }

    public function prolongations(): HasMany
    {
        return $this->syncHasMany(LocationProlongation::class, 'location_uuid', 'location_id');
    }

    public function retours(): HasMany
    {
        return $this->syncHasMany(LocationRetour::class, 'location_uuid', 'location_id');
    }

    public function validePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    public function annulePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'annule_par_uuid', 'annule_par');
    }

    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements'],
            'ville_id' => ['uuid' => 'ville_uuid', 'table' => 'villes'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'proforma_id' => ['uuid' => 'proforma_uuid', 'table' => 'proformas'],
            'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande'],
            'bordereau_livraison_id' => ['uuid' => 'bordereau_livraison_uuid', 'table' => 'bordereaux_livraison'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }

    public function isValidee(): bool
    {
        return in_array($this->statut, ['validee', 'en_cours', 'partiellement_retournee', 'terminee', 'cloturee'], true);
    }

    public function isAnnulee(): bool
    {
        return $this->statut === 'annulee';
    }
}
