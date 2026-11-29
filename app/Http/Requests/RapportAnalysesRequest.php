<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RapportAnalysesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $identifiant = ['sometimes', 'nullable', 'max:64', 'regex:/^[0-9A-Za-z_-]+$/'];

        return [
            'date_debut' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'date_fin' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'agence_uuid' => $identifiant,
            'agence_id' => $identifiant,
            'entrepot_uuid' => $identifiant,
            'entrepot_id' => $identifiant,
            'article_uuid' => $identifiant,
            'article_id' => $identifiant,
            'produit_uuid' => $identifiant,
            'produit_id' => $identifiant,
            'caisse_uuid' => $identifiant,
            'caisse_id' => $identifiant,
            'caissier_uuid' => $identifiant,
            'caissier_id' => $identifiant,
            'client_uuid' => $identifiant,
            'client_id' => $identifiant,
            'vendeur_uuid' => $identifiant,
            'vendeur_id' => $identifiant,
            'commercial_uuid' => $identifiant,
            'commercial_id' => $identifiant,
            'categorie_uuid' => $identifiant,
            'categorie_id' => $identifiant,
            'ordre_production_uuid' => $identifiant,
            'ordre_production_id' => $identifiant,
            'statut' => ['sometimes', 'nullable', 'string', 'max:100'],
            'type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'type_mouvement' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_debut.date_format' => 'La date de début doit être au format AAAA-MM-JJ.',
            'date_fin.date_format' => 'La date de fin doit être au format AAAA-MM-JJ.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filtres(): array
    {
        return array_filter($this->validated(), fn ($valeur): bool => $valeur !== null && $valeur !== '');
    }
}
