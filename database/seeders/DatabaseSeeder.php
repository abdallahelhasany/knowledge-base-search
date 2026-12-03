<?php

namespace Database\Seeders;

use App\Actions\SaveArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Demo accounts. The password is "password" for all of them. */
    private const USERS = [
        ['Sara Mostafa', 'sara@example.test', User::ROLE_ADMIN],
        ['Omar Fathy', 'omar@example.test', User::ROLE_AUTHOR],
        ['Hana Adel', 'hana@example.test', User::ROLE_AUTHOR],
    ];

    public function run(SaveArticle $save): void
    {
        $users = [];
        foreach (self::USERS as [$name, $email, $role]) {
            $users[$email] = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role' => $role,
            ]);
        }

        foreach (require __DIR__.'/data/articles.php' as $data) {
            if (Article::where('title', $data['title'])->exists()) {
                continue;
            }

            $category = Category::firstOrCreate(
                ['slug' => Str::slug($data['category'])],
                ['name' => $data['category']],
            );

            $save->handle([
                'title' => $data['title'],
                'category_id' => $category->id,
                'status' => 'published',
                'body' => $data['body'],
                'tags' => $data['tags'],
            ], $users[$data['author']]);
        }
    }
}
