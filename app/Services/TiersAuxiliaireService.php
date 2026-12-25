<?php

namespace App\Services;

use App\Models\CompteAuxiliaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class TiersAuxiliaireService
{
    public function syncFromTiers(): array
    {
        $created = 0;
        if (Schema::hasTable('clients')) {
            $clients = DB::table('clients')->get();
            foreach ($clients as $c) {
                $code = $c->compte_auxiliaire ?: $c->code ?: null;
                if (! $code) {
                    continue;
                }
                $collectif = $c->compte_collectif ?: '411';
                $exists = CompteAuxiliaire::where('type_tiers', 'client')->where('code', $code)->exists();
                if (! $exists) {
                    CompteAuxiliaire::create([
                        'uuid' => (string) Str::uuid(), 'type_tiers' => 'client', 'tiers_uuid' => $c->uuid ?? null,
                        'code' => $code, 'compte_collectif' => $collectif, 'intitule' => $c->nom ?? $c->raison_sociale ?? $code, 'actif' => true,
                    ]);
                    $created++;
                }
            }
        }
        if (Schema::hasTable('fournisseurs')) {
            $fournisseurs = DB::table('fournisseurs')->get();
            foreach ($fournisseurs as $f) {
                $code = $f->compte_auxiliaire ?? $f->code ?? null;
                if (! $code) {
                    continue;
                }
                $collectif = $f->compte_collectif ?: '401';
                $exists = CompteAuxiliaire::where('type_tiers', 'fournisseur')->where('code', $code)->exists();
                if (! $exists) {
                    CompteAuxiliaire::create([
                        'uuid' => (string) Str::uuid(), 'type_tiers' => 'fournisseur', 'tiers_uuid' => $f->uuid ?? null,
                        'code' => $code, 'compte_collectif' => $collectif, 'intitule' => $f->nom ?? $f->raison_sociale ?? $code, 'actif' => true,
                    ]);
                    $created++;
                }
            }
        }

        return ['created' => $created];
    }

    public function validerLigne(array $ligne): array
    {
        $compte = (string) ($ligne['compte'] ?? '');
        $collectif = $ligne['compte_collectif'] ?? null;
        $aux = $ligne['auxiliaire_code'] ?? null;
        $auxUuid = $ligne['auxiliaire_uuid'] ?? null;

        if ($aux && ! $collectif) {
            $collectif = substr($compte, 0, 3) ?: null;
            $ligne['compte_collectif'] = $collectif;
        }
        if ($collectif && $compte !== '' && ! str_starts_with($compte, $collectif)) {
            throw new RuntimeException("Compte {$compte} incohérent avec le collectif {$collectif}.");
        }
        if ($aux && Schema::hasTable('comptes_auxiliaires')) {
            $found = CompteAuxiliaire::where('code', $aux)->when($collectif, fn ($q) => $q->where('compte_collectif', $collectif))->first();
            if ($found) {
                $ligne['auxiliaire_uuid'] = $found->uuid;
                $ligne['compte_collectif'] = $found->compte_collectif;
                if ($compte === '' || $compte === $found->compte_collectif) {
                    $ligne['compte'] = $found->compte_collectif; // compte collectif porté en ligne; auxiliaire porte le détail
                }
            }
        }

        return $ligne;
    }

    public function grandLivreAuxiliaire(?string $collectif = null, ?string $auxiliaireCode = null): array
    {
        $q = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')
            ->leftJoin('comptes_auxiliaires as ca', 'ca.uuid', '=', 'le.auxiliaire_uuid')
            ->select('le.id', 'ec.date_ecriture', 'ec.numero', 'ec.piece', 'le.compte', 'le.compte_collectif', 'le.auxiliaire_code', 'le.libelle', 'le.debit', 'le.credit', 'le.lettrage_uuid', 'le.date_lettrage', 'ca.intitule as auxiliaire_intitule')
            ->where('ec.statut', 'validée')
            ->where(function ($qq) {
                $qq->whereNotNull('le.auxiliaire_code')->orWhere('le.compte', 'like', '411%')->orWhere('le.compte', 'like', '401%');
            })
            ->when($collectif, fn ($qq) => $qq->where(function ($w) use ($collectif) {
                $w->where('le.compte_collectif', $collectif)->orWhere('le.compte', 'like', $collectif.'%');
            }))
            ->when($auxiliaireCode, fn ($qq) => $qq->where('le.auxiliaire_code', $auxiliaireCode))
            ->orderBy('le.auxiliaire_code')->orderBy('ec.date_ecriture')->orderBy('le.id');
        $lignes = $q->get();
        $solde = 0.0;
        $mapped = $lignes->map(function ($l) use (&$solde) {
            $solde += ((float) $l->debit - (float) $l->credit);
            $l->solde_progressif = round($solde, 2);

            return $l;
        });

        return ['lignes' => $mapped, 'solde' => round($solde, 2)];
    }

    public function balanceAgee(string $type = 'client'): array
    {
        $prefix = $type === 'fournisseur' ? '401' : '411';
        $today = now();
        $rows = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')
            ->leftJoin('comptes_auxiliaires as ca', 'ca.uuid', '=', 'le.auxiliaire_uuid')
            ->where('ec.statut', 'validée')
            ->where(function ($q) use ($prefix) {
                $q->where('le.compte', 'like', $prefix.'%')->orWhere('le.compte_collectif', $prefix);
            })
            ->selectRaw('COALESCE(le.auxiliaire_code, le.compte) as auxiliaire, COALESCE(ca.intitule, le.libelle) as intitule,
                SUM(CASE WHEN julianday(?) - julianday(ec.date_ecriture) <= 30 THEN le.debit - le.credit ELSE 0 END) as n0_30,
                SUM(CASE WHEN julianday(?) - julianday(ec.date_ecriture) BETWEEN 31 AND 60 THEN le.debit - le.credit ELSE 0 END) as n31_60,
                SUM(CASE WHEN julianday(?) - julianday(ec.date_ecriture) BETWEEN 61 AND 90 THEN le.debit - le.credit ELSE 0 END) as n61_90,
                SUM(CASE WHEN julianday(?) - julianday(ec.date_ecriture) > 90 THEN le.debit - le.credit ELSE 0 END) as n90_plus,
                SUM(le.debit - le.credit) as solde', [$today->toDateString(), $today->toDateString(), $today->toDateString(), $today->toDateString()])
            ->groupBy('auxiliaire', 'intitule')
            ->orderByDesc('solde')
            ->get();

        return ['type' => $type, 'lignes' => $rows];
    }
}
