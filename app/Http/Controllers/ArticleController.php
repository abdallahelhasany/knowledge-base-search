<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Search\Highlighter;
use App\Search\QueryParser;
use App\Search\SearchLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function show(Request $request, Article $article, QueryParser $parser, Highlighter $highlighter, SearchLogger $logger): View
    {
        $this->authorize('view', $article);

        if ($request->filled('sid') && ctype_digit((string) $request->query('sid')) && $article->isPublished()) {
            $logger->recordClick((int) $request->query('sid'), $article->id);
        }

        $query = trim((string) $request->query('q', ''));
        $stems = $query === '' ? [] : $parser->parse(mb_substr($query, 0, 200))->highlightStems();
        $cited = (string) $request->query('hl', '');

        $sections = [];
        foreach ($article->passages as $passage) {
            $sections[$passage->section_anchor] ??= [
                'anchor' => $passage->section_anchor,
                'heading' => $passage->section_heading,
                'level' => $passage->section_level,
                'passages' => [],
            ];

            $sections[$passage->section_anchor]['passages'][] = [
                'anchor' => $passage->anchor,
                'kind' => $passage->kind,
                'cited' => $cited !== '' && $passage->anchor === $cited,
                'lines' => $passage->kind === 'list'
                    ? array_map(fn ($l) => $highlighter->highlight($l, $stems), explode("\n", $passage->text))
                    : [$highlighter->highlight($passage->text, $stems)],
            ];
        }

        $citedPassage = $article->passages->firstWhere('anchor', $cited);

        return view('article', [
            'article' => $article->load(['category', 'author', 'tags']),
            'sections' => array_values($sections),
            'query' => $query,
            'citedPassage' => $citedPassage,
            'titleHtml' => $highlighter->highlight($article->title, $stems),
        ]);
    }
}
