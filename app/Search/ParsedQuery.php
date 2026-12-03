<?php

namespace App\Search;

final class ParsedQuery
{
    /**
     * @param  list<string>  $terms  stemmed free terms (stop words removed)
     * @param  list<list<string>>  $phrases  each phrase as its stemmed word sequence, stop words kept
     * @param  list<string>  $phraseTexts  the phrases as typed, for display
     */
    public function __construct(
        public readonly string $raw,
        public readonly array $terms,
        public readonly array $phrases,
        public readonly array $phraseTexts,
        public readonly array $requiredTerms,
    ) {}

    public function isEmpty(): bool
    {
        return $this->requiredTerms === [] && $this->phrases === [];
    }

    public function normalized(): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $this->raw) ?? $this->raw));
    }

    /** Every stem worth highlighting: free terms and the words of every phrase. */
    public function highlightStems(): array
    {
        $stems = $this->terms;
        foreach ($this->phrases as $phrase) {
            array_push($stems, ...$phrase);
        }

        return array_values(array_unique($stems));
    }
}
