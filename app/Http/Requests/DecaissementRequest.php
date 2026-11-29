<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecaissementRequest extends FormRequest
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
        return [
            'caisse_id' => ['required_without:caisse_uuid', 'nullable', 'exists:caisses,id'],
            'caisse_uuid' => ['required_without:caisse_id', 'nullable', 'exists:caisses,uuid'],
            'montant' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:1000'],
            'caissier_id' => ['required_without:caissier_uuid', 'nullable', 'exists:caissiers,id'],
            'caissier_uuid' => ['required_without:caissier_id', 'nullable', 'exists:caissiers,uuid'],
            'date_operation' => ['required', 'date'],
            'document' => ['nullable', 'string', 'max:255'],
            'motif' => ['required', 'string', 'max:500'],
            'statut' => ['nullable', 'in:en_attente,valide,annule'],
            'type_mouvement' => ['required', 'in:decaissement'],
        ];
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'caisse_id.required' => 'La caisse est obligatoire.',
            'caisse_id.exists' => 'La caisse sélectionnée n\'existe pas.',
            'montant.required' => 'Le montant du décaissement est obligatoire.',
            'montant.numeric' => 'Le montant doit être un nombre.',
            'montant.min' => 'Le montant doit être supérieur à 0.',
            'description.required' => 'La description du décaissement est obligatoire.',
            'caissier_id.required' => 'Le caissier est obligatoire.',
            'caissier_id.exists' => 'Le caissier sélectionné n\'existe pas.',
            'date_operation.required' => 'La date d\'opération est obligatoire.',
            'date_operation.date' => 'La date d\'opération doit être une date valide.',
            'document.string' => 'Le document doit être une chaîne de caractères.',
            'document.max' => 'Le document ne peut pas dépasser 255 caractères.',
            'motif.required' => 'Le motif du décaissement est obligatoire.',
            'motif.max' => 'Le motif ne peut pas dépasser 500 caractères.',
        ];
    }

    /**
     * Préparer les données pour la validation
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'type_mouvement' => 'decaissement',
        ]);
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'caisse' => 'caisses',
                'caissier' => 'caissiers',
            ]);
            $this->merge($data);
        }

        return $data;
    }
}
