<?php

namespace App\Search;

/**
 * Turns "refund window" "credit card" into free terms plus exact phrases.
 * All free terms and all phrases must match (AND semantics).
 */
final class QueryParser
{
    public function __construct(private readonly Analyzer $analyzer) {}

    public function parse(string $raw): ParsedQuery
    {
        $phrases = [];
        $phraseTexts = [];
        $phraseTerms = [];

        $rest = preg_replace_callback('/["“]([^"”]+)["”]/u', function (array $m) use (&$phrases, &$phraseTexts, &$phraseTerms) {
            $sequence = $this->analyzer->sequence($m[1]);
            if ($sequence !== []) {
                $phrases[] = $sequence;
                $phraseTexts[] = trim($m[1]);
                array_push($phraseTerms, ...$this->analyzer->terms($m[1]));
            }

            return ' ';
        }, $raw) ?? $raw;

        $terms = array_values(array_unique($this->analyzer->terms($rest)));

        $required = array_values(array_unique([...$terms, ...$phraseTerms]));

        return new ParsedQuery($raw, $terms, $phrases, $phraseTexts, $required);
    }
}
