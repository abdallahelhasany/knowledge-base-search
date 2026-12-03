<?php

namespace App\Search;

final class CorpusStats
{
    /** @param  array<string, int>  $documentFrequency  term => number of articles containing it */
    public function __construct(
        public readonly int $documentCount,
        public readonly float $averageBodyLength,
        public readonly array $documentFrequency,
    ) {}
}
