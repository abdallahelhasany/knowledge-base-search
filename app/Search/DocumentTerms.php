<?php

namespace App\Search;

final class DocumentTerms
{
    /**
     * @param  array<string, int>  $titleTf
     * @param  array<string, int>  $tagTf
     * @param  array<string, int>  $bodyTf
     */
    public function __construct(
        public readonly array $titleTf = [],
        public readonly array $tagTf = [],
        public readonly array $bodyTf = [],
        public readonly int $bodyLength = 0,
    ) {}
}
