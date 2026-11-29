<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MouvementCaisseRequest extends FormRequest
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
        $rules = [
            'caisse_id' => ['required_without:caisse_uuid', 'nullable', 'exists:caisses,id'],
            'caisse_uuid' => ['required_without:caisse_id', 'nullable', 'exists:caisses,uuid'],
            'type_mouvement' => ['required', Rule::in(['entree', 'sortie', 'transfert'])],
            'montant' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:1000'],
            'caissier_id' => ['required_without:caissier_uuid', 'nullable', 'exists:caissiers,id'],
            'caissier_uuid' => ['required_without:caissier_id', 'nullable', 'exists:caissiers,uuid'],
            'date_operation' => ['required', 'date'],
            'statut' => ['nullable', Rule::in(['en_attente', 'valide', 'annule'])],
            'motif' => ['nullable', 'string', 'max:500'],
        ];

        // Si c'est un transfert, la caisse de destination est obligatoire
        if ($this->type_mouvement === 'transfert') {
            $rules['caisse_destination_id'] = ['required_without:caisse_destination_uuid', 'nullable', 'exists:caisses,id', 'different:caisse_id'];
            $rules['caisse_destination_uuid'] = ['required_without:caisse_destination_id', 'nullable', 'exists:caisses,uuid'];
        }

        return $rules;
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'caisse_id.required' => 'La caisse est obligatoire.',
            'caisse_id.exists' => 'La caisse sélectionnée n\'existe pas.',
            'type_mouvement.required' => 'Le type de mouvement est obligatoire.',
            'type_mouvement.in' => 'Le type de mouvement doit être entrée, sortie ou transfert.',
            'montant.required' => 'Le montant est obligatoire.',
            'montant.numeric' => 'Le montant doit être un nombre.',
            'montant.min' => 'Le montant doit être supérieur à 0.',
            'caissier_id.required' => 'Le caissier est obligatoire.',
            'caissier_id.exists' => 'Le caissier sélectionné n\'existe pas.',
            'date_operation.required' => 'La date d\'opération est obligatoire.',
            'date_operation.date' => 'La date d\'opération doit être une date valide.',
            'caisse_destination_id.required' => 'La caisse de destination est obligatoire pour un transfert.',
            'caisse_destination_id.exists' => 'La caisse de destination sélectionnée n\'existe pas.',
            'caisse_destination_id.different' => 'La caisse de destination doit être différente de la caisse source.',
            'statut.in' => 'Le statut doit être en_attente, valide ou annule.',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'caisse' => 'caisses',
                'caissier' => 'caissiers',
                'caisse_destination' => 'caisses',
            ]);
            $this->merge($data);
        }

        return $data;
    }
}
