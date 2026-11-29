<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $fillable = [
        'facture_id', // Pour la nouvelle table factures
        'facture_vente_direct_id', // Pour l'ancienne table
        'suivi_creance_id', // Créance manuelle : paiements enregistrés via l'écran créance
        'mode_paiement_id',
        'montant',
        'type_paiement',
        'montant_avant_paiement',
        'montant_apres_paiement',
        'reste_a_payer_avant',
        'reste_a_payer_apres',
        'numero_cheque',
        'banque_emetteur',
        'valide_par',
        'date_validation',
        'date_paiement',
        'reference',
        'observations',
        'utilisateur_id',

        'facture_uuid',
        'facture_vente_direct_uuid',
        'mode_paiement_uuid',
        'valide_par_uuid',
        'utilisateur_uuid',
        'suivi_creance_uuid', ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Paiement $paiement) {
            if (empty(trim((string) ($paiement->reference ?? '')))) {
                $paiement->reference = self::genererReference();
            }
            while (self::where('reference', $paiement->reference)->where('id', '!=', $paiement->id ?? 0)->exists()) {
                $paiement->reference = self::genererReference();
            }
        });
    }

    public static function genererReference(): string
    {
        $prefix = 'REC';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        return "{$prefix}{$date}{$random}";
    }

    protected $casts = [
        'date_paiement' => 'date',
        'date_validation' => 'datetime',
        'montant' => 'decimal:2',
        'montant_avant_paiement' => 'decimal:2',
        'montant_apres_paiement' => 'decimal:2',
        'reste_a_payer_avant' => 'decimal:2',
        'reste_a_payer_apres' => 'decimal:2',
    ];

    // Relations
    // Relation vers la nouvelle table factures
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_uuid', 'uuid');
    }

    // Ancienne relation vers facture_vente_directs (pour compatibilité)
    public function factureVenteDirect(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_vente_direct_uuid', 'uuid');
    }

    // Créance manuelle : paiements enregistrés via l'écran créance
    public function suiviCreance(): BelongsTo
    {
        return $this->belongsTo(SuiviCreance::class, 'suivi_creance_uuid', 'uuid');
    }

    public function modePaiement(): BelongsTo
    {
        return $this->belongsTo(ModePaiement::class, 'mode_paiement_uuid', 'uuid');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_uuid', 'uuid');
    }

    public function valideur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par_uuid', 'uuid');
    }

    // Méthodes utilitaires
    public function isAcompte(): bool
    {
        return $this->type_paiement === 'acompte';
    }

    public function isPaiementPartiel(): bool
    {
        return $this->type_paiement === 'paiement_partiel';
    }

    public function isPaiementFinal(): bool
    {
        return $this->type_paiement === 'paiement_final';
    }

    public function getTypePaiementLabel(): string
    {
        $labels = [
            'acompte' => 'Acompte',
            'paiement_partiel' => 'Paiement partiel',
            'paiement_final' => 'Paiement final',
        ];

        return $labels[$this->type_paiement] ?? $this->type_paiement;
    }

    public function isValide(): bool
    {
        return ! is_null($this->valide_par) && ! is_null($this->date_validation);
    }

    public function valider($utilisateurId): void
    {
        $this->valide_par = $utilisateurId;
        $this->date_validation = now();
        $this->save();
    }

    // Scopes pour les requêtes
    public function scopeParType($query, $type)
    {
        return $query->where('type_paiement', $type);
    }

    public function scopeValides($query)
    {
        return $query->whereNotNull('valide_par');
    }

    public function scopeNonValides($query)
    {
        return $query->whereNull('valide_par');
    }

    public function scopeParFacture($query, $factureId)
    {
        $column = UuidForeignKeyResolver::columnFor('paiements', 'facture_vente_direct_id');
        $value = str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::pivotValue('paiements', $column, 'facture_vente_directs', $factureId)
            : UuidForeignKeyResolver::idForUuid('facture_vente_directs', $factureId);

        return $query->where($column, $value);
    }

    public function scopeParModePaiement($query, $modePaiementId)
    {
        $column = UuidForeignKeyResolver::columnFor('paiements', 'mode_paiement_id');
        $value = str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::pivotValue('paiements', $column, 'mode_paiements', $modePaiementId)
            : UuidForeignKeyResolver::idForUuid('mode_paiements', $modePaiementId);

        return $query->where($column, $value);
    }

    public function scopeParPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_paiement', [$dateDebut, $dateFin]);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'facture_vente_direct_id' => ['uuid' => 'facture_vente_direct_uuid', 'table' => 'facture_vente_directs'],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'utilisateur_id' => ['uuid' => 'utilisateur_uuid', 'table' => 'users'],
            'suivi_creance_id' => ['uuid' => 'suivi_creance_uuid', 'table' => 'suivi_creances'],
        ];
    }
}
