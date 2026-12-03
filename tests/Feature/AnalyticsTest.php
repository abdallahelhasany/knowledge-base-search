<?php

namespace Tests\Feature;

use App\Models\SearchHit;
use App\Search\SearchAnalytics;
use App\Search\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    private function run_search(string $q): void
    {
        $this->get('/search?q='.urlencode($q))->assertOk();
    }

    public function test_most_frequent_queries_are_counted_after_normalizing(): void
    {
        $this->makeArticle('Refunds', 'How refunds work.');

        foreach (['refund', 'Refund', '  REFUND ', 'invoice'] as $q) {
            $this->run_search($q);
        }

        $top = app(SearchAnalytics::class)->topQueries();

        $this->assertSame('refund', $top[0]->normalized);
        $this->assertSame(3, (int) $top[0]->searches);
        $this->assertSame('invoice', $top[1]->normalized);
    }

    public function test_zero_result_queries_are_listed_as_gaps(): void
    {
        $this->makeArticle('Refunds', 'How refunds work.');

        foreach (['teleporter', 'teleporter', 'refund', 'hologram'] as $q) {
            $this->run_search($q);
        }

        $gaps = app(SearchAnalytics::class)->zeroResultQueries();

        $this->assertSame(['teleporter', 'hologram'], $gaps->pluck('normalized')->all());
        $this->assertSame(2, (int) $gaps[0]->searches);

        $summary = app(SearchAnalytics::class)->summary();
        $this->assertSame(4, $summary['searches']);
        $this->assertSame(3, $summary['zero']);
        $this->assertSame(75.0, $summary['zero_rate']);
    }

    public function test_found_via_lists_the_searches_that_surfaced_an_article_and_clicks(): void
    {
        $article = $this->makeArticle('Refunds', 'How refunds work in detail.');
        $this->makeArticle('Invoices', 'How invoices work.');

        $first = app(SearchService::class)->search('refunds');
        app(SearchService::class)->search('refund');
        app(SearchService::class)->search('invoices');

        $this->get($first->results[0]->url)->assertOk();
        $this->get($first->results[0]->url)->assertOk();

        $rows = app(SearchAnalytics::class)->foundVia($article);

        $this->assertEqualsCanonicalizing(['refunds', 'refund'], $rows->pluck('normalized')->all());
        $clicked = $rows->firstWhere('normalized', 'refunds');
        $this->assertSame(1, (int) $clicked->clicks, 'a repeated open counts as one click');
        $this->assertSame(0, (int) $rows->firstWhere('normalized', 'refund')->clicks);
        $this->assertSame(1, (int) $clicked->best_rank);
    }

    public function test_a_click_for_an_article_not_in_the_results_records_nothing(): void
    {
        $this->makeArticle('Refunds', 'How refunds work.');
        $other = $this->makeArticle('Invoices', 'How invoices work.');
        $search = app(SearchService::class)->search('refunds');

        $this->get(route('articles.show', ['article' => $other, 'sid' => $search->searchId]))->assertOk();

        $this->assertSame(0, SearchHit::whereNotNull('clicked_at')->count());
    }

    public function test_the_analytics_page_is_admin_only(): void
    {
        $this->makeArticle('Refunds', 'How refunds work.');
        $this->run_search('refund');
        $this->run_search('nonexistent thing');

        $this->get('/admin/analytics')->assertRedirect('/login');
        $this->actingAs($this->makeAuthor())->get('/admin/analytics')->assertForbidden();

        $this->actingAs($this->makeAuthor('Boss', 'admin'))
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Most frequent queries', false)
            ->assertSee('Zero-result queries', false)
            ->assertSee('nonexistent thing', false)
            ->assertSee('Zero-result rate', false);
    }

    public function test_found_via_page_is_for_the_article_owner_and_admins(): void
    {
        $owner = $this->makeAuthor('Owner');
        $article = $this->makeArticle('Refunds', 'How refunds work.', author: $owner);
        $this->run_search('refund');

        $this->actingAs($owner)->get(route('admin.articles.searches', $article))->assertOk()->assertSee('refund');
        $this->actingAs($this->makeAuthor('Boss', 'admin'))->get(route('admin.articles.searches', $article))->assertOk();
        $this->actingAs($this->makeAuthor('Stranger'))->get(route('admin.articles.searches', $article))->assertForbidden();
    }

    public function test_deleting_an_article_removes_its_hits_but_keeps_the_query_log(): void
    {
        $owner = $this->makeAuthor();
        $article = $this->makeArticle('Refunds', 'How refunds work.', author: $owner);
        $this->run_search('refund');

        $this->actingAs($owner)->delete(route('admin.articles.destroy', $article))->assertRedirect();

        $this->assertSame(0, SearchHit::count());
        $this->assertSame(1, app(SearchAnalytics::class)->summary()['searches']);
    }
}
