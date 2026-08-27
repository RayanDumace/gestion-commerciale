<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FactureVenteDirect;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class EnvoiNotificationsEcheances extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'echeances:notifications {--type=all} {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envoyer les notifications automatiques pour les échéances';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        $dryRun = $this->option('dry-run');

        $this->info('Début de l\'envoi des notifications d\'échéances...');

        if ($type === 'all' || $type === 'rappel') {
            $this->envoyerRappels($dryRun);
        }

        if ($type === 'all' || $type === 'relance') {
            $this->envoyerRelances($dryRun);
        }

        if ($type === 'all' || $type === 'recouvrement') {
            $this->miseEnRecouvrement($dryRun);
        }

        $this->info('Envoi des notifications terminé.');
    }

    /**
     * Envoyer les rappels pour les échéances à venir
     */
    private function envoyerRappels($dryRun = false)
    {
        $this->info('Envoi des rappels pour les échéances à venir...');

        // Échéances dans les 3 prochains jours
        $echeancesAVenir = FactureVenteDirect::with(['client', 'paiements'])
            ->where('statut', 'validée')
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '>=', now())
            ->where('date_echeance', '<=', now()->addDays(3))
            ->get();

        $count = 0;
        foreach ($echeancesAVenir as $facture) {
            $resteAPayer = $facture->total_ttc - $facture->paiements()->sum('montant');

            if ($resteAPayer <= 0) continue; // Ignorer les factures payées

            $joursRestants = now()->diffInDays($facture->date_echeance, false);

            if (!$dryRun) {
                $this->envoyerRappel($facture, $joursRestants);
            }

            $this->line("Rappel pour facture {$facture->code_facture} - Client: {$facture->client->nom} - Jours restants: {$joursRestants}");
            $count++;
        }

        $this->info("{$count} rappels envoyés.");
    }

    /**
     * Envoyer les relances pour les échéances en retard
     */
    private function envoyerRelances($dryRun = false)
    {
        $this->info('Envoi des relances pour les échéances en retard...');

        // Échéances en retard depuis plus de 1 jour
        $echeancesEnRetard = FactureVenteDirect::with(['client', 'paiements'])
            ->where('statut', 'validée')
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '<', now())
            ->get();

        $count = 0;
        foreach ($echeancesEnRetard as $facture) {
            $resteAPayer = $facture->total_ttc - $facture->paiements()->sum('montant');

            if ($resteAPayer <= 0) continue; // Ignorer les factures payées

            $joursRetard = now()->diffInDays($facture->date_echeance, false);

            if (!$dryRun) {
                $this->envoyerRelance($facture, $joursRetard);
            }

            $this->line("Relance pour facture {$facture->code_facture} - Client: {$facture->client->nom} - Jours de retard: {$joursRetard}");
            $count++;
        }

        $this->info("{$count} relances envoyées.");
    }

    /**
     * Mise en recouvrement automatique
     */
    private function miseEnRecouvrement($dryRun = false)
    {
        $this->info('Mise en recouvrement automatique...');

        // Échéances en retard depuis plus de 30 jours
        $echeancesRecouvrement = FactureVenteDirect::with(['client', 'paiements'])
            ->where('statut', 'validée')
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '<', now()->subDays(30))
            ->get();

        $count = 0;
        foreach ($echeancesRecouvrement as $facture) {
            $resteAPayer = $facture->total_ttc - $facture->paiements()->sum('montant');

            if ($resteAPayer <= 0) continue; // Ignorer les factures payées

            if (!$dryRun) {
                $facture->update(['statut' => 'recouvrement']);
                $this->miseEnRecouvrementAction($facture);
            }

            $this->line("Mise en recouvrement pour facture {$facture->code_facture} - Client: {$facture->client->nom}");
            $count++;
        }

        $this->info("{$count} factures mises en recouvrement.");
    }

    /**
     * Envoyer un rappel pour une facture
     */
    private function envoyerRappel($facture, $joursRestants)
    {
        // Logique d'envoi de rappel (email, SMS, etc.)
        // Pour l'instant, on log l'action
        Log::info('Rappel automatique envoyé', [
            'facture_id' => $facture->id,
            'client' => $facture->client->nom,
            'date_echeance' => $facture->date_echeance,
            'jours_restants' => $joursRestants,
            'montant' => $facture->total_ttc
        ]);

        // TODO: Implémenter l'envoi réel (email, SMS, etc.)
        // Exemple avec email:
        // Mail::to($facture->client->email)->send(new RappelEcheance($facture));
    }

    /**
     * Envoyer une relance pour une facture
     */
    private function envoyerRelance($facture, $joursRetard)
    {
        // Logique d'envoi de relance
        Log::info('Relance automatique envoyée', [
            'facture_id' => $facture->id,
            'client' => $facture->client->nom,
            'date_echeance' => $facture->date_echeance,
            'jours_retard' => $joursRetard,
            'montant' => $facture->total_ttc
        ]);

        // TODO: Implémenter l'envoi réel
        // Mail::to($facture->client->email)->send(new RelanceEcheance($facture));
    }

    /**
     * Action de mise en recouvrement
     */
    private function miseEnRecouvrementAction($facture)
    {
        Log::info('Mise en recouvrement automatique', [
            'facture_id' => $facture->id,
            'client' => $facture->client->nom,
            'date_echeance' => $facture->date_echeance,
            'jours_retard' => now()->diffInDays($facture->date_echeance, false)
        ]);

        // TODO: Implémenter les actions de recouvrement
        // - Notification au service recouvrement
        // - Suspension du crédit client
        // - etc.
    }
}
