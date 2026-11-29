<?php

namespace App\Http\Requests;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UpdateConditionnementRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $conditionnement = $this->route('conditionnement');
        $conditionnementId = is_object($conditionnement) ? $conditionnement->getKey() : $conditionnement;

        return [
            'conditionnement' => [
                'required',
                'string',
                'max:191',
                Rule::unique('conditionnements', 'conditionnement')->ignore($conditionnement),
            ],
            'multiplicateur' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'libelle' => ['required', 'string', 'max:191'],
            'sous_conditionnement_id' => [
                'nullable',
                'integer',
                'exists:conditionnements,id',
                Rule::notIn(array_filter([$conditionnementId])),
            ],
            'sous_conditionnement_uuid' => [
                'nullable',
                ...(Schema::hasColumn('conditionnements', 'uuid')
                    ? ['exists:conditionnements,uuid', Rule::notIn(array_filter([UuidForeignKeyResolver::routeIdentifier($conditionnement)]))]
                    : []),
            ],
            'description' => ['nullable', 'string'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'conditionnement.required' => 'Le nom du conditionnement est obligatoire.',
            'conditionnement.unique' => 'Ce conditionnement existe déjà.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'multiplicateur.required' => 'Le multiplicateur est obligatoire.',
            'multiplicateur.min' => 'Le multiplicateur doit être supérieur ou égal à 1.',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'sous_conditionnement' => 'conditionnements',
            ]);
            $this->merge($data);
        }

        return $data;
    }
}
