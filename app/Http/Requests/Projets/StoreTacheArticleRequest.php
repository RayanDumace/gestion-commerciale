<?php

namespace App\Http\Requests\Projets;

use Illuminate\Foundation\Http\FormRequest;

class StoreTacheArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'articles' => ['required', 'array', 'min:1'],
            'articles.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'articles.*.quantite_prevue' => ['required', 'numeric', 'min:0'],
            'articles.*.retourner_en_fin' => ['nullable', 'boolean'],
            'articles.*.unite' => ['nullable', 'string', 'max:32'],
            'articles.*.notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'articles.required' => 'Ajoutez au moins un article à la tâche.',
            'articles.*.article_id.required' => 'Chaque ligne doit référencer un article.',
            'articles.*.quantite_prevue.required' => 'La quantité prévue est obligatoire.',
        ];
    }
}
