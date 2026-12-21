<?php

namespace App\Http\Requests\Depreciation;

use App\Models\TypeDepreciation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TypeDepreciationRequest extends FormRequest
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
        /** @var TypeDepreciation|string|int|null $type */
        $type = $this->route('type');
        $typeId = $type instanceof TypeDepreciation ? $type->id : $type;

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('types_depreciations', 'code')->ignore($typeId),
            ],
            'libelle' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'taux_defaut' => ['required', 'numeric', 'between:0,100'],
            'compte_charge' => ['nullable', 'string', 'max:20'],
            'compte_provision' => ['nullable', 'string', 'max:20'],
            'compte_reprise' => ['nullable', 'string', 'max:20'],
            'actif' => ['sometimes', 'boolean'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Le code du type de dépréciation est obligatoire.',
            'code.regex' => 'Le code doit être en majuscules, sans espaces ni accents.',
            'code.unique' => 'Ce code est déjà utilisé par un autre type de dépréciation.',
            'libelle.required' => 'Le libellé du type de dépréciation est obligatoire.',
            'taux_defaut.between' => 'Le taux par défaut doit être compris entre 0 et 100 %.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge([
                'code' => strtoupper(str_replace(' ', '_', (string) $this->input('code'))),
            ]);
        }
    }
}
