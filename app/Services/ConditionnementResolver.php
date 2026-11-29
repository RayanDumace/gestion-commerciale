<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Conditionnement;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ConditionnementResolver
{
    /** @var Collection<string, Conditionnement>|null */
    private static ?Collection $references = null;

    /**
     * @return array{conditionnement: string, libelle: string, multiplicateur: float, sous_conditionnement?: array{conditionnement: string, libelle: string, multiplicateur: float}|null}
     */
    public function forArticle(?Article $article): array
    {
        return $this->fromLabel($this->labelForArticle($article));
    }

    public function referenceForArticle(?Article $article): ?Conditionnement
    {
        $label = $this->labelForArticle($article);

        return $label === '' ? null : $this->references()->get($this->normaliser($label));
    }

    private function labelForArticle(?Article $article): string
    {
        if (! $article) {
            return '';
        }

        $conditionnementCategorie = $article->relationLoaded('categorie')
            ? $article->categorie?->conditionnement
            : ($article->categorie_id ? $article->categorie()->value('conditionnement') : null);

        return trim((string) ($conditionnementCategorie ?: $article->conditionnement));
    }

    /**
     * @return array{conditionnement: string, libelle: string, multiplicateur: float, sous_conditionnement: array{conditionnement: string, libelle: string, multiplicateur: float}|null}
     */
    public function fromLabel(?string $label): array
    {
        $label = trim((string) $label);

        if ($label === '') {
            return ['conditionnement' => 'Pack', 'libelle' => 'Pack', 'multiplicateur' => 1.0, 'sous_conditionnement' => null];
        }

        $reference = $this->references()->get($this->normaliser($label));

        if ($reference) {
            $sous = $reference->sousConditionnement;
            $sousData = $sous ? [
                'conditionnement' => $sous->conditionnement,
                'libelle' => $sous->libelle,
                'multiplicateur' => max(1, (float) $sous->multiplicateur),
            ] : null;
            $libelle = $reference->libelle;
            if ($sousData && $sousData['multiplicateur'] === 1.0 && ! empty($sousData['libelle'])) {
                $libelle = $sousData['libelle'];
            }

            return [
                'conditionnement' => $reference->conditionnement,
                'libelle' => $libelle,
                'multiplicateur' => max(1, (float) $reference->multiplicateur),
                'sous_conditionnement' => $sousData,
            ];
        }

        preg_match('/(?:^|[^0-9])([0-9]+(?:[.,][0-9]+)?)\s*$/u', $label, $matches);

        return [
            'conditionnement' => $label,
            'libelle' => $label,
            'multiplicateur' => isset($matches[1])
                ? max(1, (float) str_replace(',', '.', $matches[1]))
                : 1.0,
            'sous_conditionnement' => null,
        ];
    }

    public static function forgetCache(): void
    {
        self::$references = null;
    }

    /** @return Collection<string, Conditionnement> */
    private function references(): Collection
    {
        if (\Illuminate\Database\Eloquent\Model::getConnectionResolver() === null) {
            return collect();
        }

        if (self::$references === null) {
            self::$references = Conditionnement::query()
                ->actif()
                ->with('sousConditionnement.sousConditionnement.sousConditionnement')
                ->get()
                ->filter(fn (Conditionnement $conditionnement): bool => filled($conditionnement->conditionnement))
                ->keyBy(fn (Conditionnement $conditionnement): string => $this->normaliser((string) $conditionnement->conditionnement));
        }

        return self::$references;
    }

    private function normaliser(string $label): string
    {
        return Str::of($label)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->toString();
    }
}
