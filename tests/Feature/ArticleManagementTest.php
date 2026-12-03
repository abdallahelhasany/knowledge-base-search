<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Search\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'How to rotate keys',
            'category_id' => Category::firstOrCreate(['slug' => 'api'], ['name' => 'API'])->id,
            'status' => 'published',
            'tags' => 'api, Security, api',
            'body' => "## Rotation\n\nCreate a second key, deploy it, then delete the old key.",
        ], $overrides);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin/articles')->assertRedirect('/login');
        $this->post('/admin/articles', $this->payload())->assertRedirect('/login');
    }

    public function test_an_author_creates_a_published_article_that_is_instantly_searchable(): void
    {
        $author = $this->makeAuthor('Omar');

        $this->actingAs($author)->post('/admin/articles', $this->payload())->assertRedirect();

        $article = Article::firstOrFail();
        $this->assertSame('how-to-rotate-keys', $article->slug);
        $this->assertSame($author->id, $article->user_id);
        $this->assertSame(['api', 'security'], $article->tags()->orderBy('name')->pluck('name')->all());
        $this->assertNotNull($article->published_at);
        $this->assertNotNull($article->indexed_at);
        $this->assertSame(1, app(SearchService::class)->search('rotation', record: false)->total);
    }

    public function test_editing_reindexes_so_old_words_vanish_and_new_words_match(): void
    {
        $author = $this->makeAuthor();
        $article = $this->makeArticle('Old title', 'Talks about aardvarks.', author: $author);
        $search = fn (string $q) => app(SearchService::class)->search($q, record: false)->total;

        $this->actingAs($author)->put(route('admin.articles.update', $article), $this->payload([
            'title' => 'New title', 'body' => 'Talks about walruses instead of the earlier animals.', 'tags' => '',
        ]))->assertRedirect();

        $this->assertSame(0, $search('aardvark'));
        $this->assertSame(1, $search('walrus'));
        $this->assertSame('old-title', $article->fresh()->slug, 'the URL stays stable when the title changes');
    }

    public function test_unpublishing_removes_an_article_from_search(): void
    {
        $author = $this->makeAuthor();
        $article = $this->makeArticle('Live', 'Mentions pelicans.', author: $author);

        $this->actingAs($author)->put(route('admin.articles.update', $article), $this->payload([
            'title' => 'Live', 'body' => 'Mentions pelicans, now moved back to draft status.', 'status' => 'draft',
        ]))->assertRedirect();

        $this->assertSame(0, app(SearchService::class)->search('pelican', record: false)->total);
        $this->assertNull($article->fresh()->published_at);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->makeAuthor());

        $this->post('/admin/articles', $this->payload(['title' => 'x', 'body' => 'short']))->assertSessionHasErrors(['title', 'body']);
        $this->post('/admin/articles', $this->payload(['category_id' => 999]))->assertSessionHasErrors('category_id');
        $this->post('/admin/articles', $this->payload(['status' => 'archived']))->assertSessionHasErrors('status');
        $this->post('/admin/articles', $this->payload(['tags' => 'a,b,c,d,e,f,g,h,i']))->assertSessionHasErrors('tags');
        $this->post('/admin/articles', $this->payload(['body' => str_repeat("\n", 50)."##\n".str_repeat(' ', 20)]))->assertSessionHasErrors('body');
        $this->assertSame(0, Article::count());
    }

    public function test_only_the_owner_or_an_admin_can_edit_or_delete(): void
    {
        $owner = $this->makeAuthor('Owner');
        $article = $this->makeArticle('Owned', 'Some body text for the article.', author: $owner);
        $stranger = $this->makeAuthor('Stranger');
        $admin = $this->makeAuthor('Boss', 'admin');

        $this->actingAs($stranger)->get(route('admin.articles.edit', $article))->assertForbidden();
        $this->actingAs($stranger)->put(route('admin.articles.update', $article), $this->payload())->assertForbidden();
        $this->actingAs($stranger)->delete(route('admin.articles.destroy', $article))->assertForbidden();
        $this->assertSame(1, Article::count());

        $this->actingAs($owner)->get(route('admin.articles.edit', $article))->assertOk();
        $this->actingAs($admin)->delete(route('admin.articles.destroy', $article))->assertRedirect(route('admin.articles.index'));
        $this->assertSame(0, Article::count());
        $this->assertSame(0, DB::table('article_terms')->count());
        $this->assertSame(0, DB::table('passages')->count());
    }

    public function test_the_list_shows_own_articles_to_authors_and_everything_to_admins(): void
    {
        $a = $this->makeAuthor('Ann');
        $b = $this->makeAuthor('Bob');
        $this->makeArticle('Ann piece', 'Body of the first one.', author: $a);
        $this->makeArticle('Bob piece', 'Body of the second one.', author: $b);

        $this->actingAs($a)->get('/admin/articles')->assertSee('Ann piece')->assertDontSee('Bob piece');
        $this->actingAs($this->makeAuthor('Boss', 'admin'))->get('/admin/articles')->assertSee('Ann piece')->assertSee('Bob piece');
    }

    public function test_titles_that_collide_get_distinct_slugs(): void
    {
        $author = $this->makeAuthor();
        $this->makeArticle('Same title', 'First body text here.', author: $author);
        $second = $this->makeArticle('Same title', 'Second body text here.', author: $author);

        $this->assertSame('same-title-2', $second->slug);
    }

    public function test_reindexing_is_idempotent(): void
    {
        $this->makeArticle('Stable', "## One\n\nAlpha beta.\n\n## Two\n\nGamma delta.");
        $snapshot = fn () => [DB::table('article_terms')->orderBy('term')->get()->toArray(), DB::table('passages')->orderBy('id')->count()];

        $before = $snapshot();
        $this->artisan('kb:reindex')->assertSuccessful();
        $this->artisan('kb:reindex')->assertSuccessful();

        $this->assertEquals($before, $snapshot());
    }

    public function test_only_admins_can_rebuild_the_index_from_the_page(): void
    {
        $this->makeArticle('Stable', 'Body text for the index rebuild.');

        $this->actingAs($this->makeAuthor())->post('/admin/reindex')->assertForbidden();
        $this->actingAs($this->makeAuthor('Boss', 'admin'))->post('/admin/reindex')->assertRedirect();
    }

    public function test_the_index_stores_field_frequencies_and_body_length(): void
    {
        $article = $this->makeArticle('Webhook retries', "## Retries\n\nWebhooks are retried. Retries grow.", ['webhooks']);

        $row = DB::table('article_terms')->where('article_id', $article->id)->where('term', 'retry')->first();

        $this->assertSame(1, (int) $row->title_tf);
        $this->assertSame(0, (int) $row->tag_tf);
        $this->assertSame(3, (int) $row->body_tf, 'heading plus two body mentions');
        $this->assertSame(1, (int) DB::table('article_terms')->where('article_id', $article->id)->where('term', 'webhook')->value('tag_tf'));
        $this->assertGreaterThan(0, $article->fresh()->body_length);
    }
}
