<?php

namespace App\Console\Commands;

use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Location;
use App\Models\LocationProlongation;
use App\Models\Proforma;
use App\Models\SortieStock;
use App\Models\SuiviCreance;
use App\Services\LocationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReparerProlongationsCommand extends Command
{
    protected $signature = 'locations:reparer-prolongations
                          {--location= : Limiter à une location (id ou code_location)}
                          {--montant-base= : Montant de base connu pour recalculer montant_ttc (sinon non modifié)}';

    protected $description = 'Corrige les données existantes : renumérotation PRL/LOC*, créances prolongation, montant total';

    public function handle(LocationService $locationService): int
    {
        $query = Location::query()->orderBy('id');
        if ($this->option('location')) {
            $identifiant = (string) $this->option('location');
            $query->where(function ($q) use ($identifiant) {
                $q->where('id', $identifiant)->orWhere('code_location', $identifiant);
            });
        }

        $montantBase = $this->option('montant-base') !== null ? (float) $this->option('montant-base') : null;

        $query->chunkById(50, function ($locations) use ($locationService, $montantBase) {
            foreach ($locations as $location) {
                DB::transaction(function () use ($location, $locationService, $montantBase) {
                    $this->reparerLocation($location, $locationService, $montantBase);
                });
            }
        });

        $this->info('Réparation des prolongations terminée.');

        return self::SUCCESS;
    }

    private function reparerLocation(Location $location, LocationService $locationService, ?float $montantBase): void
    {
        $core = (string) preg_replace('/^LOC-?/i', '', (string) $location->code_location);
        $codeLocation = (string) $location->code_location;

        $prolongations = LocationProlongation::query()
            ->where('location_id', $location->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // Renumérotation en 2 temps pour respecter l'unicité
        $prolongations->each(function (LocationProlongation $p, int $index) {
            $p->update(['code_prolongation' => '__tmp_prolongation_'.$p->id.'_'.$index]);
        });

        $prolongations->each(function (LocationProlongation $p, int $index) use ($core) {
            $base = 'PRL-'.$core;
            $code = $base;
            $i = 1;
            while (LocationProlongation::where('code_prolongation', $code)->where('id', '!=', $p->id)->exists()) {
                $code = $base.'-'.$i;
                $i++;
            }
            $p->update(['code_prolongation' => $code]);
        });

        // Renumérotation documents liés à la location
        $this->renumeroterFacture($location, 'LOCFAC', $core);
        $this->renumeroterSortieStock($location, 'LOCBS', $core);
        $this->renumeroterProforma($location, 'LOCPR', $core);

        // Créances manquantes pour prolongations appliquées à impact financier
        foreach ($prolongations as $p) {
            $p->refresh();
            if ($p->statut === 'validee' && $p->impact_financier && ! $p->facture_id) {
                $locationService->genererFactureProlongation($p);
            }
        }

        // Recalcul montant total si montant de base connu
        $appliedSum = LocationProlongation::query()
            ->where('location_id', $location->id)
            ->where('statut', 'validee')
            ->where('impact_financier', true)
            ->sum('montant_ttc');

        if ($montantBase !== null) {
            $location->update([
                'montant_ttc' => $montantBase + (float) $appliedSum,
                'total_ttc' => $montantBase + (float) $appliedSum,
            ]);
        }

        // Références créance prolongation
        foreach ($prolongations as $p) {
            $p->refresh();
            if (! $p->impact_financier) {
                continue;
            }
            $reference = $codeLocation.'-PROLONGATION-'.$p->code_prolongation;
            if ($p->facture_id) {
                Facture::query()->where('id', $p->facture_id)->update(['reference_externe' => $reference]);
            }
            SuiviCreance::query()
                ->where('commentaires_suivi', 'like', '%'.$p->code_prolongation.'%')
                ->update(['reference' => $reference]);
            FactureVenteDirect::query()
                ->where('reference_externe', 'like', $codeLocation.'-PROLONGATION-%')
                ->where('code_facture', 'like', '%'.$p->code_prolongation.'%')
                ->update(['reference_externe' => $reference, 'code_facture' => $reference]);
        }
    }

    private function renumeroterFacture(Location $location, string $prefix, string $core): void
    {
        $ancien = $prefix.$core;
        $nouveau = $prefix.'-'.$core;
        if ($ancien === $nouveau) {
            return;
        }
        Facture::query()->where('source_location_id', $location->id)->where('code_facture', 'like', $ancien.'%')
            ->get()->each(fn (Facture $f) => $f->update(['code_facture' => preg_replace('/^'.preg_quote($ancien, '/').'/', $nouveau, $f->code_facture)]));
    }

    private function renumeroterSortieStock(Location $location, string $prefix, string $core): void
    {
        $ancien = $prefix.$core;
        $nouveau = $prefix.'-'.$core;
        SortieStock::query()->where('numero', 'like', $ancien.'%')
            ->get()->each(fn (SortieStock $s) => $s->update(['numero' => preg_replace('/^'.preg_quote($ancien, '/').'/', $nouveau, $s->numero)]));
    }

    private function renumeroterProforma(Location $location, string $prefix, string $core): void
    {
        $ancien = $prefix.$core;
        $nouveau = $prefix.'-'.$core;
        Proforma::query()->where('source_location_id', $location->id)->where('code_proforma', 'like', $ancien.'%')
            ->get()->each(fn (Proforma $p) => $p->update(['code_proforma' => preg_replace('/^'.preg_quote($ancien, '/').'/', $nouveau, $p->code_proforma)]));
    }
}
