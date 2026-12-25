<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutreTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('autre_tier')?->id ?? $this->route('autreTier')?->id;

        return [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('autre_tiers', 'code')->ignore($id)],
            'nom' => ['required', 'string', 'max:255'],
            'type_tier' => ['nullable', 'string', 'max:50'],
            'compte_general' => ['nullable', 'string', 'max:20'],
            'compte_auxiliaire' => ['nullable', 'string', 'max:20'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'actif' => ['nullable', 'boolean'],
        ];
    }
}
