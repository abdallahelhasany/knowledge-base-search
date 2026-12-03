<?php

namespace App\Search;

final class PhraseMatcher
{
    public function __construct(private readonly Analyzer $analyzer) {}

    /**
     * True when the phrase words appear consecutively, in order, in the text.
     * Stop words take part, so "refund window" does not match "refund the window".
     *
     * @param  list<string>  $phrase  stemmed word sequence
     */
    public function contains(string $text, array $phrase): bool
    {
        $needle = count($phrase);
        if ($needle === 0) {
            return false;
        }

        $sequence = $this->analyzer->sequence($text);
        $max = count($sequence) - $needle;

        for ($i = 0; $i <= $max; $i++) {
            if (array_slice($sequence, $i, $needle) === $phrase) {
                return true;
            }
        }

        return false;
    }
}
