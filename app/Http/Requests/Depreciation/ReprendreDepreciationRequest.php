<?php

namespace App\Http\Requests\Depreciation;

use Illuminate\Foundation\Http\FormRequest;

class ReprendreDepreciationRequest extends FormRequest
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
            'date_constat' => ['nullable', 'date'],
            'observation' => ['nullable', 'string', 'max:2000'],
            'lignes' => ['nullable', 'array'],
            'lignes.*.ligne_id' => ['required', 'integer'],
            'lignes.*.montant' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lignes.*.montant.min' => 'Le montant repris ne peut pas être négatif.',
        ];
    }
}
