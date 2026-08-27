<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaissierRequest extends FormRequest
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
        // Récupérer l'ID du caissier pour la validation unique lors de la mise à jour
        $caissierId = null;
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $caissierId = $this->route('caissier');
        }

        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('caissiers', 'email')->ignore($caissierId)
            ],
            'telephone' => ['nullable', 'string', 'max:20'],
            'matricule' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('caissiers', 'matricule')->ignore($caissierId)
            ],
            'agence_id' => ['required', 'exists:agences,id'],
            'statut' => ['required', Rule::in(['actif', 'inactif', 'suspendu'])],
            'role' => ['required', Rule::in(['caissier', 'superviseur', 'chef_caisse'])],
            'limite_journaliere' => ['nullable', 'numeric', 'min:0'],
            'date_affectation' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'email.email' => 'L\'adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'matricule.unique' => 'Ce matricule est déjà utilisé.',
            'agence_id.required' => 'L\'agence est obligatoire.',
            'agence_id.exists' => 'L\'agence sélectionnée n\'existe pas.',
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in' => 'Le statut doit être actif, inactif ou suspendu.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.in' => 'Le rôle doit être caissier, superviseur ou chef_caisse.',
            'limite_journaliere.numeric' => 'La limite journalière doit être un nombre.',
            'limite_journaliere.min' => 'La limite journalière ne peut pas être négative.',
            'date_affectation.required' => 'La date d\'affectation est obligatoire.',
            'date_affectation.date' => 'La date d\'affectation doit être une date valide.',
        ];
    }
}
