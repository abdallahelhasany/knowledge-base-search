<?php

namespace Tests\Unit;

use App\Search\Analyzer;
use App\Search\Highlighter;
use App\Search\SnippetBuilder;
use PHPUnit\Framework\TestCase;

class SnippetBuilderTest extends TestCase
{
    private function builder(): SnippetBuilder
    {
        $analyzer = new Analyzer;

        return new SnippetBuilder($analyzer, new Highlighter($analyzer));
    }

    public function test_it_highlights_matching_words_in_the_best_sentence(): void
    {
        $html = $this->builder()->build(
            'Harbor stores your data. A refund is returned within ten days. Contact us for anything else.',
            ['refund'],
        );

        $this->assertStringContainsString('A <mark>refund</mark> is returned within ten days.', $html);
    }

    public function test_it_prefers_the_sentence_with_the_most_distinct_terms(): void
    {
        $html = $this->builder()->build(
            'The window is open. The refund window lasts fourteen days. Nothing else applies.',
            ['refund', 'window'],
            45,
        );

        $this->assertStringContainsString('<mark>refund</mark> <mark>window</mark> lasts', $html);
        $this->assertStringNotContainsString('Nothing else', $html);
    }

    public function test_a_long_passage_is_cut_on_word_boundaries_with_ellipses(): void
    {
        $filler = str_repeat('alpha beta gamma delta epsilon ', 20);
        $text = $filler.'The needle sits right here in the middle of it all. '.$filler;

        $html = $this->builder()->build($text, ['needl'], 200);
        $plain = html_entity_decode(strip_tags($html));

        $this->assertStringContainsString('<mark>needle</mark>', $html);
        $this->assertStringStartsWith('…', $plain);
        $this->assertStringEndsWith('…', $plain);

        $words = preg_split('/\s+/', trim($plain, '… '));
        $original = preg_split('/\s+/', $text);
        foreach ($words as $word) {
            $this->assertContains($word, $original, "'{$word}' is not a whole word of the source");
        }
        $this->assertLessThanOrEqual(260, mb_strlen($plain));
    }

    public function test_html_in_the_source_is_escaped(): void
    {
        $html = $this->builder()->build('Use <script>alert(1)</script> and a refund.', ['refund']);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_empty_text_gives_an_empty_snippet(): void
    {
        $this->assertSame('', $this->builder()->build("  \n ", ['x']));
    }
}
