<?php

namespace Tests\Feature;

use App\Search\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class CitationTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    private const BODY = <<<'TXT'
Opening words about the product.

## Getting set up

Install the tool and sign in.

## Rotating secrets

Plan the change first.

Create a second credential, then delete the old credential after the switch.

## Final notes

Nothing about credentials here except the closing remark on tokens.
TXT;

    public function test_the_citation_points_at_the_section_and_passage_where_the_match_is(): void
    {
        $this->makeArticle('Secrets guide', self::BODY);

        $result = app(SearchService::class)->search('credential')->results[0];

        $this->assertSame('rotating-secrets', $result->passage->section_anchor);
        $this->assertSame('rotating-secrets-p2', $result->passage->anchor);
        $this->assertSame('Rotating secrets', $result->passage->section_heading);
        $this->assertStringEndsWith('#rotating-secrets-p2', $result->url);
        $this->assertStringContainsString('hl=rotating-secrets-p2', $result->url);
    }

    public function test_the_article_page_marks_and_highlights_the_cited_passage(): void
    {
        $article = $this->makeArticle('Secrets guide', self::BODY);
        $result = app(SearchService::class)->search('credential')->results[0];

        $page = $this->get($result->url);

        $page->assertOk();
        $page->assertSee('id="rotating-secrets-p2"', false);
        $page->assertSee('id="rotating-secrets"', false);
        $page->assertSee('passage is-cited', false);
        $page->assertSee('data-cited="true"', false);
        $page->assertSee('<mark>credential</mark>', false);
        $page->assertSee('is highlighted below', false);
        $page->assertSeeInOrder(['is-cited" id="rotating-secrets-p2"', 'Create a second']);
        $this->assertSame(1, substr_count($page->getContent(), 'data-cited="true"'));
        $this->assertNotNull($article->id);
    }

    public function test_without_a_citation_nothing_is_highlighted(): void
    {
        $article = $this->makeArticle('Secrets guide', self::BODY);

        $page = $this->get(route('articles.show', $article));

        $page->assertOk()->assertDontSee('data-cited="true"', false)->assertDontSee('<mark>', false);
        $page->assertSee('On this page', false);
    }

    public function test_a_title_only_match_cites_the_first_passage(): void
    {
        $this->makeArticle('Zeppelin handbook', "Intro text without the word.\n\n## Part\n\nMore text.");

        $result = app(SearchService::class)->search('zeppelin')->results[0];

        $this->assertSame(['title'], $result->matchedIn);
        $this->assertSame('overview-p1', $result->passage->anchor);
    }

    public function test_lists_and_code_passages_are_cited_and_rendered(): void
    {
        $this->makeArticle('CLI', "## Install\n\n- download the binary\n- run the installer\n\n```\nharbor login\n```");

        $list = app(SearchService::class)->search('installer')->results[0];
        $code = app(SearchService::class)->search('harbor login')->results[0];

        $this->assertSame('install-p1', $list->passage->anchor);
        $this->assertSame('install-p2', $code->passage->anchor);
        $this->get($list->url)->assertSee('<li>run the <mark>installer</mark></li>', false);
        $this->get($code->url)->assertSee('<pre><code>', false);
    }

    public function test_the_citation_anchor_survives_a_reindex_of_unchanged_content(): void
    {
        $article = $this->makeArticle('Secrets guide', self::BODY);
        $before = app(SearchService::class)->search('credential', record: false)->results[0]->passage->anchor;

        $this->artisan('kb:reindex')->assertSuccessful();

        $this->assertSame($before, app(SearchService::class)->search('credential', record: false)->results[0]->passage->anchor);
        $this->assertSame(5, $article->passages()->count());
    }

    public function test_drafts_are_hidden_from_guests_but_visible_to_their_author(): void
    {
        $author = $this->makeAuthor();
        $draft = $this->makeArticle('Draft piece', 'Not ready yet.', author: $author, status: 'draft');

        $this->get(route('articles.show', $draft))->assertForbidden();
        $this->actingAs($author)->get(route('articles.show', $draft))->assertOk()->assertSee('Draft');
        $this->actingAs($this->makeAuthor('Other'))->get(route('articles.show', $draft))->assertForbidden();
    }

    public function test_an_unknown_article_gets_the_themed_404(): void
    {
        $this->get('/articles/does-not-exist')
            ->assertNotFound()
            ->assertSee('We could not find that page.', false)
            ->assertSee('Abdallah Elhasany | عبدالله الحسني', false);
    }
}
