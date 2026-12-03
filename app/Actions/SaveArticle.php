<?php

namespace App\Actions;

use App\Models\Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates or updates an article with its tags and re-indexes it, atomically. */
final class SaveArticle
{
    public function __construct(private readonly IndexArticle $indexArticle) {}

    /**
     * @param  array{title: string, category_id: int, status: string, body: string, tags?: list<string>|string|null}  $data
     */
    public function handle(array $data, User $author, ?Article $article = null): Article
    {
        return DB::transaction(function () use ($data, $author, $article) {
            $article ??= new Article(['user_id' => $author->id]);
            $isNew = ! $article->exists;

            $article->fill([
                'title' => trim($data['title']),
                'category_id' => $data['category_id'],
                'status' => $data['status'],
                'body' => trim($data['body']),
            ]);

            if ($isNew) {
                $article->slug = $this->uniqueSlug($data['title']);
            }

            if ($article->isPublished() && $article->published_at === null) {
                $article->published_at = now();
            }
            if (! $article->isPublished()) {
                $article->published_at = null;
            }

            $article->save();
            $article->tags()->sync($this->tagIds($data['tags'] ?? []));

            return $this->indexArticle->handle($article->refresh());
        });
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $n = 2;
        while (Article::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** @return list<int> */
    private function tagIds(array|string $tags): array
    {
        $names = is_string($tags) ? explode(',', $tags) : $tags;
        $ids = [];

        foreach ($names as $name) {
            $name = trim($name);
            $slug = Str::slug($name);
            if ($name === '' || $slug === '') {
                continue;
            }
            $ids[] = Tag::firstOrCreate(['slug' => $slug], ['name' => Str::lower($name)])->id;
        }

        return array_values(array_unique($ids));
    }
}
