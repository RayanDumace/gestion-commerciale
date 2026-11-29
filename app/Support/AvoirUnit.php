<?php

namespace App\Support;

use App\Models\LigneAvoir;
use Illuminate\Database\Eloquent\Model;

class AvoirUnit
{
    public static function multiplicateurFacture(Model $ligne): float
    {
        $type = $ligne->prix_pour ?? $ligne->type_unite ?? 'pack';
        $multiplicateur = (float) ($ligne->multiplicateur ?? 0);

        if ($type === 'pack' && $multiplicateur > 1) {
            return $multiplicateur;
        }

        return max(1, (float) ($ligne->article?->conditionnement_multiplicateur ?? 1));
    }

    /** @return array{type_saisie_retour: string, multiplicateur_retour: float, conditionnement: string, conditionnement_libelle: string} */
    public static function retour(Model $ligneFacture, ?string $type, ?LigneAvoir $existante = null): array
    {
        $type = $type ?: ($ligneFacture->prix_pour ?? $ligneFacture->type_unite ?? 'pack');
        $multiplicateur = self::multiplicateurFacture($ligneFacture);
        if ($existante?->type_saisie_retour === 'pack' && (float) $existante->multiplicateur_retour > 1) {
            $multiplicateur = (float) $existante->multiplicateur_retour;
        }

        return [
            'type_saisie_retour' => $type,
            'multiplicateur_retour' => $type === 'pack' ? $multiplicateur : 1.0,
            'conditionnement' => $existante?->conditionnement ?: ($ligneFacture->conditionnement ?: $ligneFacture->article?->conditionnement_nom ?: 'Pack'),
            'conditionnement_libelle' => $existante?->conditionnement_libelle ?: ($ligneFacture->conditionnement_libelle ?: $ligneFacture->article?->conditionnement_libelle ?: 'Pièce'),
        ];
    }

    public static function multiplicateurRetour(LigneAvoir $ligne): float
    {
        if ($ligne->type_saisie_retour !== 'pack') {
            return 1.0;
        }

        $multiplicateur = (float) ($ligne->multiplicateur_retour ?? 0);

        if ($multiplicateur > 1) {
            return $multiplicateur;
        }

        return max(1, (float) ($ligne->article?->conditionnement_multiplicateur ?? 1));
    }

    public static function quantiteStock(LigneAvoir $ligne): float
    {
        return (float) $ligne->quantite_avoir * self::multiplicateurRetour($ligne);
    }

    public static function prixRetour(LigneAvoir $ligne): float
    {
        return (float) $ligne->quantite_avoir > 0
            ? (float) $ligne->montant_ht / (float) $ligne->quantite_avoir
            : (float) $ligne->prix_unitaire;
    }
}
