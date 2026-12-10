<?php

namespace App\Http\Requests\Inventaire;

use Illuminate\Foundation\Http\FormRequest;

class ImporterInventaireRequest extends FormRequest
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
            'date_inventaire' => ['required', 'date'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'fichier' => ['nullable', 'string', 'max:255'],
            'create_missing_articles' => ['nullable', 'boolean'],
            'mapping' => ['required', 'array'],
            'mapping.code' => ['required', 'string'],
            'mapping.designation' => ['nullable', 'string'],
            'mapping.stock_theorique' => ['required', 'string'],
            'mapping.stock_reel' => ['required', 'string'],
            'mapping.agence' => ['nullable', 'string'],
            'mapping.date_inventaire' => ['nullable', 'string'],
            'rows' => ['required', 'array', 'min:1', 'max:20000'],
            'rows.*' => ['array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entrepot_id.required' => "L'agence par défaut de l'import est obligatoire.",
            'entrepot_id.exists' => "L'agence sélectionnée est introuvable.",
            'date_inventaire.required' => "La date par défaut de l'import est obligatoire.",
            'date_inventaire.date' => "La date par défaut de l'import est invalide.",
            'mapping.required' => 'Le mappage des colonnes est obligatoire.',
            'mapping.code.required' => 'La colonne « code article » doit être mappée.',
            'mapping.stock_theorique.required' => 'La colonne « stock théorique » doit être mappée.',
            'mapping.stock_reel.required' => 'La colonne « stock réel » doit être mappée.',
            'rows.required' => 'Le fichier ne contient aucune ligne à importer.',
            'rows.min' => 'Le fichier ne contient aucune ligne à importer.',
            'rows.max' => 'Le fichier contient trop de lignes (20 000 maximum).',
        ];
    }
}
