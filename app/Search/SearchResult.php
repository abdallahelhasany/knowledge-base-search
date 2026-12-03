<?php

namespace App\Search;

use App\Models\Article;
use App\Models\Passage;

final class SearchResult
{
    /** @param  list<string>  $matchedIn  any of title, tags, body */
    public function __construct(
        public readonly Article $article,
        public readonly float $score,
        public readonly string $titleHtml,
        public readonly string $snippetHtml,
        public readonly ?Passage $passage,
        public readonly array $matchedIn,
        public readonly ?string $url = null,
    ) {}

    public function withUrl(string $url): self
    {
        return new self($this->article, $this->score, $this->titleHtml, $this->snippetHtml, $this->passage, $this->matchedIn, $url);
    }

    /** The anchor of the cited passage inside the article page. */
    public function citationAnchor(): ?string
    {
        return $this->passage?->anchor;
    }
}
