<?php

namespace Tests\Unit;

use App\Search\Analyzer;
use App\Search\PhraseMatcher;
use App\Search\QueryParser;
use PHPUnit\Framework\TestCase;

class QueryParserTest extends TestCase
{
    public function test_free_terms_and_quoted_phrases_are_separated(): void
    {
        $parsed = (new QueryParser(new Analyzer))->parse('billing "refund window" Invoices');

        $this->assertSame(['bill', 'invoic'], $parsed->terms);
        $this->assertSame([['refund', 'window']], $parsed->phrases);
        $this->assertSame(['refund window'], $parsed->phraseTexts);
        $this->assertEqualsCanonicalizing(['bill', 'invoic', 'refund', 'window'], $parsed->requiredTerms);
    }

    public function test_a_query_of_stop_words_is_empty(): void
    {
        $this->assertTrue((new QueryParser(new Analyzer))->parse('the and of')->isEmpty());
    }

    public function test_normalized_form_collapses_case_and_spaces(): void
    {
        $this->assertSame('refund window', (new QueryParser(new Analyzer))->parse('  Refund   WINDOW ')->normalized());
    }

    public function test_phrase_matcher_requires_adjacent_words_in_order(): void
    {
        $analyzer = new Analyzer;
        $matcher = new PhraseMatcher($analyzer);
        $phrase = $analyzer->sequence('refund window');

        $this->assertTrue($matcher->contains('The Refund Window is 14 days.', $phrase));
        $this->assertFalse($matcher->contains('The window for a refund.', $phrase));
        $this->assertFalse($matcher->contains('refund the window', $phrase));
        $this->assertFalse($matcher->contains('', $phrase));
    }
}
