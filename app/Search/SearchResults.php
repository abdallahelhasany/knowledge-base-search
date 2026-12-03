<?php

namespace App\Search;

final class SearchResults
{
    /**
     * @param  list<SearchResult>  $results
     * @param  array{categories: list<array>, tags: list<array>, authors: list<array>}  $facets
     */
    public function __construct(
        public readonly ParsedQuery $query,
        public readonly SearchFilters $filters,
        public readonly array $results,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
        public readonly array $facets,
        public readonly ?int $searchId = null,
        public readonly bool $browse = false,
    ) {}

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function isZeroResult(): bool
    {
        return $this->total === 0;
    }
}
