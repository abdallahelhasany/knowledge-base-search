<?php

namespace App\Search;

/**
 * Relevance scoring: BM25-style term frequency saturation with inverse
 * document frequency, computed per field.
 *
 *   idf(t)        = ln(1 + (N - df + 0.5) / (df + 0.5))
 *   body(t, d)    = idf * tf*(k1+1) / (tf + k1*(1 - b + b*len/avgLen))
 *   title(t, d)   = idf * titleWeight * tf*(k1+1) / (tf + k1)
 *   tag(t, d)     = idf * tagWeight   * tf*(k1+1) / (tf + k1)
 *
 * The score of an article is the sum over query terms. A single title match is
 * worth titleWeight times a saturated body match, so with the default weights
 * it always beats any number of body mentions of the same term. Rare terms
 * (high idf) beat common ones. Pure arithmetic: no database, no HTTP.
 */
final class Ranker
{
    public function __construct(
        private readonly float $k1 = 1.2,
        private readonly float $b = 0.75,
        private readonly float $titleWeight = 3.0,
        private readonly float $tagWeight = 1.5,
    ) {}

    public function idf(string $term, CorpusStats $stats): float
    {
        $df = $stats->documentFrequency[$term] ?? 0;

        return log(1 + ($stats->documentCount - $df + 0.5) / ($df + 0.5));
    }

    /** @param  list<string>  $terms */
    public function score(array $terms, DocumentTerms $document, CorpusStats $stats): float
    {
        $score = 0.0;
        $avg = max($stats->averageBodyLength, 1.0);
        $norm = 1 - $this->b + $this->b * ($document->bodyLength / $avg);

        foreach ($terms as $term) {
            $idf = $this->idf($term, $stats);

            $bodyTf = $document->bodyTf[$term] ?? 0;
            if ($bodyTf > 0) {
                $score += $idf * ($bodyTf * ($this->k1 + 1)) / ($bodyTf + $this->k1 * $norm);
            }

            $titleTf = $document->titleTf[$term] ?? 0;
            if ($titleTf > 0) {
                $score += $idf * $this->titleWeight * ($titleTf * ($this->k1 + 1)) / ($titleTf + $this->k1);
            }

            $tagTf = $document->tagTf[$term] ?? 0;
            if ($tagTf > 0) {
                $score += $idf * $this->tagWeight * ($tagTf * ($this->k1 + 1)) / ($tagTf + $this->k1);
            }
        }

        return $score;
    }

    /**
     * Score many documents and return id => score, best first. Equal scores
     * keep the lower id first so ordering is deterministic.
     *
     * @param  list<string>  $terms
     * @param  array<int, DocumentTerms>  $documents
     * @return array<int, float>
     */
    public function rank(array $terms, array $documents, CorpusStats $stats): array
    {
        $scores = [];
        foreach ($documents as $id => $document) {
            $scores[$id] = round($this->score($terms, $document, $stats), 6);
        }

        uksort($scores, fn ($a, $b) => $scores[$b] <=> $scores[$a] ?: $a <=> $b);

        return $scores;
    }

    public function passageScore(array $terms, string $text, string $heading, Analyzer $analyzer, CorpusStats $stats): float
    {
        $frequencies = $analyzer->termFrequencies($text);
        foreach ($analyzer->termFrequencies($heading) as $term => $tf) {
            $frequencies[$term] = ($frequencies[$term] ?? 0) + $tf;
        }

        $score = 0.0;
        foreach ($terms as $term) {
            if (isset($frequencies[$term])) {
                $score += $this->idf($term, $stats) * (1 + log($frequencies[$term]));
            }
        }

        return $score;
    }
}
