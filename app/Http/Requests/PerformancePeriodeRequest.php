<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PerformancePeriodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prépare la période personnalisée lorsque des dates sont fournies sans clé de période.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('periode') && $this->filled('date_debut') && $this->filled('date_fin')) {
            $this->merge(['periode' => 'personnalise']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'periode' => ['sometimes', 'string', 'in:mois,trimestre,annee,personnalise'],
            'date_debut' => ['required_if:periode,personnalise', 'nullable', 'date'],
            'date_fin' => ['required_if:periode,personnalise', 'nullable', 'date', 'after_or_equal:date_debut'],
            'tri' => ['sometimes', 'string', 'in:realisation,ca_total,commission_totale,total_ventes,factures_soldees,nom'],
            'ordre' => ['sometimes', 'string', 'in:asc,desc'],
            'limite' => ['sometimes', 'integer', 'min:1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.in' => 'La période sélectionnée est invalide.',
            'date_debut.required_if' => 'La date de début est obligatoire pour une période personnalisée.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'date_fin.required_if' => 'La date de fin est obligatoire pour une période personnalisée.',
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'tri.in' => 'Le critère de tri est invalide.',
            'ordre.in' => 'Le sens du tri est invalide.',
            'limite.integer' => 'La limite doit être un nombre entier.',
            'limite.min' => 'La limite doit être au moins 1.',
            'limite.max' => 'La limite ne peut pas dépasser 200.',
        ];
    }
}
