<?php

namespace App\Search;

use App\Models\Article;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read-side queries over the search log. */
final class SearchAnalytics
{
    /** @return array{searches: int, distinct: int, zero: int, zero_rate: float} */
    public function summary(?CarbonInterface $since = null): array
    {
        $base = fn () => DB::table('search_queries')->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $searches = $base()->count();
        $zero = $base()->where('result_count', 0)->count();

        return [
            'searches' => $searches,
            'distinct' => $base()->distinct()->count('normalized'),
            'zero' => $zero,
            'zero_rate' => $searches > 0 ? round($zero / $searches * 100, 1) : 0.0,
        ];
    }

    /** @return Collection<int, object{normalized: string, searches: int, results: int, last_at: string}> */
    public function topQueries(?CarbonInterface $since = null, int $limit = 15): Collection
    {
        return DB::table('search_queries')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('normalized')
            ->select('normalized', DB::raw('count(*) as searches'), DB::raw('max(result_count) as results'), DB::raw('max(created_at) as last_at'))
            ->orderByDesc('searches')->orderBy('normalized')
            ->limit($limit)->get();
    }

    /** Queries that found nothing: the gaps worth writing an article for. */
    public function zeroResultQueries(?CarbonInterface $since = null, int $limit = 15): Collection
    {
        return DB::table('search_queries')
            ->where('result_count', 0)
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('normalized')
            ->select('normalized', DB::raw('count(*) as searches'), DB::raw('max(created_at) as last_at'))
            ->orderByDesc('searches')->orderBy('normalized')
            ->limit($limit)->get();
    }

    /** Searches that surfaced this article, with how often, the best rank and clicks. */
    public function foundVia(Article $article, int $limit = 25): Collection
    {
        return DB::table('search_hits as h')
            ->join('search_queries as q', 'q.id', '=', 'h.search_query_id')
            ->where('h.article_id', $article->id)
            ->groupBy('q.normalized')
            ->select(
                'q.normalized',
                DB::raw('count(*) as appearances'),
                DB::raw('min(h.rank) as best_rank'),
                DB::raw('sum(case when h.clicked_at is null then 0 else 1 end) as clicks'),
                DB::raw('max(q.created_at) as last_at'),
            )
            ->orderByDesc('appearances')->orderBy('q.normalized')
            ->limit($limit)->get();
    }

    /** Articles ordered by how many searches surfaced them. */
    public function articleReach(?CarbonInterface $since = null, int $limit = 10): Collection
    {
        return DB::table('search_hits as h')
            ->join('articles as a', 'a.id', '=', 'h.article_id')
            ->join('search_queries as q', 'q.id', '=', 'h.search_query_id')
            ->when($since, fn ($q) => $q->where('q.created_at', '>=', $since))
            ->groupBy('a.id', 'a.title', 'a.slug')
            ->select('a.id', 'a.title', 'a.slug', DB::raw('count(*) as appearances'), DB::raw('sum(case when h.clicked_at is null then 0 else 1 end) as clicks'))
            ->orderByDesc('appearances')->orderBy('a.title')
            ->limit($limit)->get();
    }
}
