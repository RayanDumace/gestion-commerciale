<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreFacturation extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $table = 'parametres_facturation';

    protected $fillable = [
        'facturation_ttc',
    ];

    protected $casts = [
        'facturation_ttc' => 'boolean',
    ];

    /**
     * Obtenir le paramètre actif (il n'y a qu'un seul paramètre)
     */
    public static function getParametre(): ?self
    {
        return self::first();
    }

    /**
     * Vérifier si la facturation est en TTC
     */
    public static function isFacturationTTC(): bool
    {
        $parametre = self::getParametre();

        return $parametre ? $parametre->facturation_ttc : false;
    }

    /**
     * Mettre à jour le paramètre de facturation
     */
    public static function setFacturationTTC(bool $facturationTTC): self
    {
        $parametre = self::first();

        if (! $parametre) {
            $parametre = self::create(['facturation_ttc' => $facturationTTC]);
        } else {
            $parametre->update(['facturation_ttc' => $facturationTTC]);
        }

        return $parametre;
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [];
    }
}
