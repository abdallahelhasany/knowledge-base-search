<?php

namespace Tests\Unit;

use App\Search\Analyzer;
use App\Search\CorpusStats;
use App\Search\DocumentTerms;
use App\Search\Ranker;
use PHPUnit\Framework\TestCase;

class RankerTest extends TestCase
{
    private function stats(array $df = ['rare' => 1, 'common' => 9, 'term' => 5]): CorpusStats
    {
        return new CorpusStats(10, 100.0, $df);
    }

    public function test_a_rare_term_scores_above_a_common_term_with_the_same_frequency(): void
    {
        $ranker = new Ranker;
        $doc = fn (string $term) => new DocumentTerms(bodyTf: [$term => 2], bodyLength: 100);

        $rare = $ranker->score(['rare'], $doc('rare'), $this->stats());
        $common = $ranker->score(['common'], $doc('common'), $this->stats());

        $this->assertGreaterThan($common * 2, $rare);
    }

    public function test_a_title_match_outranks_even_many_body_matches(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();

        $inTitle = new DocumentTerms(titleTf: ['term' => 1], bodyLength: 100);
        $inBody = new DocumentTerms(bodyTf: ['term' => 25], bodyLength: 100);

        $this->assertGreaterThan(
            $ranker->score(['term'], $inBody, $stats),
            $ranker->score(['term'], $inTitle, $stats),
        );
    }

    public function test_a_tag_match_sits_between_title_and_a_single_body_match(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();

        $title = $ranker->score(['term'], new DocumentTerms(titleTf: ['term' => 1], bodyLength: 100), $stats);
        $tag = $ranker->score(['term'], new DocumentTerms(tagTf: ['term' => 1], bodyLength: 100), $stats);
        $body = $ranker->score(['term'], new DocumentTerms(bodyTf: ['term' => 1], bodyLength: 100), $stats);

        $this->assertGreaterThan($tag, $title);
        $this->assertGreaterThan($body, $tag);
    }

    public function test_term_frequency_saturates(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();
        $score = fn (int $tf) => $ranker->score(['term'], new DocumentTerms(bodyTf: ['term' => $tf], bodyLength: 100), $stats);

        $this->assertGreaterThan($score(1), $score(5));
        $this->assertLessThan($score(5) * 2, $score(10));
    }

    public function test_a_shorter_article_beats_a_longer_one_with_the_same_frequency(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();

        $short = new DocumentTerms(bodyTf: ['term' => 3], bodyLength: 40);
        $long = new DocumentTerms(bodyTf: ['term' => 3], bodyLength: 400);

        $this->assertGreaterThan($ranker->score(['term'], $long, $stats), $ranker->score(['term'], $short, $stats));
    }

    public function test_every_query_term_adds_to_the_score(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();
        $doc = new DocumentTerms(bodyTf: ['rare' => 1, 'term' => 1], bodyLength: 100);

        $this->assertEqualsWithDelta(
            $ranker->score(['rare'], $doc, $stats) + $ranker->score(['term'], $doc, $stats),
            $ranker->score(['rare', 'term'], $doc, $stats),
            0.0001,
        );
    }

    public function test_rank_orders_best_first_and_breaks_ties_by_id(): void
    {
        $ranker = new Ranker;
        $stats = $this->stats();

        $ranked = $ranker->rank(['term'], [
            7 => new DocumentTerms(bodyTf: ['term' => 1], bodyLength: 100),
            3 => new DocumentTerms(bodyTf: ['term' => 1], bodyLength: 100),
            9 => new DocumentTerms(titleTf: ['term' => 1], bodyLength: 100),
        ], $stats);

        $this->assertSame([9, 3, 7], array_keys($ranked));
    }

    public function test_idf_is_never_negative_even_when_every_article_has_the_term(): void
    {
        $this->assertGreaterThan(0, (new Ranker)->idf('term', new CorpusStats(10, 100.0, ['term' => 10])));
    }

    public function test_an_empty_corpus_does_not_divide_by_zero(): void
    {
        $score = (new Ranker)->score(['term'], new DocumentTerms(bodyTf: ['term' => 1], bodyLength: 0), new CorpusStats(0, 0.0, []));

        $this->assertIsFloat($score);
    }

    public function test_passage_score_prefers_the_passage_with_more_of_the_terms(): void
    {
        $ranker = new Ranker;
        $analyzer = new Analyzer;
        $stats = $this->stats(['refund' => 2, 'window' => 3]);

        $both = $ranker->passageScore(['refund', 'window'], 'The refund window is fourteen days.', 'Policy', $analyzer, $stats);
        $one = $ranker->passageScore(['refund', 'window'], 'Ask for a refund by email.', 'Policy', $analyzer, $stats);

        $this->assertGreaterThan($one, $both);
    }
}
