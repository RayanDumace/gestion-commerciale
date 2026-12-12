<?php

namespace App\Services;

use App\Models\Article;
use App\Models\BordereauLivraison;
use App\Models\LigneBordereauLivraison;
use App\Models\LigneLivraison;
use App\Models\Livraison;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crée une livraison à partir d'un bordereau validé.
 *
 * Règle métier : une livraison correspond à un seul bordereau. Une tournée
 * regroupe plusieurs livraisons, donc plusieurs bordereaux, un par arrêt.
 */
class LivraisonCreationService
{
    /**
     * Statuts pour lesquels une livraison est encore en cours de traitement.
     *
     * @var array<int, string>
     */
    public const STATUTS_ACTIFS = ['en_preparation', 'assignee', 'en_cours'];

    /**
     * Créer la livraison et ses lignes.
     *
     * @param  array<int, array<string, mixed>>  $articles  Quantités explicitement demandées (vide = quantités restantes du bordereau).
     * @param  array<string, mixed>  $options  Surcharges (tournee_id, ordre_tournee, transporteur_id, adresses, dates…).
     */
    public function creer(BordereauLivraison $bordereau, array $articles = [], array $options = []): Livraison
    {
        $this->chargerArticles($bordereau);

        if (! in_array($bordereau->statut, ['valide', 'partiel'], true)) {
            throw ValidationException::withMessages([
                'bordereau_id' => 'Le bordereau doit être validé pour créer une livraison.',
            ]);
        }

        if ($this->aUneLivraisonActive($bordereau)) {
            throw ValidationException::withMessages([
                'bordereau_id' => 'Une livraison active existe déjà pour ce bordereau.',
            ]);
        }

        $articles = $articles === [] ? $this->quantitesRestantes($bordereau) : $articles;

        if ($articles === []) {
            throw ValidationException::withMessages([
                'articles' => 'Aucune quantité restante à livrer pour ce bordereau.',
            ]);
        }

        return DB::transaction(function () use ($bordereau, $articles, $options): Livraison {
            $attributsLivraison = UuidForeignKeyResolver::pivotAttributes('livraisons', [
                'code_livraison' => $this->genererCode($bordereau),
                'bordereau_id' => $bordereau->id,
                'bordereau_uuid' => UuidForeignKeyResolver::keyValue('bordereaux_livraison', $bordereau->id),
                'client_id' => $bordereau->client_id,
                'client_uuid' => UuidForeignKeyResolver::keyValue('clients', $bordereau->client_id),
                'facture_id' => null,
                'date_livraison' => $options['date_livraison'] ?? now()->toDateString(),
                'type_livraison' => $options['type_livraison'] ?? 'complete',
                'mode_livraison' => $options['mode_livraison'] ?? 'directe',
                'geolocalisation' => (bool) ($options['geolocalisation'] ?? false),
                'adresse_livraison' => $options['adresse_livraison'] ?? $bordereau->adresse_livraison,
                'contact_livraison' => $options['contact_livraison'] ?? $bordereau->contact_livraison,
                'transporteur_id' => $options['transporteur_id'] ?? $bordereau->transporteur_id,
                'transporteur_uuid' => UuidForeignKeyResolver::keyValue('transporteurs', $options['transporteur_id'] ?? $bordereau->transporteur_id),
                'date_prevue' => $options['date_prevue'] ?? $this->datePrevue($bordereau),
                'heure_prevue' => $options['heure_prevue'] ?? null,
                'observations' => $options['observations'] ?? $bordereau->observations,
                'remarques_livraison' => $options['remarques_livraison'] ?? null,
                'tournee_id' => $options['tournee_id'] ?? null,
                'tournee_uuid' => UuidForeignKeyResolver::keyValue('tournees', $options['tournee_id'] ?? null),
                'ordre_tournee' => $options['ordre_tournee'] ?? null,
                'statut' => $options['statut'] ?? 'en_preparation',
            ]);

            $livraison = Livraison::create($attributsLivraison);

            $this->creerLignes($livraison, $bordereau, $articles);

            $bordereau->update(['statut' => 'en_preparation']);

            return $livraison;
        });
    }

    public function chargerArticles(BordereauLivraison $bordereau): void
    {
        $tableBordereaux = 'bordereaux_livraison';
        $tableLignes = 'lignes_bordereau_livraison';
        $cleProprietaire = UuidForeignKeyResolver::keyColumn($tableBordereaux);
        $cleEtrangere = UuidForeignKeyResolver::columnFor(
            $tableLignes,
            $cleProprietaire === 'uuid' ? 'bordereau_livraison_uuid' : 'bordereau_livraison_id'
        );

        $lignes = LigneBordereauLivraison::query()
            ->where($cleEtrangere, $bordereau->getAttribute($cleProprietaire))
            ->get();

        $colonneArticle = UuidForeignKeyResolver::columnFor($tableLignes, 'article_uuid');
        $valeursArticle = array_values($lignes->pluck($colonneArticle)->filter(fn (mixed $value): bool => $value !== null)->unique()->all());
        $articles = collect();

        if ($valeursArticle !== []) {
            $cleArticle = UuidForeignKeyResolver::isUuid($valeursArticle[0]) ? 'uuid' : 'id';

            if (! UuidForeignKeyResolver::hasColumn('articles', $cleArticle)) {
                $cleArticle = UuidForeignKeyResolver::keyColumn('articles');
            }

            $articles = Article::query()
                ->whereIn($cleArticle, $valeursArticle)
                ->get()
                ->keyBy($cleArticle);
        }

        foreach ($lignes as $ligne) {
            $ligne->setRelation('article', $articles->get($ligne->getAttribute($colonneArticle)));
        }

        $bordereau->setRelation('articles', $lignes);
    }

    /**
     * Quantités restantes par article, en tenant compte des livraisons déjà effectuées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function quantitesRestantes(BordereauLivraison $bordereau): array
    {
        $dejaLivrees = $this->quantitesDejaLivrees($bordereau);

        return $bordereau->articles
            ->map(function ($ligne) use ($dejaLivrees): array {
                $quantiteBordereau = (int) ($ligne->quantite_livree ?? $ligne->quantite_commande ?? 0);
                $quantite = max(0, $quantiteBordereau - (int) ($dejaLivrees[$ligne->article_id] ?? 0));

                return [
                    'article_id' => $ligne->article_id,
                    'quantite_livree' => $quantite,
                    'type_unite' => $ligne->type_unite,
                    'conditionnement' => $ligne->conditionnement,
                    'multiplicateur' => $ligne->multiplicateur,
                ];
            })
            ->filter(fn (array $ligne): bool => $ligne['quantite_livree'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function quantitesDejaLivrees(BordereauLivraison $bordereau): array
    {
        $tableLivraisons = 'livraisons';
        $tableLignes = 'lignes_livraison';
        $colonnesLignes = UuidForeignKeyResolver::existingColumns($tableLignes, ['article_id', 'article_uuid', 'quantite_livree']);
        $colonneArticle = UuidForeignKeyResolver::columnFor($tableLignes, 'article_uuid');
        $identifiantsLivraisons = $this->identifiantsLivraisons($bordereau);

        if ($identifiantsLivraisons === [] || $colonnesLignes === []) {
            return [];
        }

        $totaux = LigneLivraison::query()
            ->whereIn(
                UuidForeignKeyResolver::columnFor($tableLignes, 'livraison_uuid'),
                UuidForeignKeyResolver::keyValues($tableLivraisons, $identifiantsLivraisons)
            )
            ->whereNotNull('quantite_livree')
            ->selectRaw($colonneArticle.', SUM(quantite_livree) as total')
            ->groupBy($colonneArticle)
            ->pluck('total', $colonneArticle);

        $resultat = [];
        foreach ($totaux as $identifiantArticle => $total) {
            $articleId = UuidForeignKeyResolver::idForUuid('articles', $identifiantArticle);
            $resultat[$articleId] = (int) $total;
        }

        return $resultat;
    }

    /**
     * @return array<int, mixed>
     */
    private function identifiantsLivraisons(BordereauLivraison $bordereau): array
    {
        return Livraison::query()
            ->where(
                UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_uuid'),
                UuidForeignKeyResolver::keyValue('bordereaux_livraison', $bordereau->id)
            )
            ->pluck(UuidForeignKeyResolver::keyColumn('livraisons'))
            ->all();
    }

    private function aUneLivraisonActive(BordereauLivraison $bordereau): bool
    {
        return Livraison::query()
            ->where(
                UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_uuid'),
                UuidForeignKeyResolver::keyValue('bordereaux_livraison', $bordereau->id)
            )
            ->whereIn('statut', self::STATUTS_ACTIFS)
            ->exists();
    }

    private function genererCode(BordereauLivraison $bordereau): string
    {
        $base = str_replace('BL', 'LI', $bordereau->numero_bordereau);
        $tentative = Livraison::query()
            ->where(
                UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_uuid'),
                UuidForeignKeyResolver::keyValue('bordereaux_livraison', $bordereau->id)
            )
            ->count() + 1;
        $code = $tentative > 1 ? $base.'-R'.$tentative : $base;

        while (Livraison::query()->where('code_livraison', $code)->exists()) {
            $tentative++;
            $code = $base.'-R'.$tentative;
        }

        return $code;
    }

    private function datePrevue(BordereauLivraison $bordereau): string
    {
        if ($bordereau->date_livraison_prevue) {
            return $bordereau->date_livraison_prevue->toDateString();
        }

        return now()->toDateString();
    }

    /**
     * @param  array<int, array<string, mixed>>  $articles
     */
    private function creerLignes(Livraison $livraison, BordereauLivraison $bordereau, array $articles): void
    {
        foreach ($articles as $ligne) {
            $quantite = (int) ($ligne['quantite_livree'] ?? 0);

            if ($quantite <= 0 || empty($ligne['article_id'])) {
                continue;
            }

            $article = Article::with('categorie')->find($ligne['article_id']);

            if (! $article) {
                continue;
            }

            $colonneArticleBordereau = UuidForeignKeyResolver::columnFor('lignes_bordereau_livraison', 'article_uuid');
            $valeurArticleBordereau = UuidForeignKeyResolver::pivotValue('lignes_bordereau_livraison', 'article_uuid', 'articles', $article->id);
            $ligneBordereau = $bordereau->articles->firstWhere($colonneArticleBordereau, $valeurArticleBordereau);
            $typeUnite = $ligne['type_unite'] ?? $ligneBordereau?->type_unite ?? 'pack';
            $conditionnement = app(ConditionnementResolver::class)->forArticle($article);

            $livraison->articles()->create([
                'article_id' => $article->id,
                'quantite' => $quantite,
                'type_unite' => $typeUnite,
                'conditionnement' => $ligne['conditionnement']
                    ?? $ligneBordereau?->conditionnement
                    ?? ($typeUnite === 'pack'
                        ? $conditionnement['libelle']
                        : ($conditionnement['sousConditionnement']['libelle'] ?? 'Pièce')),
                'multiplicateur' => $ligne['multiplicateur']
                    ?? $ligneBordereau?->multiplicateur
                    ?? ($typeUnite === 'pack' ? $conditionnement['multiplicateur'] : 1),
                'statut' => 'en_preparation',
                'remarques' => $this->remarquesLigne($ligne, $quantite),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $ligne
     */
    private function remarquesLigne(array $ligne, int $quantite): ?string
    {
        if (! empty($ligne['remarques'])) {
            return $ligne['remarques'];
        }

        if (isset($ligne['quantite_commande'])) {
            return "Quantité commandée: {$ligne['quantite_commande']}, Écart: ".($quantite - (int) $ligne['quantite_commande']);
        }

        return null;
    }
}
