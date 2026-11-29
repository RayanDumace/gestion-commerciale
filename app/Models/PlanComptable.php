<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanComptable extends Model
{
    use HasSyncUuid;

    protected $table = 'plans_comptables_standards';

    protected $fillable = [
        'code',
        'nom',
        'pays',
        'version',
        'description',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function comptes(): HasMany
    {
        return $this->hasMany(CompteStandard::class, 'plan_standard_uuid', 'uuid');
    }

    public function comptesActifs(): HasMany
    {
        return $this->comptes()->where('actif', true);
    }

    public function comptesParType($type)
    {
        return $this->comptes()->where('type', $type)->get();
    }

    public function getCompteClient($numeroClient)
    {
        // Récupérer la structure de base configurée
        $regles = \Illuminate\Support\Facades\Cache::get('comptabilisation_regles', [
            'compte_client_base' => '411',
        ]);

        $compteBase = $regles['compte_client_base'] ?? '411';

        // Générer automatiquement un compte client en se basant sur les clients existants
        $dernierClient = \App\Models\Client::where('code', 'like', $compteBase.'%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierClient) {
            // Extraire le numéro après le préfixe de base
            $numero = (int) substr($dernierClient->code, strlen($compteBase)) + 1;
        } else {
            $numero = 1;
        }

        return $compteBase.str_pad($numero, 3, '0', STR_PAD_LEFT);
    }
}
