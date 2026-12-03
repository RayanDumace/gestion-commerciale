<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDatabaseBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tables' => ['sometimes', 'nullable', 'array'],
            'tables.*' => ['string', 'max:160', 'regex:/^[A-Za-z0-9_]+$/'],
            'format' => ['sometimes', 'nullable', 'string', 'in:json,csv'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tables.array' => 'La sélection des tables doit être une liste.',
            'tables.*.string' => 'Chaque table sélectionnée doit être un nom valide.',
            'tables.*.regex' => 'Chaque table sélectionnée doit être un nom valide.',
            'format.in' => 'Le format de sauvegarde doit être JSON ou CSV.',
        ];
    }

    public function selectedFormat(): string
    {
        return $this->validated('format') === 'csv' ? 'csv' : 'json';
    }

    /**
     * @return array<int, string>
     */
    public function selectedTables(): array
    {
        return collect($this->validated('tables', []))
            ->filter(fn (mixed $table): bool => is_string($table))
            ->values()
            ->all();
    }
}
