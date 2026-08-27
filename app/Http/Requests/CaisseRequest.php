<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaisseRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $caisseId = null;
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $caisseId = $this->route('caisse');
        }

        return [
            'agence_id' => ['required', 'exists:agences,id'],
            'caissier_id' => ['nullable', 'exists:caissiers,id'],
            'nom_caisse' => ['required', 'string', 'max:255'],
            'solde_initial' => ['nullable', 'numeric', 'min:0'],
            'solde_actuel' => ['nullable', 'numeric'],
            'statut' => ['required', Rule::in(['active', 'inactive', 'maintenance'])],
            'type' => ['required', Rule::in(['principale', 'secondaire', 'mobile'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'limite_journaliere' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'agence_id.required' => 'L\'agence est obligatoire.',
            'agence_id.exists' => 'L\'agence sélectionnée n\'existe pas.',
            'caissier_id.exists' => 'Le caissier sélectionné n\'existe pas.',
            'nom_caisse.required' => 'Le nom de la caisse est obligatoire.',
            'nom_caisse.max' => 'Le nom de la caisse ne doit pas dépasser 255 caractères.',
            'solde_initial.numeric' => 'Le solde initial doit être un nombre.',
            'solde_initial.min' => 'Le solde initial ne peut pas être négatif.',
            'solde_actuel.numeric' => 'Le solde actuel doit être un nombre.',
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in' => 'Le statut doit être active, inactive ou maintenance.',
            'type.required' => 'Le type de caisse est obligatoire.',
            'type.in' => 'Le type doit être principale, secondaire ou mobile.',
            'limite_journaliere.numeric' => 'La limite journalière doit être un nombre.',
            'limite_journaliere.min' => 'La limite journalière ne peut pas être négative.',
        ];
    }
}
