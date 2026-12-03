<?php

namespace App\Search;

final class IndexedDocument
{
    /**
     * @param  list<ParsedPassage>  $passages
     * @param  array<string, array{title_tf: int, tag_tf: int, body_tf: int}>  $terms
     */
    public function __construct(
        public readonly array $passages,
        public readonly array $terms,
        public readonly int $bodyLength,
    ) {}
}
