<?php

if (!function_exists('montant_en_lettres')) {
    /**
     * Convertit un montant numérique en lettres (français), suivi de la devise.
     * Exemple : 1301879 -> "un million trois cent un mille huit cent soixante-dix-neuf francs CFA"
     *
     * @param  float|int  $nombre  Montant TTC (sera arrondi à l'entier).
     * @param  string  $devise  Suffixe après le nombre en lettres (défaut : "francs CFA").
     * @return string
     */
    function montant_en_lettres($nombre, string $devise = 'francs CFA'): string
    {
        $n = (int) round((float) $nombre);
        if ($n < 0) {
            return 'moins ' . nombre_en_lettres_fr(-$n) . ' ' . $devise;
        }
        return trim(nombre_en_lettres_fr($n) . ' ' . $devise);
    }
}

if (!function_exists('nombre_en_lettres_fr')) {
    /**
     * Convertit un entier positif en lettres en français.
     *
     * @param  int  $n  Entier >= 0.
     * @return string
     */
    function nombre_en_lettres_fr(int $n): string
    {
        if ($n === 0) {
            return 'zéro';
        }

        $milliards = (int) floor($n / 1_000_000_000);
        $n -= $milliards * 1_000_000_000;
        $millions = (int) floor($n / 1_000_000);
        $n -= $millions * 1_000_000;
        $milliers = (int) floor($n / 1_000);
        $reste = $n % 1_000;

        $parts = [];

        if ($milliards > 0) {
            $parts[] = partie_centaines_fr($milliards) . ($milliards > 1 ? ' milliards' : ' milliard');
        }
        if ($millions > 0) {
            $parts[] = partie_centaines_fr($millions) . ($millions > 1 ? ' millions' : ' million');
        }
        if ($milliers > 0) {
            if ($milliers === 1) {
                $parts[] = 'mille';
            } else {
                $parts[] = partie_centaines_fr($milliers) . ' mille';
            }
        }
        if ($reste > 0) {
            $parts[] = partie_centaines_fr($reste);
        }

        return implode(' ', $parts);
    }
}

if (!function_exists('partie_centaines_fr')) {
    /**
     * Convertit un entier entre 1 et 999 en lettres (centaines, dizaines, unités).
     *
     * @param  int  $n  Entier 1..999.
     * @return string
     */
    function partie_centaines_fr(int $n): string
    {
        if ($n <= 0 || $n >= 1000) {
            return '';
        }

        $centaines = (int) floor($n / 100);
        $reste = $n % 100;
        $dizaines = (int) floor($reste / 10);
        $unites = $reste % 10;

        $parts = [];

        if ($centaines > 0) {
            if ($centaines === 1) {
                $parts[] = 'cent';
            } else {
                $parts[] = unites_dizaines_fr($centaines) . ' cent';
            }
            if ($reste === 0 && $centaines > 1) {
                $parts[count($parts) - 1] .= 's';
            }
        }

        if ($reste >= 1 && $reste <= 16) {
            $parts[] = unites_dizaines_fr($reste);
        } elseif ($reste >= 17 && $reste <= 19) {
            $parts[] = 'dix-' . unites_dizaines_fr($reste - 10);
        } elseif ($reste >= 20 && $reste <= 69) {
            $dix = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];
            $parts[] = $dix[$dizaines] . ($unites === 0 ? '' : ($unites === 1 && $dizaines !== 8 ? '-et-' : '-') . unites_dizaines_fr($unites));
        } elseif ($reste >= 70 && $reste <= 79) {
            $parts[] = 'soixante-' . ($reste === 71 ? 'et-' : '') . unites_dizaines_fr(10 + $unites);
        } elseif ($reste >= 80 && $reste <= 99) {
            if ($reste === 80) {
                $parts[] = 'quatre-vingts';
            } elseif ($reste === 81) {
                $parts[] = 'quatre-vingt-un';
            } elseif ($reste >= 82 && $reste <= 89) {
                $parts[] = 'quatre-vingt-' . unites_dizaines_fr($unites);
            } elseif ($reste === 90) {
                $parts[] = 'quatre-vingt-dix';
            } elseif ($reste >= 91 && $reste <= 99) {
                $parts[] = 'quatre-vingt-' . unites_dizaines_fr(10 + $unites);
            }
        }

        return implode(' ', $parts);
    }
}

if (!function_exists('unites_dizaines_fr')) {
    /**
     * Mots pour 0-16 (unités et nombres simples).
     *
     * @param  int  $n  0..16
     * @return string
     */
    function unites_dizaines_fr(int $n): string
    {
        $m = [
            0 => 'zéro', 1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre',
            5 => 'cinq', 6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf',
            10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize',
            14 => 'quatorze', 15 => 'quinze', 16 => 'seize',
            17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf',
        ];
        return $m[$n] ?? '';
    }
}
