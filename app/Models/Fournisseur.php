<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'fournisseurs';

    protected $fillable = [
        'code',
        'nom',
        'abrege',
        'contact_nom',
        'telephone',
        'email',
        'adresse',
        'ville_id',
        'ville_uuid',
        'nui',
        'rcc',
        'bp',
        'conditions_paiement',
        'delai_echeance',
        'plafond_credit',
        'solde',
        'statut',
        'notes',
        'agence_id',
        'agence_uuid',
        'created_by',
        'created_by_uuid',
    ];

    protected $casts = [
        'delai_echeance' => 'integer',
        'plafond_credit' => 'decimal:2',
        'solde' => 'decimal:2',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'delai_echeance' => 0,
        'plafond_credit' => 0,
        'solde' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Fournisseur $fournisseur): void {
            if (empty($fournisseur->code)) {
                $fournisseur->code = self::genererCode();
            }
        });
    }

    public static function genererCode(): string
    {
        $dernier = self::query()->orderByDesc('id')->value('code');
        $sequence = 1;

        if ($dernier && preg_match('/(\d+)$/', (string) $dernier, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        do {
            $code = 'FOU-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $sequence++;
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public function ordresAchat(): HasMany
    {
        return $this->syncHasMany(OrdreAchat::class, 'fournisseur_uuid', 'fournisseur_id');
    }

    public function paiements(): HasMany
    {
        return $this->syncHasMany(PaiementFournisseur::class, 'fournisseur_uuid', 'fournisseur_id');
    }

    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif');
    }

    public function getNomCompletAttribute(): string
    {
        return trim((string) $this->nom);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ville_id' => ['uuid' => 'ville_uuid', 'table' => 'villes'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
