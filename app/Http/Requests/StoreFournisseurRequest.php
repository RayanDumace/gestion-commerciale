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
            'code_fournisseur' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('fournisseurs', 'code_fournisseur')->ignore($fournisseur?->id),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'raison_sociale' => ['nullable', 'string', 'max:255'],
            'abrege' => ['nullable', 'string', 'max:100'],
            'sigle' => ['nullable', 'string', 'max:50'],
            'forme_juridique' => ['nullable', 'string', 'max:50'],
            'secteur_activite' => ['nullable', 'string', 'max:150'],
            'date_creation_entreprise' => ['nullable', 'date'],
            'categorie_fournisseur' => ['nullable', 'string', 'max:50'],
            'contact_nom' => ['nullable', 'string', 'max:255'],
            'contact_fonction' => ['nullable', 'string', 'max:100'],
            'contact_2_nom' => ['nullable', 'string', 'max:255'],
            'contact_2_tel' => ['nullable', 'string', 'max:20'],
            'contact_2_email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'telephone_2' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'fax' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'site_web' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'adresse_facturation' => ['nullable', 'string'],
            'ville_id' => ['nullable', 'integer', 'exists:villes,id'],
            'pays' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'departement' => ['nullable', 'string', 'max:100'],
            'quartier' => ['nullable', 'string', 'max:150'],
            'rue' => ['nullable', 'string', 'max:255'],
            'code_postal' => ['nullable', 'string', 'max:20'],
            'nui' => ['nullable', 'string', 'max:100'],
            'numero_contribuable' => ['nullable', 'string', 'max:50'],
            'siret' => ['nullable', 'string', 'max:30'],
            'rcc' => ['nullable', 'string', 'max:100'],
            'bp' => ['nullable', 'string', 'max:100'],
            'compte_collectif' => ['nullable', 'string', 'max:20'],
            'compte_collectif_libelle' => ['nullable', 'string', 'max:255'],
            'compte_auxiliaire' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('fournisseurs', 'compte_auxiliaire')->ignore($this->route('fournisseur')),
            ],
            'mode_paiement' => ['nullable', 'string', 'max:50'],
            'conditions_paiement' => ['nullable', 'string', 'max:255'],
            'delai_echeance' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'escompte_paiement' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penalite_retard' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'banque' => ['nullable', 'string', 'max:100'],
            'rib' => ['nullable', 'string', 'max:50'],
            'iban' => ['nullable', 'string', 'max:50'],
            'numero_compte_bancaire' => ['nullable', 'string', 'max:50'],
            'plafond_credit' => ['nullable', 'numeric', 'min:0'],
            'statut_credit' => ['nullable', Rule::in(['autorise', 'limite', 'bloque'])],
            'blocage_automatique' => ['nullable', 'boolean'],
            'minimum_commande' => ['nullable', 'numeric', 'min:0'],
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
            'contact_2_email.email' => 'L’adresse e-mail du second contact est invalide.',
            'ville_id.exists' => 'La ville sélectionnée est introuvable.',
            'agence_id.exists' => 'L’agence sélectionnée est introuvable.',
            'code.unique' => 'Ce code fournisseur existe déjà.',
            'code_fournisseur.unique' => 'Ce code fournisseur existe déjà.',
        ];
    }
}
