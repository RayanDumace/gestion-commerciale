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

class OrdreAchat extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'ordres_achat';

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_EN_ATTENTE = 'en_attente_validation';

    public const STATUT_VALIDE = 'valide';

    public const STATUT_REJETE = 'rejete';

    public const STATUT_PARTIELLEMENT_RECU = 'partiellement_recu';

    public const STATUT_RECU = 'recu';

    public const STATUT_CLOTURE = 'cloture';

    public const STATUT_ANNULE = 'annule';

    public const MODE_COMPTANT = 'comptant';

    public const MODE_AVANCE = 'avance';

    public const MODE_CREDIT = 'credit';

    public const MODES = [self::MODE_COMPTANT, self::MODE_AVANCE, self::MODE_CREDIT];

    protected $fillable = [
        'numero',
        'fournisseur_id',
        'fournisseur_uuid',
        'agence_id',
        'agence_uuid',
        'entrepot_id',
        'entrepot_uuid',
        'caisse_id',
        'caisse_uuid',
        'date_commande',
        'date_livraison_prevue',
        'date_echeance',
        'mode_reglement',
        'montant_avance',
        'total_ht',
        'total_tva',
        'total_ttc',
        'montant_paye',
        'montant_avoir',
        'statut',
        'commentaire',
        'motif_rejet',
        'motif_annulation',
        'created_by',
        'created_by_uuid',
        'valide_par',
        'valide_par_uuid',
        'valide_le',
        'rejete_par',
        'rejete_par_uuid',
        'rejete_le',
        'cloture_le',
        'masque',
        'masque_le',
    ];

    protected $casts = [
        'date_commande' => 'date',
        'date_livraison_prevue' => 'date',
        'date_echeance' => 'date',
        'valide_le' => 'datetime',
        'rejete_le' => 'datetime',
        'cloture_le' => 'datetime',
        'masque_le' => 'datetime',
        'masque' => 'boolean',
        'montant_avance' => 'decimal:2',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'montant_paye' => 'decimal:2',
        'montant_avoir' => 'decimal:2',
    ];

    protected $appends = [
        'montant_net',
        'montant_restant',
        'statut_paiement',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrdreAchat $ordre): void {
            if (empty($ordre->numero)) {
                $ordre->numero = self::genererNumero($ordre);
            }
        });
    }

    public static function genererNumero(?self $ordre = null): string
    {
        $now = now();
        $prefix = 'OA';
        $villeId = '00';
        $agenceId = '00';
        $agence = null;

        $agenceSourceId = $ordre?->agence_id ?? $ordre?->entrepot_id;
        if ($agenceSourceId) {
            $agence = \App\Models\Agence::find($agenceSourceId);
            if ($agence?->ville_id) {
                $villeId = str_pad((string) $agence->ville_id, 2, '0', STR_PAD_LEFT);
            }
            if ($agence?->id) {
                $agenceId = str_pad((string) $agence->id, 2, '0', STR_PAD_LEFT);
            }
        }

        $annee = $now->format('y');
        $suffix = $now->format('mdHis');
        $code = $prefix.$villeId.$agenceId.$annee.$suffix;
        $i = 1;
        while (self::query()->where('numero', $code)->exists()) {
            $code = $prefix.$villeId.$agenceId.$annee.$suffix.$i;
            $i++;
        }

        return $code;
    }

    public function fournisseur(): BelongsTo
    {
        return $this->syncBelongsTo(Fournisseur::class, 'fournisseur_uuid', 'fournisseur_id');
    }

    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function caisse(): BelongsTo
    {
        return $this->syncBelongsTo(Caisse::class, 'caisse_uuid', 'caisse_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneOrdreAchat::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function receptions(): HasMany
    {
        return $this->syncHasMany(ReceptionAchat::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function paiements(): HasMany
    {
        return $this->syncHasMany(PaiementFournisseur::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    public function rejeteur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'rejete_par_uuid', 'rejete_par');
    }

    public function getMontantNetAttribute(): float
    {
        return max(0, (float) $this->total_ttc - (float) $this->montant_avoir);
    }

    public function getMontantRestantAttribute(): float
    {
        return max(0, (float) $this->total_ttc - (float) $this->montant_avoir - (float) $this->montant_paye);
    }

    public function getStatutPaiementAttribute(): string
    {
        if ($this->montant_restant <= 0) {
            return 'paye';
        }

        return (float) $this->montant_paye > 0 ? 'partiel' : 'impaye';
    }

    public function peutEtreModifie(): bool
    {
        return in_array($this->statut, [self::STATUT_BROUILLON, self::STATUT_REJETE], true);
    }

    public function peutEtreValide(): bool
    {
        return $this->statut === self::STATUT_EN_ATTENTE;
    }

    public function peutEtreReceptionne(): bool
    {
        return in_array($this->statut, [self::STATUT_VALIDE, self::STATUT_PARTIELLEMENT_RECU], true);
    }

    public function estSolde(): bool
    {
        return $this->montant_restant <= 0;
    }

    public function scopeEnAttenteValidation($query)
    {
        return $query->where('statut', self::STATUT_EN_ATTENTE);
    }

    public function scopeAvecDette($query)
    {
        return $query->whereRaw('(total_ttc - montant_avoir - montant_paye) > 0');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'fournisseur_id' => ['uuid' => 'fournisseur_uuid', 'table' => 'fournisseurs'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'caisse_id' => ['uuid' => 'caisse_uuid', 'table' => 'caisses'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'rejete_par' => ['uuid' => 'rejete_par_uuid', 'table' => 'users'],
        ];
    }
}
