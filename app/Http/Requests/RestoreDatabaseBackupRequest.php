<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestoreDatabaseBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('skip_existing')) {
            return;
        }

        $value = filter_var($this->input('skip_existing'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($value !== null) {
            $this->merge(['skip_existing' => $value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxFileSize = config('import.max_file_size_kb', 10_240);

        return [
            'upload_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/', 'required_without:file'],
            'file' => ['nullable', 'file', 'mimes:json,txt,zip', 'max:'.$maxFileSize, 'required_without:upload_id'],
            'only_tables' => ['sometimes', 'nullable', 'array'],
            'only_tables.*' => ['string', 'max:160', 'regex:/^[A-Za-z0-9_]+$/'],
            'skip_existing' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Veuillez sélectionner un fichier de sauvegarde.',
            'file.file' => 'Le fichier de sauvegarde est invalide.',
            'file.mimes' => 'Le fichier de sauvegarde doit être au format JSON ou ZIP.',
            'file.max' => 'Le fichier de sauvegarde est trop volumineux.',
            'only_tables.array' => 'La sélection des tables doit être une liste.',
            'only_tables.*.regex' => 'Chaque table sélectionnée doit être un nom valide.',
            'skip_existing.boolean' => 'L\'option d\'ignorance des données existantes doit être vraie ou fausse.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function selectedTables(): array
    {
        return collect($this->validated('only_tables', []))
            ->filter(fn (mixed $table): bool => is_string($table))
            ->values()
            ->all();
    }
}
