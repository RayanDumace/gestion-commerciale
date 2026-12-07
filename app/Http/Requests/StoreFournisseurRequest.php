<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFournisseurRequest extends FormRequest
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
        $fournisseur = $this->route('fournisseur');

        return [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('fournisseurs', 'code')->ignore($fournisseur?->id)],
            'nom' => ['required', 'string', 'max:255'],
            'abrege' => ['nullable', 'string', 'max:100'],
            'contact_nom' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville_id' => ['nullable', 'integer', 'exists:villes,id'],
            'nui' => ['nullable', 'string', 'max:100'],
            'rcc' => ['nullable', 'string', 'max:100'],
            'bp' => ['nullable', 'string', 'max:100'],
            'conditions_paiement' => ['nullable', 'string', 'max:255'],
            'delai_echeance' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'plafond_credit' => ['nullable', 'numeric', 'min:0'],
            'statut' => ['nullable', Rule::in(['actif', 'inactif'])],
            'notes' => ['nullable', 'string'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du fournisseur est obligatoire.',
            'email.email' => 'L’adresse e-mail du fournisseur est invalide.',
            'ville_id.exists' => 'La ville sélectionnée est introuvable.',
            'agence_id.exists' => 'L’agence sélectionnée est introuvable.',
        ];
    }
}
