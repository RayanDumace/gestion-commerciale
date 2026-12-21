<?php

namespace App\Http\Requests\Depreciation;

use Illuminate\Foundation\Http\FormRequest;

class StoreDepreciationRequest extends FormRequest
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
            'entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'date_constat' => ['required', 'date'],
            'type_depreciation_id' => ['nullable', 'integer', 'exists:types_depreciations,id'],
            'observation' => ['nullable', 'string', 'max:2000'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'lignes.*.quantite' => ['required', 'numeric', 'gt:0'],
            'lignes.*.taux' => ['nullable', 'numeric', 'between:0,100'],
            'lignes.*.montant' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entrepot_id.required' => "L'agence du constat est obligatoire.",
            'entrepot_id.exists' => "L'agence sélectionnée est introuvable.",
            'date_constat.required' => 'La date du constat est obligatoire.',
            'lignes.required' => 'Ajoutez au moins un article à déprécier.',
            'lignes.min' => 'Ajoutez au moins un article à déprécier.',
            'lignes.*.quantite.gt' => 'La quantité à déprécier doit être supérieure à zéro.',
            'lignes.*.taux.between' => 'Le taux doit être compris entre 0 et 100 %.',
            'lignes.*.montant.min' => 'Le montant déprécié ne peut pas être négatif.',
        ];
    }
}
