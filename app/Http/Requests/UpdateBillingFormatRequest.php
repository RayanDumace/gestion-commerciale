<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillingFormatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $billingFormat = $this->route('billing_format');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('billing_formats', 'code')->ignore($billingFormat)],
            'paper_width_mm' => ['required', 'integer', 'min:1', 'max:500'],
            'paper_height_mm' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'margin_top' => ['required', 'integer', 'min:0', 'max:50'],
            'margin_bottom' => ['required', 'integer', 'min:0', 'max:50'],
            'margin_left' => ['required', 'integer', 'min:0', 'max:50'],
            'margin_right' => ['required', 'integer', 'min:0', 'max:50'],
            'font_size' => ['required', 'integer', 'min:6', 'max:24'],
            'show_table_border' => ['boolean'],
            'type' => ['required', Rule::in(['page', 'ticket'])],
            'template_type' => ['required', Rule::in(['modular', 'full'])],
            'header_template' => ['nullable', 'string', 'max:50'],
            'footer_template' => ['nullable', 'string', 'max:50'],
            'body_template' => ['nullable', 'string', 'max:50'],
            'is_default' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du format est obligatoire.',
            'code.required' => 'Le code du format est obligatoire.',
            'code.unique' => 'Ce code est déjà utilisé par un autre format.',
            'paper_width_mm.required' => 'La largeur du papier est obligatoire.',
            'type.in' => 'Le type doit être "page" ou "ticket".',
            'template_type.in' => 'Le type de modèle doit être "modular" ou "full".',
        ];
    }
}
