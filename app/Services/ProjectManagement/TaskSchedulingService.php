<?php

namespace App\Services\ProjectManagement;

use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\TacheProjet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TaskSchedulingService
{
    /**
     * @return array{effort_minutes:int, periode_debut:?string, periode_fin:?string, periode_minutes:int}
     */
    public function aggreger(Collection $taches): array
    {
        $effortMinutes = 0;
        $debut = null;
        $fin = null;

        foreach ($taches as $tache) {
            $effortMinutes += (int) $tache->duree_reelle_minutes;

            if ($tache->date_debut_reelle !== null) {
                $dateDebut = Carbon::parse($tache->date_debut_reelle)->startOfDay();
                $debut = $debut === null ? $dateDebut : $debut->min($dateDebut);
            }

            if ($tache->date_fin_reelle !== null) {
                $dateFin = Carbon::parse($tache->date_fin_reelle)->endOfDay();
                $fin = $fin === null ? $dateFin : $fin->max($dateFin);
            }
        }

        $periodeMinutes = $debut !== null && $fin !== null
            ? ((int) $debut->diffInDays($fin) + 1) * 1440
            : 0;

        return [
            'effort_minutes' => $effortMinutes,
            'periode_debut' => $debut?->toDateString(),
            'periode_fin' => $fin !== null ? Carbon::parse($fin)->toDateString() : null,
            'periode_minutes' => $periodeMinutes,
        ];
    }

    public function synchroniserDureeReelle(TacheProjet $tache): TacheProjet
    {
        $minutes = 0;

        if ($tache->date_debut_reelle !== null && $tache->date_fin_reelle !== null) {
            $debut = Carbon::parse($tache->date_debut_reelle)->startOfDay();
            $fin = Carbon::parse($tache->date_fin_reelle)->startOfDay();
            $minutes = ($debut->diffInDays($fin) + 1) * 1440;
        }

        $tache->update(['duree_reelle_minutes' => $minutes]);

        return $tache->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function resumeProjet(Projet $projet): array
    {
        $projet->loadMissing('taches');
        $taches = $projet->taches;

        return [
            ...$this->aggreger($taches),
            'total_taches' => $taches->count(),
            'taches_terminees' => $taches->filter(fn (TacheProjet $tache): bool => $tache->estTerminee())->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resumeEtape(EtapeProjet $etape): array
    {
        $etape->loadMissing('taches');

        return $this->aggreger($etape->taches);
    }
}
