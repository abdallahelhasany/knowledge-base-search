<?php

namespace Tests\Concerns;

use App\Actions\SaveArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Str;

trait MakesArticles
{
    protected function makeAuthor(string $name = 'Test Author', string $role = 'author'): User
    {
        return User::factory()->create(['name' => $name, 'role' => $role]);
    }

    protected function makeArticle(string $title, string $body, array $tags = [], string $category = 'General', ?User $author = null, string $status = 'published'): Article
    {
        $category = Category::firstOrCreate(['slug' => Str::slug($category)], ['name' => $category]);
        $author ??= User::first() ?? $this->makeAuthor();

        return app(SaveArticle::class)->handle([
            'title' => $title,
            'category_id' => $category->id,
            'status' => $status,
            'body' => $body,
            'tags' => $tags,
        ], $author);
    }
}
