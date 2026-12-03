<?php

namespace App\Search;

use App\Models\Article;
use App\Models\Passage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Runs a search end to end: parse, match every term (AND), verify phrases,
 * rank, filter, build snippets and citations, and log the query.
 *
 * Matching and ranking read only the article_terms index table, so the
 * query path is plain SQL and behaves the same on sqlite and MySQL.
 */
final class SearchService
{
    public const PER_PAGE = 10;

    public function __construct(
        private readonly QueryParser $parser,
        private readonly Analyzer $analyzer,
        private readonly Ranker $ranker,
        private readonly PhraseMatcher $phrases,
        private readonly Highlighter $highlighter,
        private readonly SnippetBuilder $snippets,
        private readonly SearchLogger $logger,
    ) {}

    public function search(string $raw, ?SearchFilters $filters = null, int $page = 1, ?User $user = null, bool $record = true): SearchResults
    {
        $filters ??= new SearchFilters;
        $page = max(1, $page);
        $query = $this->parser->parse($raw);

        if ($query->isEmpty()) {
            return $this->browse($query, $filters, $page);
        }

        $stats = $this->stats($query->requiredTerms);
        $documents = $this->matchingDocuments($query->requiredTerms);
        $phraseHits = [];

        if ($query->phrases !== [] && $documents !== []) {
            [$documents, $phraseHits] = $this->applyPhrases($query, $documents);
        }

        $meta = $this->articleMeta(array_keys($documents));
        $facets = $this->facets($meta);
        $documents = array_filter($documents, fn ($_, $id) => $this->passesFilters($meta[$id], $filters), ARRAY_FILTER_USE_BOTH);

        $ranked = $this->ranker->rank($query->requiredTerms, $documents, $stats);
        $total = count($ranked);
        $pageIds = array_slice(array_keys($ranked), ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $results = $this->buildResults($query, $pageIds, $ranked, $meta, $documents, $stats, $phraseHits);

        $searchId = null;
        if ($record && $page === 1) {
            $searchId = $this->logger->record($query, $filters, $total, $results, $user)->id;
        }

        return new SearchResults($query, $filters, $this->withUrls($results, $query, $searchId), $total, $page, self::PER_PAGE, $facets, $searchId);
    }

    /** @param  list<string>  $terms */
    private function stats(array $terms): CorpusStats
    {
        $count = Article::query()->published()->count();
        $average = (float) Article::query()->published()->avg('body_length');

        $df = [];
        if ($terms !== []) {
            $df = DB::table('article_terms as t')
                ->join('articles as a', 'a.id', '=', 't.article_id')
                ->where('a.status', Article::STATUS_PUBLISHED)
                ->whereIn('t.term', $terms)
                ->groupBy('t.term')
                ->select('t.term', DB::raw('count(*) as df'))
                ->pluck('df', 'term')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        return new CorpusStats($count, $average, $df);
    }

    /**
     * Published articles that contain every required term.
     *
     * @param  list<string>  $terms
     * @return array<int, DocumentTerms>
     */
    private function matchingDocuments(array $terms): array
    {
        if ($terms === []) {
            return Article::query()->published()->pluck('body_length', 'id')
                ->map(fn ($length) => new DocumentTerms(bodyLength: (int) $length))->all();
        }

        $rows = DB::table('article_terms as t')
            ->join('articles as a', 'a.id', '=', 't.article_id')
            ->where('a.status', Article::STATUS_PUBLISHED)
            ->whereIn('t.term', $terms)
            ->get(['t.article_id', 't.term', 't.title_tf', 't.tag_tf', 't.body_tf', 'a.body_length']);

        $documents = [];
        foreach ($rows->groupBy('article_id') as $articleId => $termRows) {
            if ($termRows->count() !== count($terms)) {
                continue;
            }

            $documents[(int) $articleId] = new DocumentTerms(
                titleTf: $termRows->pluck('title_tf', 'term')->map(fn ($v) => (int) $v)->all(),
                tagTf: $termRows->pluck('tag_tf', 'term')->map(fn ($v) => (int) $v)->all(),
                bodyTf: $termRows->pluck('body_tf', 'term')->map(fn ($v) => (int) $v)->all(),
                bodyLength: (int) $termRows->first()->body_length,
            );
        }

        return $documents;
    }

    /**
     * Keep only articles where every phrase occurs verbatim in the title or in
     * a passage (or section heading).
     *
     * @param  array<int, DocumentTerms>  $documents
     * @return array{0: array<int, DocumentTerms>, 1: array<int, array<int, bool>>}
     */
    private function applyPhrases(ParsedQuery $query, array $documents): array
    {
        $titles = Article::query()->whereIn('id', array_keys($documents))->pluck('title', 'id');
        $passages = Passage::query()->whereIn('article_id', array_keys($documents))->get()->groupBy('article_id');

        $kept = [];
        $passageHits = [];

        foreach ($documents as $id => $document) {
            $allFound = true;
            foreach ($query->phrases as $phrase) {
                $found = $this->phrases->contains($titles[$id] ?? '', $phrase);
                foreach ($passages->get($id, collect()) as $passage) {
                    if ($this->phrases->contains($passage->text, $phrase) || $this->phrases->contains($passage->section_heading, $phrase)) {
                        $passageHits[$id][$passage->id] = ($passageHits[$id][$passage->id] ?? 0) + 1;
                        $found = true;
                    }
                }
                if (! $found) {
                    $allFound = false;
                    break;
                }
            }

            if ($allFound) {
                $kept[$id] = $document;
            } else {
                unset($passageHits[$id]);
            }
        }

        return [$kept, $passageHits];
    }

    /** @return Collection<int, Article> */
    private function articleMeta(array $ids): Collection
    {
        return Article::query()->with(['category', 'author', 'tags'])->whereIn('id', $ids)->get()->keyBy('id');
    }

    private function passesFilters(Article $article, SearchFilters $filters): bool
    {
        if ($filters->category !== null && $article->category->slug !== $filters->category) {
            return false;
        }
        if ($filters->tag !== null && ! $article->tags->contains('slug', $filters->tag)) {
            return false;
        }
        if ($filters->author !== null && $article->user_id !== $filters->author) {
            return false;
        }

        return true;
    }

    /** @return array{categories: list<array>, tags: list<array>, authors: list<array>} */
    private function facets(Collection $articles): array
    {
        $categories = $articles->groupBy('category_id')->map(fn ($g) => [
            'key' => $g->first()->category->slug, 'label' => $g->first()->category->name, 'count' => $g->count(),
        ])->sortByDesc('count')->values()->all();

        $tags = $articles->flatMap(fn ($a) => $a->tags)->groupBy('id')->map(fn ($g) => [
            'key' => $g->first()->slug, 'label' => $g->first()->name, 'count' => $g->count(),
        ])->sortByDesc('count')->values()->all();

        $authors = $articles->groupBy('user_id')->map(fn ($g) => [
            'key' => (string) $g->first()->user_id, 'label' => $g->first()->author->name, 'count' => $g->count(),
        ])->sortByDesc('count')->values()->all();

        return ['categories' => $categories, 'tags' => $tags, 'authors' => $authors];
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, float>  $ranked
     * @param  array<int, array<int, int>>  $phraseHits
     * @return list<SearchResult>
     */
    private function buildResults(ParsedQuery $query, array $ids, array $ranked, Collection $meta, array $documents, CorpusStats $stats, array $phraseHits): array
    {
        $stems = $query->highlightStems();
        $passages = Passage::query()->whereIn('article_id', $ids)->orderBy('position')->get()->groupBy('article_id');
        $results = [];

        foreach ($ids as $id) {
            $article = $meta[$id];
            $document = $documents[$id];
            $best = $this->bestPassage($query, $passages->get($id, collect()), $stats, $phraseHits[$id] ?? []);

            $matchedIn = [];
            foreach (['title' => $document->titleTf, 'tags' => $document->tagTf, 'body' => $document->bodyTf] as $field => $tf) {
                if (array_intersect($query->requiredTerms, array_keys(array_filter($tf))) !== []) {
                    $matchedIn[] = $field;
                }
            }

            $results[] = new SearchResult(
                article: $article,
                score: $ranked[$id],
                titleHtml: $this->highlighter->highlight($article->title, $stems),
                snippetHtml: $best ? $this->snippets->build($best->text, $stems) : '',
                passage: $best,
                matchedIn: $matchedIn,
            );
        }

        return $results;
    }

    /** The passage that best explains why the article matched. */
    private function bestPassage(ParsedQuery $query, Collection $passages, CorpusStats $stats, array $phraseHits): ?Passage
    {
        $best = null;
        $bestScore = -1.0;

        foreach ($passages as $passage) {
            $score = $this->ranker->passageScore($query->requiredTerms, $passage->text, $passage->section_heading, $this->analyzer, $stats);
            $score += 100 * ($phraseHits[$passage->id] ?? 0);
            if ($score > $bestScore) {
                $best = $passage;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * @param  list<SearchResult>  $results
     * @return list<SearchResult>
     */
    private function withUrls(array $results, ParsedQuery $query, ?int $searchId): array
    {
        return array_map(function (SearchResult $result) use ($query, $searchId) {
            $anchor = $result->citationAnchor();
            $params = array_filter([
                'article' => $result->article->slug,
                'q' => trim($query->raw),
                'hl' => $anchor,
                'sid' => $searchId,
            ], fn ($v) => $v !== null && $v !== '');

            return $result->withUrl(route('articles.show', $params).($anchor ? '#'.$anchor : ''));
        }, $results);
    }

    /** Filters-only listing: newest first, no scores, never logged as a search. */
    private function browse(ParsedQuery $query, SearchFilters $filters, int $page): SearchResults
    {
        if ($filters->isEmpty()) {
            return new SearchResults($query, $filters, [], 0, $page, self::PER_PAGE, ['categories' => [], 'tags' => [], 'authors' => []], null, true);
        }

        $articles = Article::query()->published()->with(['category', 'author', 'tags'])->orderByDesc('published_at')->orderBy('id')->get()
            ->filter(fn (Article $a) => $this->passesFilters($a, $filters))->values();

        $slice = $articles->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $passages = Passage::query()->whereIn('article_id', $slice->pluck('id'))->orderBy('position')->get()->groupBy('article_id');

        $results = $slice->map(function (Article $article) use ($passages) {
            $first = $passages->get($article->id, collect())->first();

            return (new SearchResult($article, 0.0, e($article->title), $first ? $this->snippets->build($first->text, []) : '', $first, []))
                ->withUrl(route('articles.show', ['article' => $article->slug]));
        })->values()->all();

        return new SearchResults($query, $filters, $results, $articles->count(), $page, self::PER_PAGE, $this->facets($articles->keyBy('id')), null, true);
    }
}
