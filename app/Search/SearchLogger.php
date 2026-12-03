<?php

namespace App\Search;

use App\Models\SearchHit;
use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Persists a search and the results it showed, for the analytics pages. */
final class SearchLogger
{
    /** @param  list<SearchResult>  $shown */
    public function record(ParsedQuery $query, SearchFilters $filters, int $total, array $shown, ?User $user): SearchQuery
    {
        return DB::transaction(function () use ($query, $filters, $total, $shown, $user) {
            $log = SearchQuery::create([
                'query' => mb_substr(trim($query->raw), 0, 255),
                'normalized' => mb_substr($query->normalized(), 0, 255),
                'filters' => $filters->isEmpty() ? null : $filters->toArray(),
                'result_count' => $total,
                'user_id' => $user?->id,
            ]);

            foreach ($shown as $rank => $result) {
                SearchHit::create([
                    'search_query_id' => $log->id,
                    'article_id' => $result->article->id,
                    'passage_id' => $result->passage?->id,
                    'rank' => $rank + 1,
                    'score' => $result->score,
                ]);
            }

            return $log;
        });
    }

    /** Marks the first click from a search result onto an article. */
    public function recordClick(int $searchId, int $articleId): void
    {
        SearchHit::query()
            ->where('search_query_id', $searchId)
            ->where('article_id', $articleId)
            ->whereNull('clicked_at')
            ->update(['clicked_at' => now()]);
    }
}
