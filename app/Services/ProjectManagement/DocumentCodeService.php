<?php

namespace App\Services\ProjectManagement;

use App\Models\Agence;
use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\SequenceDocument;
use App\Models\TacheProjet;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class DocumentCodeService
{
    private const MAX_RETRY = 4;

    public function projet(): string
    {
        $annee = now()->year;
        $numero = $this->nextValue('PRJ', (string) $annee);

        return sprintf('PRJ-%d-%04d', $annee, $numero);
    }

    public function previewProjet(): string
    {
        $annee = now()->year;
        $sequence = SequenceDocument::query()
            ->where('type', 'PRJ')
            ->where('scope_key', (string) $annee)
            ->first();

        return sprintf('PRJ-%d-%04d', $annee, $sequence?->next_value ?? 1);
    }

    public function etape(Projet $projet): string
    {
        return sprintf('%s-E%02d', $projet->code, $this->nextValue('ETP', $projet->code));
    }

    public function tache(EtapeProjet $etape): string
    {
        return sprintf('%s-T%02d', $etape->code, $this->nextValue('TCH', $etape->code));
    }

    public function evenement(Projet $projet, ?TacheProjet $tache = null): string
    {
        $scope = $tache?->code ?? $projet->code;
        $code = $this->nextValue('EVT', $scope);

        return $tache !== null
            ? sprintf('EVT-%s-%04d', $tache->code, $code)
            : sprintf('EVT-%s-%04d', $projet->code, $code);
    }

    public function rapport(TacheProjet $tache): string
    {
        return sprintf('RAP-%s', $tache->code);
    }

    /**
     * Conserve le format historique BS/BE (18 caractères) utilisé par les
     * impressions et la synchronisation, avec une séquence atomique.
     */
    public function stock(string $type, ?Agence $agence = null): string
    {
        $typeDocument = str_pad(substr(strtoupper($type), 0, 2), 2, '0', STR_PAD_LEFT);
        $ville = str_pad(substr((string) ($agence?->ville_id ?? '01'), -2), 2, '0', STR_PAD_LEFT);
        $agenceCode = str_pad(substr((string) ($agence?->id ?? '01'), -2), 2, '0', STR_PAD_LEFT);
        $maintenant = now();
        $scope = sprintf('%s-%s-%s-%s', $typeDocument, $ville, $agenceCode, $maintenant->format('Ymd'));

        $sequence = $this->nextValue($type === 'BE' ? 'BE' : 'BS', $scope);
        $instant = $maintenant->copy()->addSeconds($sequence - 1);

        return $typeDocument.$ville.$agenceCode.$instant->format('ymdisH');
    }

    private function nextValue(string $type, string $scopeKey): int
    {
        for ($tentative = 1; $tentative <= self::MAX_RETRY; $tentative++) {
            try {
                return DB::transaction(function () use ($type, $scopeKey): int {
                    $sequence = SequenceDocument::query()
                        ->where('type', $type)
                        ->where('scope_key', $scopeKey)
                        ->lockForUpdate()
                        ->first();

                    if ($sequence === null) {
                        SequenceDocument::query()->create([
                            'type' => $type,
                            'scope_key' => $scopeKey,
                            'next_value' => 2,
                        ]);

                        return 1;
                    }

                    $valeur = (int) $sequence->next_value;
                    $sequence->increment('next_value');

                    return $valeur;
                });
            } catch (QueryException $exception) {
                if ($tentative === self::MAX_RETRY) {
                    throw $exception;
                }
            }
        }

        throw new \LogicException('Impossible de générer le numéro de document.');
    }
}
