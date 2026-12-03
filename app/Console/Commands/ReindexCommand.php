<?php

namespace App\Console\Commands;

use App\Actions\IndexArticle;
use App\Models\Article;
use Illuminate\Console\Command;

class ReindexCommand extends Command
{
    protected $signature = 'kb:reindex {--article= : Only this article id}';

    protected $description = 'Rebuild passages and the search index for every article (or one)';

    public function handle(IndexArticle $indexer): int
    {
        $articles = Article::query()
            ->when($this->option('article'), fn ($q, $id) => $q->whereKey($id))
            ->get();

        foreach ($articles as $article) {
            $indexer->handle($article);
        }

        $this->info("Reindexed {$articles->count()} article(s).");

        return self::SUCCESS;
    }
}
