<?php

namespace App\Search;

final class SearchFilters
{
    public function __construct(
        public readonly ?string $category = null,
        public readonly ?string $tag = null,
        public readonly ?int $author = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->category === null && $this->tag === null && $this->author === null;
    }

    /** @return array<string, string|int> */
    public function toArray(): array
    {
        return array_filter([
            'category' => $this->category,
            'tag' => $this->tag,
            'author' => $this->author,
        ], fn ($v) => $v !== null);
    }
}
