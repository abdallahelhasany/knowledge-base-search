<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveArticle;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Search\SearchAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleManagementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('admin.articles.index', [
            'articles' => Article::query()
                ->with(['category', 'author'])
                ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->orderByDesc('updated_at')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Article::class);

        return view('admin.articles.form', [
            'article' => new Article(['status' => Article::STATUS_DRAFT]),
            'categories' => Category::orderBy('name')->get(),
            'tags' => '',
        ]);
    }

    public function store(ArticleRequest $request, SaveArticle $save): RedirectResponse
    {
        $article = $save->handle($request->validated(), $request->user());

        return redirect()->route('admin.articles.edit', $article)->with('status', 'Article saved and indexed.');
    }

    public function edit(Article $article): View
    {
        $this->authorize('update', $article);

        return view('admin.articles.form', [
            'article' => $article,
            'categories' => Category::orderBy('name')->get(),
            'tags' => $article->tags()->pluck('name')->implode(', '),
        ]);
    }

    public function update(ArticleRequest $request, Article $article, SaveArticle $save): RedirectResponse
    {
        $save->handle($request->validated(), $request->user(), $article);

        return redirect()->route('admin.articles.edit', $article)->with('status', 'Article updated and re-indexed.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->authorize('delete', $article);
        $article->delete();

        return redirect()->route('admin.articles.index')->with('status', 'Article deleted.');
    }

    public function searches(Article $article, SearchAnalytics $analytics): View
    {
        $this->authorize('viewSearches', $article);

        return view('admin.articles.searches', [
            'article' => $article,
            'rows' => $analytics->foundVia($article),
        ]);
    }
}
