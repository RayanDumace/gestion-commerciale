<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransporteurFraisExpedition extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    public const MODES = ['forfaitaire', 'quantite', 'poids', 'distance', 'temps'];

    protected $table = 'transporteur_frais_expeditions';

    protected $fillable = [
        'transporteur_id',
        'transporteur_uuid',
        'libelle',
        'mode_calcul',
        'montant_base',
        'montant_par_unite',
        'unite',
        'actif',
        'par_defaut',
        'ordre',
    ];

    protected $casts = [
        'montant_base' => 'decimal:2',
        'montant_par_unite' => 'decimal:2',
        'actif' => 'boolean',
        'par_defaut' => 'boolean',
        'ordre' => 'integer',
    ];

    protected $attributes = [
        'actif' => true,
        'par_defaut' => false,
        'ordre' => 0,
        'montant_base' => 0,
        'montant_par_unite' => 0,
    ];

    public function transporteur(): BelongsTo
    {
        return $this->syncBelongsTo(Transporteur::class, 'transporteur_uuid', 'transporteur_id');
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [
            'transporteur_id' => ['uuid' => 'transporteur_uuid', 'table' => 'transporteurs'],
        ];
    }

    /**
     * Calcule le montant pour une valeur donnée (quantité/poids/distance/temps).
     */
    public function calculerMontant(float $valeur = 0): float
    {
        if (! $this->actif) {
            return 0.0;
        }

        return round((float) $this->montant_base + ((float) $this->montant_par_unite * max(0, $valeur)), 2);
    }

    public static function libelleMode(string $mode): string
    {
        return match ($mode) {
            'forfaitaire' => 'Forfaitaire',
            'quantite' => 'Quantité',
            'poids' => 'Poids',
            'distance' => 'Distance',
            'temps' => 'Temps',
            default => ucfirst($mode),
        };
    }

    public static function uniteParDefaut(string $mode): string
    {
        return match ($mode) {
            'quantite' => 'article',
            'poids' => 'kg',
            'distance' => 'km',
            'temps' => 'min',
            default => '',
        };
    }
}
