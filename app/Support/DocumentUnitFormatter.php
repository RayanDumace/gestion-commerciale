<?php

namespace App\Support;

class DocumentUnitFormatter
{
    public static function type(mixed $ligne): string
    {
        $type = self::premiereValeur($ligne, [
            'type_unite',
            'prix_pour',
            'type_saisie_retour',
            'type_saisie',
            'pivot.type_unite',
            'pivot.prix_pour',
        ]);

        return strtolower((string) $type) === 'pack' ? 'pack' : 'piece';
    }

    public static function conditionnement(mixed $ligne): string
    {
        return trim((string) self::premiereValeur($ligne, [
            'conditionnement_nom',
            'article.categorie.conditionnement',
            'categorie.conditionnement',
            'article.conditionnement_nom',
            'article.conditionnement',
            'conditionnement',
            'pivot.conditionnement',
            'unite',
        ]));
    }

    public static function libelle(mixed $ligne): string
    {
        return trim((string) self::premiereValeur($ligne, [
            'conditionnement_libelle',
            'pivot.conditionnement_libelle',
            'article.conditionnement_libelle',
            'conditionnement',
            'pivot.conditionnement',
            'unite',
            'article.categorie.conditionnement',
            'categorie.conditionnement',
            'article.conditionnement',
        ])) ?: 'unité';
    }

    public static function unite(mixed $ligne): string
    {
        if (self::type($ligne) === 'piece') {
            return 'Pièce';
        }

        return self::conditionnement($ligne) ?: 'Pack';
    }

    public static function unitePourQuantite(mixed $ligne, float $quantite): string
    {
        if (self::type($ligne) === 'piece') {
            return $quantite > 1 ? 'Pièces' : 'Pièce';
        }

        return self::unite($ligne);
    }

    public static function uniteDePrix(mixed $ligne): string
    {
        return self::type($ligne) === 'piece' ? 'pièce' : self::unite($ligne);
    }

    public static function multiplicateur(mixed $ligne): float
    {
        if (self::type($ligne) === 'piece') {
            return 1.0;
        }

        return self::multiplicateurConditionnement($ligne);
    }

    public static function multiplicateurConditionnement(mixed $ligne): float
    {

        $multiplicateur = (float) (self::premiereValeur($ligne, [
            'multiplicateur_retour',
            'multiplicateur',
            'pivot.multiplicateur',
            'conditionnement_multiplicateur',
            'article.conditionnement_multiplicateur',
        ]) ?? 0);

        if ($multiplicateur > 1) {
            return $multiplicateur;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)(?!.*\d)/u', self::conditionnement($ligne), $matches) === 1) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return 1.0;
    }

    public static function quantiteDeStock(mixed $ligne, float $quantite): string
    {
        $libelle = self::libelle($ligne);
        $quantiteConvertie = self::formaterNombre($quantite).' '.$libelle;
        $multiplicateur = self::multiplicateurConditionnement($ligne);
        $conditionnement = self::conditionnement($ligne);

        if ($multiplicateur <= 1 || $conditionnement === '') {
            return $quantiteConvertie;
        }

        return self::formaterNombre($quantite / $multiplicateur).' '.$conditionnement
            .' × '.self::formaterNombre($multiplicateur).' '.$libelle
            .' — total : '.$quantiteConvertie;
    }

    /**
     * @return array{conditionnements: int, pieces_restantes: float, total_pieces: float, conditionnement: string, libelle_piece: string, niveaux: list<array{conditionnement: string, libelle: string, multiplicateur: float, quantite: int}>}
     */
    public static function decompositionStock(mixed $ligne, float $totalPieces): array
    {
        $multiplicateur = self::multiplicateurConditionnement($ligne);
        $conditionnement = self::conditionnement($ligne);
        $libellePiece = self::libelle($ligne);
        $niveaux = [];

        $reference = self::conditionnementReference($ligne);
        if ($reference && $multiplicateur > 1) {
            $reste = max(0.0, $totalPieces);
            $chaine = self::chaineConditionnements($reference);
            foreach ($chaine as $niveau) {
                $mult = max(1.0, (float) $niveau->multiplicateur);
                if ($mult <= 1) {
                    $libellePiece = trim((string) ($niveau->libelle ?: $niveau->conditionnement)) ?: $libellePiece;

                    continue;
                }
                $qty = (int) floor($reste / $mult);
                $niveaux[] = [
                    'conditionnement' => $niveau->conditionnement,
                    'libelle' => $niveau->libelle,
                    'multiplicateur' => $mult,
                    'quantite' => $qty,
                ];
                $reste = round($reste - ($qty * $mult), 4);
            }

            $top = $niveaux[0]['quantite'] ?? 0;
            $piecesRestantes = $reste;

            return [
                'conditionnements' => $top,
                'pieces_restantes' => $piecesRestantes,
                'total_pieces' => $totalPieces,
                'conditionnement' => $conditionnement,
                'libelle_piece' => $libellePiece,
                'niveaux' => $niveaux,
            ];
        }

        $conditionnements = $multiplicateur > 1 ? (int) floor($totalPieces / $multiplicateur) : 0;
        $piecesRestantes = $multiplicateur > 1
            ? round($totalPieces - ($conditionnements * $multiplicateur), 4)
            : $totalPieces;

        if ($multiplicateur > 1) {
            $niveaux[] = [
                'conditionnement' => $conditionnement,
                'libelle' => $libellePiece !== '' ? $libellePiece : $conditionnement,
                'multiplicateur' => $multiplicateur,
                'quantite' => $conditionnements,
            ];
        }

        return [
            'conditionnements' => $conditionnements,
            'pieces_restantes' => $piecesRestantes,
            'total_pieces' => $totalPieces,
            'conditionnement' => $conditionnement,
            'libelle_piece' => $libellePiece,
            'niveaux' => $niveaux,
        ];
    }

    /**
     * @return list<\App\Models\Conditionnement>
     */
    private static function chaineConditionnements(\App\Models\Conditionnement $conditionnement): array
    {
        $chaine = [];
        $current = $conditionnement;
        $seen = [];

        while ($current && ! in_array($current->id, $seen, true)) {
            $seen[] = $current->id;
            $chaine[] = $current;
            if (! $current->sous_conditionnement_id) {
                break;
            }
            $current = $current->relationLoaded('sousConditionnement')
                ? $current->sousConditionnement
                : $current->sousConditionnement()->first();
        }

        return $chaine;
    }

    private static function conditionnementReference(mixed $ligne): ?\App\Models\Conditionnement
    {
        $article = self::articleFromLigne($ligne);
        $resolver = app(\App\Services\ConditionnementResolver::class);

        if ($article) {
            return $resolver->referenceForArticle($article);
        }

        $label = self::conditionnement($ligne);
        if ($label === '' || \Illuminate\Database\Eloquent\Model::getConnectionResolver() === null) {
            return null;
        }

        return \App\Models\Conditionnement::query()
            ->actif()
            ->whereRaw('LOWER(conditionnement) = ?', [mb_strtolower($label)])
            ->first();
    }

    private static function articleFromLigne(mixed $ligne): ?\App\Models\Article
    {
        if ($ligne instanceof \App\Models\Article) {
            return $ligne;
        }
        if (is_object($ligne) && isset($ligne->article) && $ligne->article instanceof \App\Models\Article) {
            return $ligne->article;
        }
        if (is_array($ligne) && isset($ligne['article']) && $ligne['article'] instanceof \App\Models\Article) {
            return $ligne['article'];
        }

        return null;
    }

    public static function conversion(mixed $ligne, float $quantite): string
    {
        $multiplicateur = self::multiplicateur($ligne);

        if (self::type($ligne) !== 'pack' || $multiplicateur <= 1) {
            return '';
        }

        $libelle = self::libelle($ligne);

        if (self::libelleRepeteLeConditionnement(self::conditionnement($ligne), $libelle)) {
            return '';
        }

        return '× '.self::formaterNombre($multiplicateur).' '.$libelle
            .' — total : '.self::formaterNombre($quantite * $multiplicateur).' '.$libelle;
    }

    /**
     * @param  list<string>  $chemins
     */
    private static function premiereValeur(mixed $ligne, array $chemins): mixed
    {
        foreach ($chemins as $chemin) {
            $valeur = data_get($ligne, $chemin);

            if ($valeur !== null && $valeur !== '') {
                return $valeur;
            }
        }

        return null;
    }

    public static function formaterNombre(float $nombre): string
    {
        $decimales = abs($nombre - round($nombre)) < 0.0001 ? 0 : 2;

        return NumberDisplay::format($nombre, $decimales, ',', ' ');
    }

    private static function libelleRepeteLeConditionnement(string $conditionnement, string $libelle): bool
    {
        $nomSansMultiplicateur = preg_replace('/[\s\-\/]?\d+(?:[.,]\d+)?$/u', '', mb_strtolower(trim($conditionnement)));

        return $nomSansMultiplicateur === mb_strtolower(trim($libelle));
    }
}
