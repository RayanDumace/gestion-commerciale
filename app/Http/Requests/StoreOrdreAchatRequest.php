<?php

namespace App\Http\Requests;

use App\Models\OrdreAchat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrdreAchatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fournisseur_id' => ['required', 'integer', 'exists:fournisseurs,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'caisse_id' => ['nullable', 'integer', 'exists:caisses,id'],
            'date_commande' => ['nullable', 'date'],
            'date_livraison_prevue' => ['nullable', 'date', 'after_or_equal:date_commande'],
            'date_echeance' => ['nullable', 'date'],
            'mode_reglement' => ['required', Rule::in(OrdreAchat::MODES)],
            'montant_avance' => ['nullable', 'numeric', 'min:0'],
            'statut' => ['nullable', Rule::in([OrdreAchat::STATUT_BROUILLON, OrdreAchat::STATUT_EN_ATTENTE])],
            'commentaire' => ['nullable', 'string'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'lignes.*.designation' => ['nullable', 'string', 'max:255'],
            'lignes.*.quantite' => ['required', 'numeric', 'min:0.001'],
            'lignes.*.unite' => ['nullable', 'string', 'max:50'],
            'lignes.*.type_saisie' => ['nullable', Rule::in(['piece', 'pack', 'sous_pack'])],
            'lignes.*.multiplicateur' => ['nullable', 'numeric', 'min:0.0001'],
            'lignes.*.conditionnement' => ['nullable', 'string', 'max:255'],
            'lignes.*.prix_unitaire_ht' => ['required', 'numeric', 'min:0'],
            'lignes.*.taux_tva' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fournisseur_id.required' => 'Sélectionnez un fournisseur.',
            'fournisseur_id.exists' => 'Le fournisseur sélectionné est introuvable.',
            'entrepot_id.required' => 'Sélectionnez l’entrepôt de destination.',
            'entrepot_id.exists' => 'L’entrepôt sélectionné est introuvable.',
            'caisse_id.exists' => 'La caisse sélectionnée est introuvable.',
            'date_livraison_prevue.after_or_equal' => 'La date de livraison doit être postérieure à la date de commande.',
            'mode_reglement.required' => 'Sélectionnez un mode de règlement.',
            'mode_reglement.in' => 'Le mode de règlement sélectionné est invalide.',
            'lignes.required' => 'Ajoutez au moins une ligne à l’ordre d’achat.',
            'lignes.min' => 'Ajoutez au moins une ligne à l’ordre d’achat.',
            'lignes.*.article_id.required' => 'Sélectionnez un article sur chaque ligne.',
            'lignes.*.article_id.exists' => 'L’article sélectionné est introuvable.',
            'lignes.*.quantite.required' => 'La quantité commandée est obligatoire.',
            'lignes.*.quantite.min' => 'La quantité commandée doit être supérieure à zéro.',
            'lignes.*.prix_unitaire_ht.required' => 'Le prix d’achat est obligatoire.',
            'lignes.*.prix_unitaire_ht.min' => 'Le prix d’achat ne peut pas être négatif.',
        ];
    }
}
