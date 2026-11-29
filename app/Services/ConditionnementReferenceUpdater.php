<?php

namespace App\Services;

use App\Models\Article;
use App\Models\CategorieArticle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ConditionnementReferenceUpdater
{
    /**
     * @return array<string, int>
     */
    public function updateReferences(string $oldConditionnement, string $newConditionnement): array
    {
        if ($oldConditionnement === $newConditionnement) {
            return [];
        }

        $updated = [
            'articles_conditionnement' => $this->updateMatching(Article::class, 'conditionnement', $oldConditionnement, $newConditionnement),
            'categories' => $this->updateMatching(CategorieArticle::class, 'conditionnement', $oldConditionnement, $newConditionnement),
        ];

        return $updated;
    }

    /** @param class-string<Model> $model */
    private function updateMatching(string $model, string $column, string $oldLabel, string $newLabel): int
    {
        $normalisedOldLabel = $this->normalise($oldLabel);
        $ids = $model::query()
            ->whereNotNull($column)
            ->get(['id', $column])
            ->filter(fn (Model $record): bool => $this->normalise((string) $record->getAttribute($column)) === $normalisedOldLabel)
            ->modelKeys();

        if ($ids === []) {
            return 0;
        }

        return $model::query()->whereKey($ids)->update([$column => $newLabel]);
    }

    private function normalise(string $label): string
    {
        return Str::of($label)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->toString();
    }
}
