<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceptionAchatRequest extends FormRequest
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
            'entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'date_reception' => ['nullable', 'date'],
            'numero_facture_fournisseur' => ['nullable', 'string', 'max:255'],
            'commentaire' => ['nullable', 'string'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.ligne_id' => ['required', 'integer', 'exists:lignes_ordre_achat,id'],
            'lignes.*.quantite_recue' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.quantite_endommagee' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lignes.required' => 'Ajoutez au moins une ligne de réception.',
            'lignes.*.ligne_id.required' => 'La ligne de commande est introuvable.',
            'lignes.*.ligne_id.exists' => 'La ligne de commande est introuvable.',
            'lignes.*.quantite_recue.min' => 'La quantité reçue ne peut pas être négative.',
            'lignes.*.quantite_endommagee.min' => 'La quantité endommagée ne peut pas être négative.',
        ];
    }
}
