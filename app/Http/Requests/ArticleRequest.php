<?php

namespace App\Http\Requests;

use App\Models\Article;
use App\Search\ArticleParser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article instanceof Article
            ? $this->user()->can('update', $article)
            : $this->user()->can('create', Article::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:4', 'max:180'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'status' => ['required', 'in:draft,published'],
            'body' => ['required', 'string', 'min:40', 'max:60000'],
            'tags' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('body')) {
                    return;
                }
                if (app(ArticleParser::class)->parse((string) $this->input('body')) === []) {
                    $validator->errors()->add('body', 'The body has no readable paragraphs.');
                }
                $tags = array_filter(array_map('trim', explode(',', (string) $this->input('tags'))));
                if (count($tags) > 8) {
                    $validator->errors()->add('tags', 'Use at most 8 tags.');
                }
            },
        ];
    }
}
