<?php

namespace App\Http\Requests;

use App\Search\SearchFilters;
use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:100', 'exists:categories,slug'],
            'tag' => ['nullable', 'string', 'max:80', 'exists:tags,slug'],
            'author' => ['nullable', 'integer', 'exists:users,id'],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function queryText(): string
    {
        return trim((string) $this->validated('q', ''));
    }

    public function filters(): SearchFilters
    {
        return new SearchFilters(
            $this->validated('category') ?: null,
            $this->validated('tag') ?: null,
            $this->validated('author') ? (int) $this->validated('author') : null,
        );
    }

    public function pageNumber(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }
}
