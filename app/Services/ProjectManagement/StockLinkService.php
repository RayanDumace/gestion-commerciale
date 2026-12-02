<?php

namespace App\Services\ProjectManagement;

use App\Models\Agence;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Models\SortieStock;
use App\Models\TacheProjet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockLinkService
{
    public function __construct(private readonly DocumentCodeService $codes) {}

    public function genererBonSortie(TacheProjet $tache, ?int $userId = null): ?SortieStock
    {
        $existante = SortieStock::query()->where('tache_uuid', $tache->uuid)->first();
        if ($existante !== null) {
            return $existante;
        }

        $agence = $this->agencePour($tache);
        $articles = $tache->articles()->with('article')->get();

        if ($articles->isEmpty()) {
            return null;
        }

        $sortie = DB::transaction(function () use ($tache, $agence, $articles, $userId): SortieStock {
            $sortie = SortieStock::create([
                'numero' => $this->codes->stock('BS', $agence),
                'reference_evenement' => $tache->code,
                'tache_id' => $tache->id,
                'tache_uuid' => $tache->uuid,
                'date_sortie' => now()->toDateString(),
                'motif' => 'Sortie pour usage interne',
                'entrepot_id' => $agence->id,
                'entrepot_uuid' => $agence->uuid,
                'service_demandeur' => 'Gestion de projet',
                'responsable_service' => $this->nomUtilisateur($userId),
                'type_usage' => 'Exécution de tâche',
                'justification' => "Consommation pour la tâche {$tache->code} - {$tache->libelle}",
                'commentaire' => "Bon de sortie généré automatiquement pour la tâche {$tache->code}.",
                'statut' => 'en_attente',
                'cree_par' => $userId,
                'cree_par_uuid' => $userId !== null ? $this->uuidUtilisateur($userId) : null,
            ]);

            foreach ($articles as $ligne) {
                $sortie->lignes()->create([
                    'article_id' => $ligne->article_id,
                    'article_uuid' => $ligne->article_uuid,
                    'quantite' => $ligne->quantite_prevue,
                ]);
            }

            $sortie->valider($userId);

            foreach ($articles as $ligne) {
                $ligne->update([
                    'sortie_stock_id' => $sortie->id,
                    'sortie_stock_uuid' => $sortie->uuid,
                    'quantite_consommee' => $ligne->quantite_prevue,
                ]);
            }

            return $sortie;
        });

        return $sortie->load('lignes.article');
    }

    public function genererBonRetour(TacheProjet $tache, ?int $userId = null): ?EntreeStock
    {
        $existante = EntreeStock::query()->where('tache_uuid', $tache->uuid)->first();
        if ($existante !== null) {
            return $existante;
        }

        $articlesARetourner = $tache->articles()
            ->with('article')
            ->where('retourner_en_fin', true)
            ->whereColumn('quantite_consommee', '>', 'quantite_retournee')
            ->get();

        if ($articlesARetourner->isEmpty()) {
            return null;
        }

        $agence = $this->agencePour($tache);

        $entree = DB::transaction(function () use ($tache, $agence, $articlesARetourner, $userId): EntreeStock {
            $entree = EntreeStock::create([
                'numero' => $this->codes->stock('BE', $agence),
                'reference_evenement' => $tache->code,
                'tache_id' => $tache->id,
                'tache_uuid' => $tache->uuid,
                'date_entree' => now()->toDateString(),
                'motif' => 'Retour de Marchandise',
                'entrepot_id' => $agence->id,
                'entrepot_uuid' => $agence->uuid,
                'commentaire' => "Retour des articles non consommés à la fin de la tâche {$tache->code}.",
                'statut' => 'en_attente',
                'cree_par' => $userId,
                'cree_par_uuid' => $userId !== null ? $this->uuidUtilisateur($userId) : null,
            ]);

            foreach ($articlesARetourner as $ligne) {
                LigneEntreeStock::create([
                    'entree_stock_id' => $entree->id,
                    'entree_stock_uuid' => $entree->uuid,
                    'article_id' => $ligne->article_id,
                    'article_uuid' => $ligne->article_uuid,
                    'quantite' => (float) $ligne->quantite_consommee - (float) $ligne->quantite_retournee,
                    'unite' => $ligne->article?->unite ?? $ligne->unite ?? 'unité',
                    'entrepot_id' => $agence->id,
                    'entrepot_uuid' => $agence->uuid,
                ]);
            }

            $entree->valider($userId);

            foreach ($articlesARetourner as $ligne) {
                $ligne->update([
                    'entree_stock_retour_id' => $entree->id,
                    'entree_stock_retour_uuid' => $entree->uuid,
                    'quantite_retournee' => $ligne->quantite_consommee,
                ]);
            }

            return $entree;
        });

        return $entree->load('lignes.article');
    }

    /**
     * @return array<string, mixed>
     */
    public function documents(TacheProjet $tache): array
    {
        return [
            'bon_sortie' => SortieStock::query()->where('tache_uuid', $tache->uuid)->get(),
            'bons_entree' => EntreeStock::query()->where('tache_uuid', $tache->uuid)->get(),
        ];
    }

    private function agencePour(TacheProjet $tache): Agence
    {
        $projet = $tache->projet;
        $agence = $projet?->agence ?? Agence::query()->first();

        if ($agence === null) {
            throw ValidationException::withMessages([
                'agence' => "Aucune agence disponible pour générer les bons de stock de la tâche {$tache->code}.",
            ]);
        }

        return $agence;
    }

    private function nomUtilisateur(?int $userId): string
    {
        if ($userId === null) {
            return 'Système';
        }

        return User::query()->whereKey($userId)->value('name') ?? 'Système';
    }

    private function uuidUtilisateur(int $userId): ?string
    {
        return User::query()->whereKey($userId)->value('uuid');
    }
}
