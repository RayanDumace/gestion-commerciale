<?php

namespace App\Support;

/**
 * Collecte les tags de données touchés par la requête en cours.
 *
 * Une mutation déclare ce qu'elle modifie (écrit), une fenêtre déclare ce
 * qu'elle affiche (lit). Le front ne rafraîchit que si les deux se croisent.
 */
class DataChanges
{
    /**
     * Tags déclarés explicitement par le contrôleur (effets contextuels).
     *
     * @var array<int, string>
     */
    private array $tags = [];

    /**
     * Ajoute un ou plusieurs tags aux effets de la requête.
     */
    public function touch(string ...$tags): self
    {
        foreach ($tags as $tag) {
            $tag = trim($tag);

            if ($tag !== '' && ! in_array($tag, $this->tags, true)) {
                $this->tags[] = $tag;
            }
        }

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function tags(): array
    {
        return $this->tags;
    }

    public function reset(): void
    {
        $this->tags = [];
    }

    /**
     * Résout l'ensemble des tags d'écriture pour une requête donnée.
     *
     * Priorité : déclaration explicite du contrôleur, puis map action,
     * puis map contrôleur, puis fallback par chemin.
     *
     * @param  array<string, mixed>  $parameters
     * @return array<int, string>
     */
    public function resolve(string $method, ?string $action, string $path, array $parameters = []): array
    {
        $method = strtoupper($method);

        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return [];
        }

        $config = config('data-changes', []);
        $action = (string) ($action ?? '');
        $controller = str_contains($action, '@') ? explode('@', $action)[0] : $action;

        $defaults = $config['actions'][$action]
            ?? $config['controllers'][$controller]
            ?? $this->tagsFromPath($config['paths'] ?? [], $path);

        $tags = $this->merge($defaults, $this->tags);

        return $this->withIdentifierTags($tags, $config, $path, $parameters);
    }

    /**
     * @param  array<int, string>  $left
     * @param  array<int, string>  $right
     * @return array<int, string>
     */
    private function merge(array $left, array $right): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (string $tag): string => trim($tag),
            [...$left, ...$right],
        ))));
    }

    /**
     * @param  array<int, array{pattern: string, tags: array<int, string>}>  $paths
     * @return array<int, string>
     */
    private function tagsFromPath(array $paths, string $path): array
    {
        foreach ($paths as $rule) {
            if (preg_match($rule['pattern'], $path) === 1) {
                return $rule['tags'];
            }
        }

        return [];
    }

    /**
     * Ajoute les tags fins (type:id) quand l'identifiant est disponible.
     *
     * @param  array<int, string>  $tags
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $parameters
     * @return array<int, string>
     */
    private function withIdentifierTags(array $tags, array $config, string $path, array $parameters): array
    {
        $types = array_map(
            static fn (string $tag): string => explode(':', $tag, 2)[0],
            $tags,
        );

        foreach ($config['id_parameters'] ?? [] as $parameter => $type) {
            if (! in_array($type, $types, true)) {
                continue;
            }

            $value = $parameters[$parameter] ?? null;

            if (is_scalar($value) && (string) $value !== '') {
                $tags[] = $type.':'.$value;
            }
        }

        foreach ($config['id_patterns'] ?? [] as $pattern => $type) {
            if (! in_array($type, $types, true)) {
                continue;
            }

            if (preg_match($pattern, $path, $matches) === 1 && isset($matches[1])) {
                $tags[] = $type.':'.$matches[1];
            }
        }

        return array_values(array_unique($tags));
    }
}
