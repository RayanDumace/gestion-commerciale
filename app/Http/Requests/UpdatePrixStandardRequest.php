<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrixStandardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'prix_standard' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prix_standard.required' => 'Le coût standard est obligatoire.',
            'prix_standard.numeric' => 'Le coût standard doit être un montant valide.',
            'prix_standard.min' => 'Le coût standard ne peut pas être négatif.',
        ];
    }
}
