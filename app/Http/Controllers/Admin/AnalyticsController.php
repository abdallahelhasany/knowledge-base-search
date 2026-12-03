<?php

namespace App\Http\Controllers\Admin;

use App\Actions\IndexArticle;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Search\SearchAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request, SearchAnalytics $analytics): View
    {
        Gate::authorize('view-analytics');

        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $since = now()->subDays($days);

        return view('admin.analytics', [
            'days' => $days,
            'summary' => $analytics->summary($since),
            'top' => $analytics->topQueries($since),
            'zero' => $analytics->zeroResultQueries($since),
            'reach' => $analytics->articleReach($since),
        ]);
    }

    public function reindex(IndexArticle $indexer): RedirectResponse
    {
        Gate::authorize('reindex');

        $count = 0;
        foreach (Article::query()->get() as $article) {
            $indexer->handle($article);
            $count++;
        }

        return back()->with('status', "Reindexed {$count} articles.");
    }
}
