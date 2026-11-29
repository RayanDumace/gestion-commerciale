<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuiviCreance extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $table = 'suivi_creances';

    protected $fillable = [
        'reference',
        'facture_id',
        'client_id',
        'montant_initial',
        'acompte_initial',
        'montant_restant',
        'pourcentage_paye',
        'statut_suivi',
        'date_dernier_paiement',
        'date_derniere_relance',
        'nombre_relances',
        'nombre_rappel',
        'commentaires_suivi',

        'client_uuid',
        'facture_uuid', ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (SuiviCreance $suivi) {
            if (empty($suivi->reference)) {
                $suivi->reference = self::genererReference();
            }
            if (self::where('reference', $suivi->reference)->where('id', '!=', $suivi->id ?? 0)->exists()) {
                $suivi->reference = $suivi->reference.'-'.strtoupper(substr(uniqid(), -6));
            }
        });
    }

    public static function genererReference(): string
    {
        $prefix = 'SC';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        return "{$prefix}{$date}{$random}";
    }

    protected $casts = [
        'montant_initial' => 'decimal:2',
        'acompte_initial' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'pourcentage_paye' => 'decimal:2',
        'date_dernier_paiement' => 'date',
        'date_derniere_relance' => 'date',
        'nombre_relances' => 'integer',
        'nombre_rappel' => 'integer',
    ];

    // Relations
    public function facture(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_uuid', 'uuid');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_uuid', 'uuid');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(SuiviCreanceAction::class, 'suivi_creance_uuid', 'uuid');
    }

    // Méthodes utilitaires
    public function isSoldee(): bool
    {
        // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
        $toleranceArrondi = 2.0;

        // Calculer le pourcentage payé réel
        $totalPayeReel = $this->montant_initial - $this->montant_restant;
        $pourcentagePayeReel = $this->montant_initial > 0
            ? ($totalPayeReel / $this->montant_initial) * 100
            : 0;

        return $this->statut_suivi === 'solde' ||
               ($this->montant_restant <= 0) ||
               ($this->montant_restant < $toleranceArrondi) ||
               ($pourcentagePayeReel >= 99.5);
    }

    public function isEnRetard(): bool
    {
        return in_array($this->statut_suivi, ['en_retard', 'recouvrement']);
    }

    public function isActive(): bool
    {
        return $this->statut_suivi === 'actif';
    }

    public function getJoursRetard(): int
    {
        if (! $this->facture || ! $this->facture->date_echeance) {
            return 0;
        }

        $dateEcheance = $this->facture->date_echeance;
        $aujourdhui = now();

        if ($aujourdhui <= $dateEcheance) {
            return 0;
        }

        return $aujourdhui->diffInDays($dateEcheance, false);
    }

    public function updateStatut(): void
    {
        // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 1 FCFA
        // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
        // (augmentée pour couvrir les cas comme 1.42 FCFA)
        $toleranceArrondi = 2.0;

        // Calculer le pourcentage payé réel
        $totalPayeReel = $this->montant_initial - $this->montant_restant;
        $pourcentagePayeReel = $this->montant_initial > 0
            ? ($totalPayeReel / $this->montant_initial) * 100
            : 0;

        if ($this->montant_restant <= 0 ||
            $this->montant_restant < $toleranceArrondi ||
            $pourcentagePayeReel >= 99.5) {
            // Si le montant restant est très faible, le mettre à 0 et marquer comme soldé
            if ($this->montant_restant > 0 && ($this->montant_restant < $toleranceArrondi || $pourcentagePayeReel >= 99.5)) {
                $this->montant_restant = 0;
                // Recalculer le pourcentage payé à 100%
                if ($this->montant_initial > 0) {
                    $this->pourcentage_paye = 100.00;
                }
            }
            $this->statut_suivi = 'solde';
        } elseif ($this->getJoursRetard() > 30) {
            $this->statut_suivi = 'recouvrement';
        } elseif ($this->getJoursRetard() > 0) {
            $this->statut_suivi = 'en_retard';
        } else {
            $this->statut_suivi = 'actif';
        }

        $this->save();
    }

    public function incrementerRelance(?string $commentaire = null): void
    {
        $this->increment('nombre_relances');
        $this->date_derniere_relance = now();
        $this->save();

        $ref = SuiviCreanceAction::genererReference();
        while (SuiviCreanceAction::where('reference', $ref)->exists()) {
            $ref = SuiviCreanceAction::genererReference();
        }
        SuiviCreanceAction::create([
            'suivi_creance_id' => $this->id,

            'suivi_creance_uuid' => UuidForeignKeyResolver::uuidForId('suivi_creances', $this->id),
            'type' => 'relance',
            'reference' => $ref,
            'date_action' => now(),
            'commentaire' => $commentaire,
        ]);
    }

    public function incrementerRappel(?string $commentaire = null): void
    {
        $this->increment('nombre_rappel');
        $this->save();

        $ref = SuiviCreanceAction::genererReference();
        while (SuiviCreanceAction::where('reference', $ref)->exists()) {
            $ref = SuiviCreanceAction::genererReference();
        }
        SuiviCreanceAction::create([
            'suivi_creance_id' => $this->id,

            'suivi_creance_uuid' => UuidForeignKeyResolver::uuidForId('suivi_creances', $this->id),

            'type' => 'rappel',
            'reference' => $ref,
            'date_action' => now(),
            'commentaire' => $commentaire,
        ]);
    }

    // Scopes pour les requêtes
    public function scopeActives($query)
    {
        return $query->where('statut_suivi', 'actif');
    }

    public function scopeEnRetard($query)
    {
        return $query->whereIn('statut_suivi', ['en_retard', 'recouvrement']);
    }

    public function scopeSoldees($query)
    {
        return $query->where('statut_suivi', 'solde');
    }

    public function scopeParClient($query, $clientId)
    {
        $column = UuidForeignKeyResolver::columnFor('suivi_creances', 'client_id');
        $value = str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::pivotValue('suivi_creances', $column, 'clients', $clientId)
            : UuidForeignKeyResolver::idForUuid('clients', $clientId);

        return $query->where($column, $value);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'facture_vente_directs'],
        ];
    }
}
