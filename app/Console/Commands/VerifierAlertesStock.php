<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class VerifierAlertesStock extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:verifier-alertes {--email : Envoyer les alertes par email} {--log : Logger les alertes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Vérifier les alertes de stock et notifier les responsables';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Vérification des alertes de stock...');

        // Récupérer les stocks en alerte
        $alertes = StockParEntrepot::with(['article.categorie', 'entrepot'])
            ->where(function ($query) {
                $query->where('stock_actuel', '<=', 0) // Rupture
                    ->orWhere(function ($q) {
                        $q->where('stock_actuel', '>', 0)
                            ->whereRaw('stock_actuel <= seuil_alerte')
                            ->where('seuil_alerte', '>', 0); // Alerte
                    });
            })
            ->get();

        if ($alertes->isEmpty()) {
            $this->info('✅ Aucune alerte de stock détectée');
            return 0;
        }

        $this->warn("⚠️ {$alertes->count()} alertes de stock détectées");

        // Grouper les alertes par entrepôt
        $alertesParEntrepot = $alertes->groupBy('entrepot_id');

        foreach ($alertesParEntrepot as $entrepotId => $alertesEntrepot) {
            $entrepot = $alertesEntrepot->first()->entrepot;
            $this->info("\n🏢 Entrepôt: {$entrepot->libelle}");

            $ruptures = $alertesEntrepot->where('stock_actuel', '<=', 0);
            $alertes = $alertesEntrepot->where('stock_actuel', '>', 0);

            if ($ruptures->count() > 0) {
                $this->error("  ❌ {$ruptures->count()} articles en rupture:");
                foreach ($ruptures as $stock) {
                    $this->line("    - {$stock->article->nom} ({$stock->article->code}): {$stock->stock_actuel} {$stock->article->unite}");
                }
            }

            if ($alertes->count() > 0) {
                $this->warn("  ⚠️ {$alertes->count()} articles en alerte:");
                foreach ($alertes as $stock) {
                    $this->line("    - {$stock->article->nom} ({$stock->article->code}): {$stock->stock_actuel} {$stock->article->unite} (seuil: {$stock->seuil_alerte})");
                }
            }

            // Logger les alertes si demandé
            if ($this->option('log')) {
                $this->loggerAlertes($entrepot, $ruptures, $alertes);
            }

            // Envoyer les alertes par email si demandé
            if ($this->option('email')) {
                $this->envoyerAlertesEmail($entrepot, $ruptures, $alertes);
            }
        }

        $this->info("\n✅ Vérification des alertes terminée");
        return 0;
    }

    /**
     * Logger les alertes
     */
    private function loggerAlertes($entrepot, $ruptures, $alertes)
    {
        $message = "Alertes de stock - Entrepôt: {$entrepot->libelle}\n";

        if ($ruptures->count() > 0) {
            $message .= "Ruptures: " . $ruptures->count() . "\n";
            foreach ($ruptures as $stock) {
                $message .= "- {$stock->article->nom}: {$stock->stock_actuel} {$stock->article->unite}\n";
            }
        }

        if ($alertes->count() > 0) {
            $message .= "Alertes: " . $alertes->count() . "\n";
            foreach ($alertes as $stock) {
                $message .= "- {$stock->article->nom}: {$stock->stock_actuel} {$stock->article->unite} (seuil: {$stock->seuil_alerte})\n";
            }
        }

        Log::warning($message);
    }

    /**
     * Envoyer les alertes par email
     */
    private function envoyerAlertesEmail($entrepot, $ruptures, $alertes)
    {
        // Récupérer les utilisateurs responsables
        $responsables = User::where('role', 'admin')
            ->orWhere('role', 'manager')
            ->orWhere('email', 'like', '%stock%')
            ->get();

        if ($responsables->isEmpty()) {
            $this->warn("  ⚠️ Aucun responsable trouvé pour les alertes email");
            return;
        }

        $totalAlertes = $ruptures->count() + $alertes->count();

        foreach ($responsables as $responsable) {
            try {
                Mail::send('emails.alertes-stock', [
                    'entrepot' => $entrepot,
                    'ruptures' => $ruptures,
                    'alertes' => $alertes,
                    'totalAlertes' => $totalAlertes,
                    'responsable' => $responsable
                ], function ($message) use ($responsable, $entrepot, $totalAlertes) {
                    $message->to($responsable->email, $responsable->name)
                        ->subject("🚨 {$totalAlertes} alerte(s) de stock - {$entrepot->libelle}");
                });

                $this->info("  📧 Alerte envoyée à {$responsable->email}");
            } catch (\Exception $e) {
                $this->error("  ❌ Erreur envoi email à {$responsable->email}: " . $e->getMessage());
            }
        }
    }
}
