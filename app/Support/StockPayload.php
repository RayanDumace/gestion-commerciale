<?php

namespace App\Support;

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Construit des payloads légers pour les écrans de stock.
 *
 * Les modèles Eloquent ne doivent jamais être sérialisés directement : `toArray()`
 * déclenche la conversion récursive des relations et certains accesseurs coûteux.
 * Ce helper mémoïse les articles, agences et utilisateurs par identifiant afin
 * que les listes volumineuses restent rapides.
 */
class StockPayload
{
    /** @var array<int, array<string, mixed>> */
    private static array $articles = [];

    /** @var array<int, array<string, mixed>> */
    private static array $agences = [];

    /** @var array<int, array<string, mixed>> */
    private static array $utilisateurs = [];

    public static function reset(): void
    {
        self::$articles = [];
        self::$agences = [];
        self::$utilisateurs = [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function article(?Article $article): ?array
    {
        if (! $article instanceof Article) {
            return null;
        }

        $id = (int) $article->getKey();

        if (! isset(self::$articles[$id])) {
            $article->loadMissing('categorie');

            $payload = $article->attributesToArray();
            $payload['categorie'] = self::categorie($article->getRelation('categorie'));

            self::$articles[$id] = $payload;
        }

        return self::$articles[$id];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function agence(?Agence $agence): ?array
    {
        if (! $agence instanceof Agence) {
            return null;
        }

        $id = (int) $agence->getKey();

        if (! isset(self::$agences[$id])) {
            self::$agences[$id] = $agence->attributesToArray();
        }

        return self::$agences[$id];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    public static function utilisateur(?User $utilisateur): ?array
    {
        if (! $utilisateur instanceof User) {
            return null;
        }

        $id = (int) $utilisateur->getKey();

        if (! isset(self::$utilisateurs[$id])) {
            self::$utilisateurs[$id] = [
                'id' => $id,
                'name' => (string) $utilisateur->name,
            ];
        }

        return self::$utilisateurs[$id];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function categorie(?CategorieArticle $categorie): ?array
    {
        if (! $categorie instanceof CategorieArticle) {
            return null;
        }

        return [
            'id' => (int) $categorie->getKey(),
            'code' => $categorie->code,
            'libelle' => $categorie->libelle,
            'conditionnement' => $categorie->conditionnement,
        ];
    }

    /**
     * Convertit une date (Carbon, chaîne SQL) en chaîne ISO pour le frontend.
     */
    public static function date(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if ($valeur instanceof \DateTimeInterface) {
            return $valeur->format(\DateTimeInterface::ATOM);
        }

        return (string) $valeur;
    }

    /**
     * Sérialise un modèle sans ses relations, en conservant ses attributs
     * et ses accesseurs ajoutés.
     *
     * @return array<string, mixed>
     */
    public static function attributs(Model $modele): array
    {
        return $modele->attributesToArray();
    }
}
