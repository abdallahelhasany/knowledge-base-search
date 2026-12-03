<?php

namespace App\Search;

/**
 * Builds a highlighted excerpt of a passage: the sentence that matches the
 * most query terms, padded with neighbouring sentences up to the length
 * limit. A window never starts or ends in the middle of a word.
 */
final class SnippetBuilder
{
    public function __construct(
        private readonly Analyzer $analyzer,
        private readonly Highlighter $highlighter,
    ) {}

    /** @param  list<string>  $stems */
    public function build(string $text, array $stems, int $maxLength = 260): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return '';
        }

        $sentences = $this->sentences($text);
        $best = $this->bestSentence($sentences, $stems);

        $from = $to = $best;
        $length = $sentences[$best]['length'];

        // Pad with the sentence after, then before, while it still fits.
        while (true) {
            $grew = false;
            if ($to + 1 < count($sentences) && $length + $sentences[$to + 1]['length'] + 1 <= $maxLength) {
                $to++;
                $length += $sentences[$to]['length'] + 1;
                $grew = true;
            }
            if ($from > 0 && $length + $sentences[$from - 1]['length'] + 1 <= $maxLength) {
                $from--;
                $length += $sentences[$from]['length'] + 1;
                $grew = true;
            }
            if (! $grew) {
                break;
            }
        }

        $start = $sentences[$from]['start'];
        $end = $sentences[$to]['start'] + $sentences[$to]['length'];

        if ($end - $start > $maxLength) {
            [$start, $end] = $this->windowAround($text, $stems, $start, $end, $maxLength);
        }

        $window = substr($text, $start, $end - $start);
        $html = $this->highlighter->highlight($window, $stems);

        return ($start > 0 ? '…' : '').$html.($end < strlen($text) ? '…' : '');
    }

    /** @return list<array{start: int, length: int, text: string}> */
    private function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?؟])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE) ?: [];

        return array_map(fn (array $p) => ['start' => $p[1], 'length' => strlen($p[0]), 'text' => $p[0]], $parts);
    }

    private function bestSentence(array $sentences, array $stems): int
    {
        $set = array_flip($stems);
        $best = 0;
        $bestScore = -1;

        foreach ($sentences as $i => $sentence) {
            $distinct = [];
            $total = 0;
            foreach ($this->analyzer->tokenize($sentence['text']) as $token) {
                if (isset($set[$token['stem']]) && $this->analyzer->isIndexable($token['raw'])) {
                    $distinct[$token['stem']] = true;
                    $total++;
                }
            }
            $score = count($distinct) * 100 + $total;
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $i;
            }
        }

        return $best;
    }

    /** @return array{0: int, 1: int} byte range on word boundaries around the first match */
    private function windowAround(string $text, array $stems, int $start, int $end, int $maxLength): array
    {
        $set = array_flip($stems);
        $matchAt = $start;
        foreach ($this->analyzer->tokenize($text) as $token) {
            if ($token['start'] >= $start && $token['start'] < $end && isset($set[$token['stem']])
                && $this->analyzer->isIndexable($token['raw'])) {
                $matchAt = $token['start'];
                break;
            }
        }

        $from = max($start, $matchAt - intdiv($maxLength, 3));
        $to = min($end, $from + $maxLength);

        if ($from > $start) {
            $space = strpos($text, ' ', $from);
            $from = $space === false || $space >= $matchAt ? $matchAt : $space + 1;
        }

        if ($to < $end) {
            $space = strrpos(substr($text, 0, $to), ' ');
            $to = $space === false || $space <= $matchAt ? min($end, $matchAt + 40) : $space;
            while ($to < strlen($text) && $to < $end && $text[$to] !== ' ') {
                $to++;
            }
        }

        return [$from, $to];
    }
}
