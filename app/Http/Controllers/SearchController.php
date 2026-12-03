<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\Article;
use App\Models\Category;
use App\Search\SearchAnalytics;
use App\Search\SearchResults;
use App\Search\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function home(SearchAnalytics $analytics): View
    {
        return view('home', [
            'categories' => Category::query()
                ->withCount(['articles as published_count' => fn ($q) => $q->published()])
                ->orderBy('name')->get(),
            'popular' => $analytics->topQueries(now()->subDays(30), 6)->where('results', '>', 0),
            'recent' => Article::query()->published()->with('category')->orderByDesc('published_at')->limit(5)->get(),
        ]);
    }

    public function index(SearchRequest $request, SearchService $search): View
    {
        $results = $search->search($request->queryText(), $request->filters(), $request->pageNumber(), $request->user());

        return view('search', [
            'results' => $results,
            'q' => $request->queryText(),
            'paginator' => $this->paginator($results, $request),
        ]);
    }

    public function api(SearchRequest $request, SearchService $search): JsonResponse
    {
        $results = $search->search($request->queryText(), $request->filters(), $request->pageNumber(), $request->user());

        return response()->json([
            'query' => $request->queryText(),
            'total' => $results->total,
            'page' => $results->page,
            'per_page' => $results->perPage,
            'results' => array_map(fn ($r) => [
                'score' => round($r->score, 4),
                'title' => $r->article->title,
                'category' => $r->article->category->name,
                'matched_in' => $r->matchedIn,
                'snippet' => $r->snippetHtml,
                'citation' => [
                    'section' => $r->passage?->section_heading,
                    'anchor' => $r->citationAnchor(),
                    'url' => $r->url,
                ],
            ], $results->results),
        ]);
    }

    private function paginator(SearchResults $results, SearchRequest $request): LengthAwarePaginator
    {
        return new LengthAwarePaginator($results->results, $results->total, $results->perPage, $results->page, [
            'path' => route('search'),
            'query' => $request->safe()->except('page'),
        ]);
    }
}
