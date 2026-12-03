<?php

namespace App\Search;

/** Wraps words whose stem is in the set in <mark>, escaping everything else. */
final class Highlighter
{
    public function __construct(private readonly Analyzer $analyzer) {}

    /** @param  list<string>  $stems */
    public function highlight(string $text, array $stems): string
    {
        $set = array_flip($stems);
        $html = '';
        $cursor = 0;

        foreach ($this->analyzer->tokenize($text) as $token) {
            if (! isset($set[$token['stem']]) || ! $this->analyzer->isIndexable($token['raw'])) {
                continue;
            }

            $html .= e(substr($text, $cursor, $token['start'] - $cursor));
            $html .= '<mark>'.e($token['raw']).'</mark>';
            $cursor = $token['start'] + $token['length'];
        }

        return $html.e(substr($text, $cursor));
    }
}
