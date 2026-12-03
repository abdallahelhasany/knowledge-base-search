<?php

namespace App\Search;

/**
 * Text analysis shared by the indexer, the query parser, the snippet builder
 * and the phrase matcher, so every stage agrees on what a "word" is.
 *
 * Supported: Unicode word splitting, case folding, removal of combining marks
 * (Arabic diacritics), apostrophe folding ("don't" is "dont"), a small English
 * stop-word list, and a light English stemmer that folds plurals ("invoices",
 * "queries", "retried"), -ing and -ed forms and a trailing silent "e". Words in other
 * scripts are matched exactly after case folding.
 */
final class Analyzer
{
    private const STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'been', 'being', 'but', 'by', 'can', 'could', 'do', 'does',
        'for', 'from', 'had', 'has', 'have', 'how', 'i', 'if', 'in', 'into', 'is', 'it', 'its', 'may', 'me',
        'might', 'must', 'my', 'no', 'not', 'of', 'on', 'or', 'our', 'over', 'shall', 'should', 'so', 'such',
        'than', 'that', 'the', 'their', 'then', 'there', 'these', 'they', 'this', 'those', 'to', 'under', 'was',
        'we', 'what', 'when', 'where', 'which', 'who', 'why', 'will', 'with', 'would', 'you', 'your',
    ];

    /**
     * Every word of the text with its byte offset, raw form and stem.
     *
     * @return list<array{raw: string, start: int, length: int, stem: string}>
     */
    public function tokenize(string $text): array
    {
        if (! preg_match_all("/[\\p{L}\\p{N}]+(?:['’][\\p{L}]+)*/u", $text, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $tokens = [];
        foreach ($matches[0] as [$raw, $start]) {
            $tokens[] = [
                'raw' => $raw,
                'start' => $start,
                'length' => strlen($raw),
                'stem' => $this->stem($this->fold($raw)),
            ];
        }

        return $tokens;
    }

    /**
     * Stemmed words including stop words, in order. Used to verify phrases.
     *
     * @return list<string>
     */
    public function sequence(string $text): array
    {
        return array_map(fn (array $t) => $t['stem'], $this->tokenize($text));
    }

    /**
     * Stemmed, non-stop-word terms in order (with repeats).
     *
     * @return list<string>
     */
    public function terms(string $text): array
    {
        $terms = [];
        foreach ($this->tokenize($text) as $token) {
            if ($this->isIndexable($token['raw'])) {
                $terms[] = $token['stem'];
            }
        }

        return $terms;
    }

    /**
     * Term frequencies: stem => occurrences.
     *
     * @return array<string, int>
     */
    public function termFrequencies(string $text): array
    {
        $frequencies = [];
        foreach ($this->terms($text) as $term) {
            $frequencies[$term] = ($frequencies[$term] ?? 0) + 1;
        }

        return $frequencies;
    }

    public function isIndexable(string $raw): bool
    {
        $folded = $this->fold($raw);

        if (in_array($folded, self::STOP_WORDS, true)) {
            return false;
        }

        return mb_strlen($folded) >= 2 || ctype_digit($folded);
    }

    public function fold(string $word): string
    {
        $word = mb_strtolower($word);
        $word = preg_replace('/\p{Mn}/u', '', $word) ?? $word;

        return str_replace(["'", '’'], '', $word);
    }

    public function stem(string $word): string
    {
        if (! preg_match('/^[a-z]+$/', $word)) {
            return $word;
        }

        if (strlen($word) > 3) {
            if (str_ends_with($word, 'ied') && strlen($word) > 4) {
                $word = substr($word, 0, -3).'y';
            } elseif (str_ends_with($word, 'ies') && strlen($word) > 4) {
                $word = substr($word, 0, -3).'y';
            } elseif (str_ends_with($word, 's') && ! preg_match('/(ss|us|is)$/', $word)) {
                $word = substr($word, 0, -1);
            }

            if (strlen($word) > 5 && str_ends_with($word, 'ing') && preg_match('/[aeiouy]/', substr($word, 0, -3))) {
                $word = substr($word, 0, -3);
            } elseif (strlen($word) > 4 && str_ends_with($word, 'ed') && preg_match('/[aeiouy]/', substr($word, 0, -2))) {
                $word = substr($word, 0, -2);
            }

            if (strlen($word) > 3 && str_ends_with($word, 'e')) {
                $word = substr($word, 0, -1);
            }
        }

        if (strlen($word) > 2 && preg_match('/([bcdfghjkmnpqrtvwx])\1$/', $word)) {
            $word = substr($word, 0, -1);
        }

        return $word;
    }
}
