<?php

namespace App\Console\Commands;

use App\Models\Avoir;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Models\StockParEntrepot;
use App\Services\UuidForeignKeyResolver;
use App\Support\AvoirUnit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CorrigerRetoursAvoirStock extends Command
{
    protected $signature = 'avoirs:corriger-retours {--avoir= : Code de l\'avoir à corriger} {--dry-run : Simuler sans modifier}';

    protected $description = 'Corrige les quantités et conditionnements des retours d\'avoir validés enregistrés en pièces au lieu de packs';

    public function handle(): int
    {
        $query = Avoir::with(['lignes.article', 'facture', 'factureConvertie'])
            ->where('motif', 'retour_article')
            ->where('statut', 'valide');

        if ($this->option('avoir')) {
            $query->where('code_avoir', $this->option('avoir'));
        }

        $dryRun = (bool) $this->option('dry-run');
        $corrections = 0;

        foreach ($query->get() as $avoir) {
            $facture = $avoir->facture_type === 'facture'
                ? $avoir->factureConvertie
                : ($avoir->facture ?? $avoir->factureConvertie);
            $entrepotId = $facture?->agence_id ?? 1;
            $entreeStock = EntreeStock::where('numero', $avoir->code_avoir)->first();

            DB::beginTransaction();

            try {
                foreach ($avoir->lignes as $ligne) {
                    $multiplicateurActuel = max(1, (float) $ligne->multiplicateur_retour);
                    $multiplicateurCorrect = AvoirUnit::multiplicateurRetour($ligne);

                    if ($multiplicateurCorrect <= $multiplicateurActuel + 0.0001) {
                        continue;
                    }

                    $quantiteAvoir = (float) $ligne->quantite_avoir;
                    $quantiteActuelle = $quantiteAvoir * $multiplicateurActuel;
                    $quantiteCorrecte = $quantiteAvoir * $multiplicateurCorrect;
                    $conditionnement = $ligne->conditionnement ?: $ligne->article?->conditionnement_nom;
                    $libelle = $ligne->conditionnement_libelle ?: $ligne->article?->conditionnement_libelle;

                    $ligneEntree = $entreeStock
                        ? LigneEntreeStock::where(
                            UuidForeignKeyResolver::columnFor('lignes_entree_stock', 'entree_stock_uuid'),
                            UuidForeignKeyResolver::keyValue('entrees_stock', $entreeStock->id)
                        )
                            ->where(
                                UuidForeignKeyResolver::columnFor('lignes_entree_stock', 'article_uuid'),
                                UuidForeignKeyResolver::keyValue('articles', $ligne->article_id)
                            )
                            ->first()
                        : null;

                    if ($ligneEntree) {
                        $quantiteActuelle = (float) $ligneEntree->quantite;
                        $quantiteCorrecte = max($quantiteCorrecte, $quantiteActuelle);
                    }

                    $delta = $quantiteCorrecte - $quantiteActuelle;

                    if (abs($delta) < 0.0001) {
                        continue;
                    }

                    $montantLigneHt = (float) $ligne->montant_ht;
                    $prixPiece = $quantiteCorrecte > 0 ? $montantLigneHt / $quantiteCorrecte : 0;

                    $this->line(sprintf(
                        '%s - %s : %s -> %s pièces (+%s)',
                        $avoir->code_avoir,
                        $ligne->article?->nom ?? 'Article #'.$ligne->article_id,
                        $this->formater($quantiteActuelle),
                        $this->formater($quantiteCorrecte),
                        $this->formater($delta),
                    ));

                    if ($dryRun) {
                        $corrections++;

                        continue;
                    }

                    $ligne->forceFill([
                        'multiplicateur_retour' => $multiplicateurCorrect,
                        'conditionnement' => $conditionnement,
                        'conditionnement_libelle' => $libelle,
                    ])->save();

                    if ($ligneEntree) {
                        $ligneEntree->forceFill([
                            'quantite' => $quantiteCorrecte,
                            'unite' => $libelle ?: $ligneEntree->unite,
                            'type_saisie' => 'pack',
                            'multiplicateur' => $multiplicateurCorrect,
                            'conditionnement' => $conditionnement,
                            'prix_achat' => $prixPiece,
                            'montant_total_ht' => $montantLigneHt,
                        ])->save();
                    }

                    DB::table('mouvements_stock')
                        ->where('numero', $avoir->code_avoir)
                        ->where(
                            UuidForeignKeyResolver::columnFor('mouvements_stock', 'article_uuid'),
                            UuidForeignKeyResolver::keyValue('articles', $ligne->article_id)
                        )
                        ->whereIn('type', ['entrée', 'entree'])
                        ->update([
                            'quantite' => $quantiteCorrecte,
                            'prix_unitaire' => $prixPiece,
                            'montant_total_ht' => $montantLigneHt,
                            'updated_at' => now(),
                        ]);

                    $ligne->article?->increment('stock_actuel', $delta);

                    $stockEntrepot = StockParEntrepot::firstOrCreate(
                        StockParEntrepot::identityAttributes($ligne->article_id, $entrepotId),
                        ['stock_actuel' => 0],
                    );
                    $stockEntrepot->increment('stock_actuel', $delta);

                    $corrections++;
                }

                $dryRun ? DB::rollBack() : DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();

                $this->error('Erreur pour '.$avoir->code_avoir.' : '.$e->getMessage());

                return self::FAILURE;
            }
        }

        $this->info($dryRun
            ? $corrections.' ligne(s) à corriger (simulation).'
            : $corrections.' ligne(s) corrigée(s).');

        return self::SUCCESS;
    }

    private function formater(float $valeur): string
    {
        return number_format($valeur, abs($valeur - round($valeur)) < 0.0001 ? 0 : 2, ',', ' ');
    }
}
