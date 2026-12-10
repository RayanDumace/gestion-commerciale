<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Article;
use App\Models\Inventaire;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventaireImportService
{
    public function __construct(private readonly InventaireService $inventaireService) {}

    /**
     * Importe un fichier d'inventaire déjà parsé en lignes. Les lignes sont
     * regroupées par agence et par date, puis chaque groupe devient un
     * inventaire brouillon. Aucun mouvement de stock n'est créé ici.
     *
     * @param  array<string, mixed>  $payload
     * @return array{inventaires: array<int, Inventaire>, lignes_importees: int, lignes_ignorees: int, erreurs: array<int, array{row: int, message: string}>, missing_articles?: array<int, array<string, mixed>>, requires_confirmation?: bool}
     */
    public function importer(array $payload, ?int $userId = null): array
    {
        $mapping = (array) ($payload['mapping'] ?? []);
        $rows = (array) ($payload['rows'] ?? []);
        $entrepotDefaut = $payload['entrepot_id'] ?? null;
        $dateDefaut = $payload['date_inventaire'] ?? now()->toDateString();
        $commentaire = $payload['commentaire'] ?? null;
        $fichier = $payload['fichier'] ?? null;
        $creerArticlesManquants = (bool) ($payload['create_missing_articles'] ?? false);

        $agences = Agence::query()->get();
        $articles = Article::query()->get();

        $articlesParCode = [];
        $articlesParNom = [];

        foreach ($articles as $article) {
            $this->indexerArticle($article, $articlesParCode, $articlesParNom);
        }

        $groupes = [];
        $erreurs = [];
        $articlesManquants = [];
        $lignesImportees = 0;
        $lignesIgnorees = 0;

        foreach ($rows as $index => $row) {
            $numeroLigne = (int) $index + 2;

            try {
                $entrepotId = $this->resoudreEntrepot($row, $mapping, $entrepotDefaut, $agences, $numeroLigne);
                $dateInventaire = $this->resoudreDate($row, $mapping, $dateDefaut, $numeroLigne);

                $code = trim((string) ($this->valeur($row, $mapping, 'code') ?? ''));
                $designation = trim((string) ($this->valeur($row, $mapping, 'designation') ?? ''));
                $article = $this->trouverArticle($code, $designation, $articlesParCode, $articlesParNom);

                $stockTheorique = max(0, $this->nombre($this->valeur($row, $mapping, 'stock_theorique'), 'stock théorique', $numeroLigne));
                $stockReel = max(0, $this->nombre($this->valeur($row, $mapping, 'stock_reel'), 'stock réel', $numeroLigne));

                if (! $article) {
                    $reference = $code !== '' ? $code : $designation;
                    $cle = $this->cleReferenceArticle($code, $designation);

                    if ($cle === '') {
                        throw new \RuntimeException("Ligne {$numeroLigne} : article introuvable « {$reference} ».");
                    }

                    if (! $creerArticlesManquants) {
                        if (! isset($articlesManquants[$cle])) {
                            $articlesManquants[$cle] = [
                                'code' => $code,
                                'designation' => $designation,
                                'stock_theorique' => 0.0,
                                'stock_reel' => 0.0,
                                'rows' => [],
                            ];
                        }

                        $articlesManquants[$cle]['stock_theorique'] += $stockTheorique;
                        $articlesManquants[$cle]['stock_reel'] += $stockReel;
                        $articlesManquants[$cle]['rows'][] = $numeroLigne;

                        continue;
                    }

                    $article = $this->creerArticleManquant($code, $designation, $userId);
                    $this->indexerArticle($article, $articlesParCode, $articlesParNom);
                }

                $cleGroupe = $entrepotId.'|'.$dateInventaire;

                if (! isset($groupes[$cleGroupe])) {
                    $groupes[$cleGroupe] = [
                        'entrepot_id' => $entrepotId,
                        'date_inventaire' => $dateInventaire,
                        'commentaire' => $commentaire,
                        'fichier_importe' => $fichier,
                        'articles' => [],
                    ];
                }

                if (isset($groupes[$cleGroupe]['articles'][$article->id])) {
                    $groupes[$cleGroupe]['articles'][$article->id]['stock_theorique'] += $stockTheorique;
                    $groupes[$cleGroupe]['articles'][$article->id]['stock_reel'] += $stockReel;
                } else {
                    $groupes[$cleGroupe]['articles'][$article->id] = [
                        'article_id' => $article->id,
                        'entrepot_id' => $entrepotId,
                        'stock_theorique' => $stockTheorique,
                        'stock_reel' => $stockReel,
                        'prix_unitaire' => (float) ($article->prix_achat ?? $article->prix_vente_ht ?? 0),
                        'unite' => $article->unite,
                    ];
                }

                $lignesImportees++;
            } catch (\Throwable $exception) {
                $erreurs[] = [
                    'row' => $numeroLigne,
                    'message' => $exception->getMessage(),
                ];
                $lignesIgnorees++;
            }
        }

        if (! $creerArticlesManquants && $articlesManquants !== []) {
            return [
                'inventaires' => [],
                'lignes_importees' => 0,
                'lignes_ignorees' => $lignesIgnorees,
                'erreurs' => $erreurs,
                'missing_articles' => array_values($articlesManquants),
                'requires_confirmation' => true,
            ];
        }

        if ($groupes === []) {
            throw ValidationException::withMessages([
                'rows' => "Aucune ligne n'a pu être importée. Vérifiez le mappage des colonnes et les codes articles.",
            ]);
        }

        $inventaires = DB::transaction(function () use ($groupes, $userId): array {
            $crees = [];

            foreach ($groupes as $groupe) {
                $groupe['articles'] = array_values($groupe['articles']);

                $crees[] = $this->inventaireService->creerBrouillonImporte($groupe, $userId);
            }

            return $crees;
        });

        return [
            'inventaires' => $inventaires,
            'lignes_importees' => $lignesImportees,
            'lignes_ignorees' => $lignesIgnorees,
            'erreurs' => $erreurs,
            'missing_articles' => [],
            'requires_confirmation' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $mapping
     * @param  \Illuminate\Support\Collection<int, Agence>  $agences
     */
    private function resoudreEntrepot(array $row, array $mapping, mixed $defaut, $agences, int $numeroLigne): int
    {
        $valeur = trim((string) ($this->valeur($row, $mapping, 'agence') ?? ''));

        if ($valeur !== '') {
            $agence = $agences->first(function (Agence $agence) use ($valeur): bool {
                return (string) $agence->id === $valeur
                    || $this->cle($agence->identifiant) === $this->cle($valeur)
                    || $this->cle($agence->libelle) === $this->cle($valeur);
            });

            if (! $agence) {
                throw new \RuntimeException("Ligne {$numeroLigne} : agence introuvable « {$valeur} ».");
            }

            return (int) $agence->id;
        }

        if ($defaut === null || $defaut === '') {
            throw new \RuntimeException("Ligne {$numeroLigne} : aucune agence n'est renseignée.");
        }

        return (int) $defaut;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $mapping
     */
    private function resoudreDate(array $row, array $mapping, mixed $defaut, int $numeroLigne): string
    {
        $valeur = $this->valeur($row, $mapping, 'date_inventaire');

        if ($valeur === null || trim((string) $valeur) === '') {
            $valeur = $defaut;
        }

        if ($valeur instanceof \DateTimeInterface) {
            return $valeur->format('Y-m-d');
        }

        $texte = trim((string) ($valeur ?? ''));

        if ($texte === '') {
            throw new \RuntimeException("Ligne {$numeroLigne} : date d'inventaire manquante.");
        }

        if (is_numeric($texte) && (float) $texte > 20000 && (float) $texte < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $texte)->format('Y-m-d');
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y', 'm/d/Y', 'd.m.Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $texte);
            $erreurs = \DateTimeImmutable::getLastErrors();

            if ($date !== false && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($texte)->format('Y-m-d');
        } catch (\Throwable) {
            throw new \RuntimeException("Ligne {$numeroLigne} : date d'inventaire invalide « {$texte} ».");
        }
    }

    /**
     * @param  array<string, Article>  $articlesParCode
     * @param  array<string, Article>  $articlesParNom
     */
    private function indexerArticle(Article $article, array &$articlesParCode, array &$articlesParNom): void
    {
        if ($article->code !== null && $article->code !== '') {
            $articlesParCode[$this->cle($article->code)] = $article;
        }

        if ($article->nom !== null && $article->nom !== '') {
            $articlesParNom[$this->cle($article->nom)] = $article;
        }
    }

    /**
     * @param  array<string, Article>  $articlesParCode
     * @param  array<string, Article>  $articlesParNom
     */
    private function trouverArticle(string $code, string $designation, array $articlesParCode, array $articlesParNom): ?Article
    {
        if ($code !== '') {
            $article = $articlesParCode[$this->cle($code)] ?? null;
            if ($article) {
                return $article;
            }
        }

        if ($designation !== '') {
            $article = $articlesParNom[$this->cle($designation)] ?? null;
            if ($article) {
                return $article;
            }
        }

        return null;
    }

    private function cleReferenceArticle(string $code, string $designation): string
    {
        $reference = $code !== '' ? $code : $designation;

        return $this->cle($reference);
    }

    private function creerArticleManquant(string $code, string $designation, ?int $userId): Article
    {
        $nom = $designation !== '' ? $designation : $code;

        $payload = [
            'code' => $code !== '' ? $code : null,
            'nom' => $nom,
            'actif' => true,
            'stock_actuel' => 0,
        ];

        if ($userId && \Illuminate\Support\Facades\Schema::hasColumn('articles', 'created_by')) {
            $payload['created_by'] = $userId;
        }

        return Article::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $mapping
     * @param  array<string, Article>  $articlesParCode
     * @param  array<string, Article>  $articlesParNom
     */
    private function resoudreArticle(array $row, array $mapping, array $articlesParCode, array $articlesParNom, int $numeroLigne): Article
    {
        $code = trim((string) ($this->valeur($row, $mapping, 'code') ?? ''));
        $designation = trim((string) ($this->valeur($row, $mapping, 'designation') ?? ''));

        if ($code !== '') {
            $article = $articlesParCode[$this->cle($code)] ?? null;

            if ($article) {
                return $article;
            }
        }

        if ($designation !== '') {
            $article = $articlesParNom[$this->cle($designation)] ?? null;

            if ($article) {
                return $article;
            }
        }

        $reference = $code !== '' ? $code : $designation;

        throw new \RuntimeException("Ligne {$numeroLigne} : article introuvable « {$reference} ».");
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $mapping
     */
    private function valeur(array $row, array $mapping, string $champ): mixed
    {
        $colonne = $mapping[$champ] ?? null;

        if ($colonne === null || $colonne === '' || $colonne === '__ignore__') {
            return null;
        }

        return $row[$colonne] ?? null;
    }

    private function nombre(mixed $valeur, string $champ, int $numeroLigne): float
    {
        if (is_int($valeur) || is_float($valeur)) {
            return (float) $valeur;
        }

        $texte = trim((string) ($valeur ?? ''));

        if ($texte === '') {
            throw new \RuntimeException("Ligne {$numeroLigne} : {$champ} manquant.");
        }

        $texte = str_replace(["\xC2\xA0", ' '], '', $texte);
        $texte = preg_replace('/[^0-9,.\-]/', '', $texte) ?? '';

        if (str_contains($texte, ',') && str_contains($texte, '.')) {
            $dernierSeparateur = max(strrpos($texte, ','), strrpos($texte, '.'));
            $entier = preg_replace('/[^0-9\-]/', '', substr($texte, 0, $dernierSeparateur)) ?? '';
            $decimales = preg_replace('/[^0-9]/', '', substr($texte, $dernierSeparateur + 1)) ?? '';
            $texte = $entier.'.'.$decimales;
        } else {
            $texte = str_replace(',', '.', $texte);
        }

        if (! is_numeric($texte)) {
            throw new \RuntimeException("Ligne {$numeroLigne} : {$champ} invalide.");
        }

        return (float) $texte;
    }

    private function cle(?string $valeur): string
    {
        return Str::lower(Str::ascii(trim((string) $valeur)));
    }
}
