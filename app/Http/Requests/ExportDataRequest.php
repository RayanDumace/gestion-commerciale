<?php

namespace App\Http\Requests;

use App\Services\TableExportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportDataRequest extends FormRequest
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
        /** @var TableExportService $tableExportService */
        $tableExportService = app(TableExportService::class);

        $tables = $tableExportService->listTables();
        $formats = collect($tableExportService->listFormats())->pluck('value')->all();

        return [
            'table' => ['required', 'string', Rule::in($tables)],
            'format' => ['required', 'string', Rule::in($formats)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'table.required' => 'Veuillez sélectionner une table à exporter.',
            'table.string' => 'Le nom de la table doit être une chaîne de caractères.',
            'table.in' => 'La table sélectionnée est invalide.',
            'format.required' => 'Veuillez sélectionner un format d’export.',
            'format.string' => 'Le format d’export doit être une chaîne de caractères.',
            'format.in' => 'Le format sélectionné est invalide.',
        ];
    }
}

