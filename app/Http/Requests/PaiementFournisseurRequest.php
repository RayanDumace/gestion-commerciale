<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaiementFournisseurRequest extends FormRequest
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
            'montant' => ['required', 'numeric', 'min:0.01'],
            'caisse_id' => ['required', 'integer', 'exists:caisses,id'],
            'type' => ['nullable', Rule::in(['avance', 'comptant', 'acompte', 'solde'])],
            'mode_paiement' => ['nullable', Rule::in(['espece', 'cheque', 'virement', 'mobile', 'carte'])],
            'reference' => ['nullable', 'string', 'max:255'],
            'date_paiement' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'montant.required' => 'Saisissez le montant du paiement.',
            'montant.min' => 'Le montant du paiement doit être supérieur à zéro.',
            'caisse_id.required' => 'Sélectionnez la caisse à débiter.',
            'caisse_id.exists' => 'La caisse sélectionnée est introuvable.',
        ];
    }
}
