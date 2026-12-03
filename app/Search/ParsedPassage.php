<?php

namespace App\Search;

final class ParsedPassage
{
    public function __construct(
        public readonly int $position,
        public readonly string $sectionAnchor,
        public readonly string $sectionHeading,
        public readonly int $sectionLevel,
        public readonly string $anchor,
        public readonly string $kind,
        public readonly string $text,
    ) {}
}
