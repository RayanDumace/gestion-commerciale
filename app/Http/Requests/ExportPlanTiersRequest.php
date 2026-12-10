<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExportPlanTiersRequest extends FormRequest
{
    /**
     * Déterminer si l'utilisateur est autorisé à effectuer cette requête.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Règles de validation communes aux exports du plan tiers.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'recherche' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'nom' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
            'categorie' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', 'string', 'max:50'],
            'ville_id' => ['nullable', 'integer'],
            'date_creation' => ['nullable', 'date'],
            'tva' => ['nullable'],
            'precompte' => ['nullable'],
            'mode' => ['nullable', 'in:liste,auxiliaire'],
            'inclure_inactifs' => ['nullable', 'boolean'],
            'inclure_solde_zero' => ['nullable', 'boolean'],
            'avec_soldes' => ['nullable', 'boolean'],
            'ventilation' => ['nullable', 'boolean'],
        ];
    }
}
