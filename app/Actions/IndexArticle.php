<?php

namespace App\Actions;

use App\Models\Article;
use App\Search\Indexer;
use Illuminate\Support\Facades\DB;

/** Rebuilds the passages and term index of one article. Safe to run repeatedly. */
final class IndexArticle
{
    public function __construct(private readonly Indexer $indexer) {}

    public function handle(Article $article): Article
    {
        return DB::transaction(function () use ($article) {
            $document = $this->indexer->build(
                $article->title,
                $article->body,
                $article->tags()->pluck('name')->all(),
            );

            $article->passages()->delete();
            DB::table('article_terms')->where('article_id', $article->id)->delete();

            foreach ($document->passages as $passage) {
                $article->passages()->create([
                    'position' => $passage->position,
                    'section_anchor' => $passage->sectionAnchor,
                    'section_heading' => $passage->sectionHeading,
                    'section_level' => $passage->sectionLevel,
                    'anchor' => $passage->anchor,
                    'kind' => $passage->kind,
                    'text' => $passage->text,
                ]);
            }

            $rows = [];
            foreach ($document->terms as $term => $tf) {
                $rows[] = ['article_id' => $article->id, 'term' => mb_substr((string) $term, 0, 64), ...$tf];
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('article_terms')->insert($chunk);
            }

            $article->forceFill(['body_length' => $document->bodyLength, 'indexed_at' => now()])->save();

            return $article;
        });
    }
}
