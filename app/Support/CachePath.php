<?php

namespace App\Support;

class CachePath
{
    /**
     * Détermine le préfixe absolu manquant d'un chemin de cache.
     *
     * Laravel considère un chemin comme absolu s'il commence par "/" ou "\".
     * Sous Windows, un chemin comme "C:\Users\..." n'est donc pas reconnu et
     * Laravel le colle au dossier de l'application, qui est en lecture seule.
     * On renvoie le lecteur ("C:") à ajouter via addAbsoluteCachePathPrefix().
     */
    public static function windowsDrivePrefix(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (preg_match('/^([A-Za-z]:)[\\\\\\/]/', $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
