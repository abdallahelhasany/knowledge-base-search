<?php

namespace Tests\Feature;

use App\Models\SearchQuery;
use App\Search\SearchFilters;
use App\Search\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    private function search(string $q, ?SearchFilters $filters = null, int $page = 1, bool $record = true)
    {
        return app(SearchService::class)->search($q, $filters, $page, null, $record);
    }

    public function test_results_carry_score_title_snippet_and_citation(): void
    {
        $this->makeArticle('Refund policy', "## Refund window\n\nThe refund window is fourteen days. After that no refund is possible.");

        $response = $this->get('/search?q=refund');

        $response->assertOk();
        $response->assertSee('Refund policy', false);
        $response->assertSee('Score', false);
        $response->assertSee('<mark>refund</mark>', false);
        $response->assertSee('Cited from', false);
        $response->assertSee('refund-window-p1', false);
    }

    public function test_a_title_match_outranks_a_body_match(): void
    {
        $this->makeArticle('Notes on deployment', "## Overview\n\nThe invoice is mentioned here and the invoice again, plus an invoice summary.");
        $this->makeArticle('Invoice basics', "## Overview\n\nThis page covers how statements are produced.");

        $titles = array_map(fn ($r) => $r->article->title, $this->search('invoice')->results);

        $this->assertSame(['Invoice basics', 'Notes on deployment'], $titles);
    }

    public function test_a_tag_match_outranks_a_body_only_match(): void
    {
        $this->makeArticle('First', 'Plain text mentioning webhook once.');
        $this->makeArticle('Second', 'Some other words entirely about nothing.', ['webhook']);

        $titles = array_map(fn ($r) => $r->article->title, $this->search('webhook')->results);

        $this->assertSame(['Second', 'First'], $titles);
    }

    public function test_more_occurrences_rank_higher_all_else_equal(): void
    {
        $this->makeArticle('Once', 'A guide that mentions the gadget a single time here.');
        $this->makeArticle('Thrice', 'A guide that mentions the gadget, then the gadget, then the gadget here.');

        $titles = array_map(fn ($r) => $r->article->title, $this->search('gadget')->results);

        $this->assertSame(['Thrice', 'Once'], $titles);
    }

    public function test_every_term_must_match(): void
    {
        $this->makeArticle('Both', 'Covers refunds and invoices together.');
        $this->makeArticle('Only one', 'Covers refunds only.');

        $this->assertSame(['Both'], array_map(fn ($r) => $r->article->title, $this->search('refund invoice')->results));
    }

    public function test_phrase_search_finds_only_the_exact_phrase(): void
    {
        $this->makeArticle('Exact', 'Our refund window is fourteen days long.');
        $this->makeArticle('Scattered', 'The window for a refund is short. Ask for a refund before the window closes.');
        $this->makeArticle('Reversed', 'The window refund process is slow.');

        $plain = $this->search('refund window');
        $phrase = $this->search('"refund window"');

        $this->assertSame(3, $plain->total);
        $this->assertSame(['Exact'], array_map(fn ($r) => $r->article->title, $phrase->results));
    }

    public function test_a_phrase_can_be_combined_with_free_terms(): void
    {
        $this->makeArticle('With extra', 'The refund window is fourteen days. Billing questions go to support.');
        $this->makeArticle('Without extra', 'The refund window is fourteen days.');

        $results = $this->search('"refund window" billing')->results;

        $this->assertSame(['With extra'], array_map(fn ($r) => $r->article->title, $results));
    }

    public function test_the_phrase_passage_is_the_one_cited(): void
    {
        $this->makeArticle('Policy', "## Intro\n\nRefund and window are words that appear here apart.\n\n## Rules\n\nThe refund window is fourteen days.");

        $result = $this->search('"refund window"')->results[0];

        $this->assertSame('rules-p1', $result->passage->anchor);
        $this->assertStringContainsString('<mark>refund</mark> <mark>window</mark>', $result->snippetHtml);
    }

    public function test_plural_and_case_variants_match(): void
    {
        $this->makeArticle('Invoices', 'How we issue each invoice and how queries are answered.');

        $this->assertSame(1, $this->search('INVOICE')->total);
        $this->assertSame(1, $this->search('invoices')->total);
        $this->assertSame(1, $this->search('Query')->total);
        $this->assertSame(1, $this->search('issuing')->total);
    }

    public function test_an_article_without_a_match_and_drafts_are_absent(): void
    {
        $this->makeArticle('Match', 'Talks about kubernetes clusters.');
        $this->makeArticle('Other', 'Talks about invoices only.');
        $this->makeArticle('Hidden draft', 'Talks about kubernetes in a draft.', status: 'draft');

        $titles = array_map(fn ($r) => $r->article->title, $this->search('kubernetes')->results);

        $this->assertSame(['Match'], $titles);
    }

    public function test_the_snippet_shows_the_matching_sentence_in_context_without_cutting_words(): void
    {
        $filler = str_repeat('Plain filler sentence about deployment pipelines and release trains. ', 8);
        $body = $filler.'The unique zeppelin sentence explains the matching word in its surrounding context. '.$filler;
        $this->makeArticle('Long', $body);

        $result = $this->search('zeppelin')->results[0];
        $plain = trim(html_entity_decode(strip_tags($result->snippetHtml)), '… ');

        $this->assertStringContainsString('<mark>zeppelin</mark>', $result->snippetHtml);
        $this->assertStringContainsString('The unique <mark>zeppelin</mark> sentence explains the matching word in its surrounding context.', $result->snippetHtml);
        $this->assertLessThanOrEqual(270, mb_strlen($plain));
        $source = preg_split('/\s+/', $body);
        foreach (preg_split('/\s+/', $plain) as $word) {
            $this->assertContains($word, $source);
        }
    }

    public function test_filters_combine_with_the_query(): void
    {
        $sara = $this->makeAuthor('Sara');
        $omar = $this->makeAuthor('Omar');
        $this->makeArticle('Card billing', 'Update your card on the billing page.', ['payments'], 'Billing', $sara);
        $this->makeArticle('Card security', 'Never share your card number.', ['safety'], 'Security', $omar);
        $this->makeArticle('Card refunds', 'Refund to the same card.', ['payments'], 'Billing', $omar);

        $titles = fn (SearchFilters $f) => collect($this->search('card', $f)->results)->map(fn ($r) => $r->article->title)->sort()->values()->all();

        $this->assertCount(3, $titles(new SearchFilters));
        $this->assertSame(['Card billing', 'Card refunds'], $titles(new SearchFilters(category: 'billing')));
        $this->assertSame(['Card refunds', 'Card security'], $titles(new SearchFilters(author: $omar->id)));
        $this->assertSame(['Card refunds'], $titles(new SearchFilters(category: 'billing', author: $omar->id)));
        $this->assertSame(['Card billing', 'Card refunds'], $titles(new SearchFilters(tag: 'payments')));
        $this->assertSame([], $titles(new SearchFilters(category: 'security', tag: 'payments')));
    }

    public function test_facets_count_matches_before_filtering(): void
    {
        $this->makeArticle('One', 'A card story.', [], 'Billing');
        $this->makeArticle('Two', 'Another card story.', [], 'Billing');
        $this->makeArticle('Three', 'A card story too.', [], 'Security');

        $results = $this->search('card', new SearchFilters(category: 'billing'));

        $this->assertSame(2, $results->total);
        $counts = collect($results->facets['categories'])->pluck('count', 'key')->all();
        $this->assertSame(['billing' => 2, 'security' => 1], $counts);
    }

    public function test_filters_alone_browse_the_articles_without_logging_a_search(): void
    {
        $this->makeArticle('Billing one', 'Body text for billing.', [], 'Billing');
        $this->makeArticle('Security one', 'Body text for security.', [], 'Security');

        $results = $this->search('', new SearchFilters(category: 'billing'));

        $this->assertTrue($results->browse);
        $this->assertSame(['Billing one'], array_map(fn ($r) => $r->article->title, $results->results));
        $this->assertSame(0, SearchQuery::count());
    }

    public function test_a_blank_search_returns_nothing_and_is_not_logged(): void
    {
        $this->makeArticle('Anything', 'Body text.');

        $results = $this->search('   ');

        $this->assertSame(0, $results->total);
        $this->assertSame(0, SearchQuery::count());
    }

    public function test_a_zero_result_query_is_recorded_as_zero_result(): void
    {
        $this->makeArticle('Something', 'Body text about invoices.');

        $this->get('/search?q=quantum+teleporter')->assertOk()->assertSee('No articles matched', false);

        $log = SearchQuery::firstOrFail();
        $this->assertSame('quantum teleporter', $log->normalized);
        $this->assertSame(0, $log->result_count);
        $this->assertSame(0, $log->hits()->count());
    }

    public function test_a_successful_search_logs_the_shown_results_with_ranks(): void
    {
        $this->makeArticle('Invoice basics', 'About the invoice.');
        $this->makeArticle('Other', 'Mentions an invoice briefly.');

        $results = $this->search('Invoice');

        $log = SearchQuery::findOrFail($results->searchId);
        $this->assertSame(2, $log->result_count);
        $this->assertSame([1, 2], $log->hits()->orderBy('rank')->pluck('rank')->all());
    }

    public function test_results_are_paginated_and_only_the_first_page_is_logged(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeArticle("Guide {$i}", 'A guide about widgets.');
        }

        $first = $this->search('widgets');
        $second = $this->search('widgets', page: 2);

        $this->assertSame(12, $first->total);
        $this->assertCount(10, $first->results);
        $this->assertCount(2, $second->results);
        $this->assertSame(1, SearchQuery::count());
    }

    public function test_the_json_api_returns_citations(): void
    {
        $this->makeArticle('Refund policy', "## Refund window\n\nThe refund window is fourteen days.");

        $this->getJson('/api/search?q=refund')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('results.0.title', 'Refund policy')
            ->assertJsonPath('results.0.citation.section', 'Refund window')
            ->assertJsonPath('results.0.citation.anchor', 'refund-window-p1')
            ->assertJsonStructure(['results' => [['score', 'matched_in', 'snippet', 'citation' => ['url']]]]);
    }

    public function test_query_validation(): void
    {
        $this->get('/search?q='.str_repeat('a', 201))->assertSessionHasErrors('q');
        $this->get('/search?q=x&category=nope')->assertSessionHasErrors('category');
        $this->get('/search?q=x&page=0')->assertSessionHasErrors('page');
    }

    public function test_html_in_a_query_is_escaped_on_the_page(): void
    {
        $this->makeArticle('Safe', 'Body text.');

        $this->get('/search?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
