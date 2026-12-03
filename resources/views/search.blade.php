@extends('layouts.app')
@section('title', $q !== '' ? $q : 'Search')
@section('content')
    @php
        $current = request()->only('q', 'category', 'tag', 'author');
    @endphp
    <form action="{{ route('search') }}" method="GET" class="searchbox" role="search" style="margin-bottom:24px">
        <input type="search" name="q" value="{{ $q }}" placeholder='Search, or "exact phrase"' aria-label="Search">
        @foreach (['category', 'tag', 'author'] as $keep)
            @if (request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
        @endforeach
        <button class="btn" type="submit">Search</button>
    </form>

    @if ($errors->any())
        <div class="card" style="border-color:var(--danger)"><p class="error">{{ $errors->first() }}</p></div>
    @else
        <div class="layout">
            <aside class="card facet" aria-label="Filters">
                @foreach (['categories' => ['Category', 'category'], 'tags' => ['Tag', 'tag'], 'authors' => ['Author', 'author']] as $group => [$label, $param])
                    @if (! empty($results->facets[$group]))
                        <h3>{{ $label }}</h3>
                        <ul>
                            @foreach ($results->facets[$group] as $facet)
                                @php $active = (string) request($param) === (string) $facet['key']; @endphp
                                <li class="{{ $active ? 'active' : '' }}">
                                    <a href="{{ route('search', $active ? array_diff_key($current, [$param => 1]) : array_merge($current, [$param => $facet['key']])) }}">{{ $facet['label'] }}</a>
                                    <span class="count">{{ $facet['count'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
                @if (empty($results->facets['categories']))
                    <p class="meta">Filters appear once a search has matches.</p>
                @endif
            </aside>

            <section>
                @if ($results->query->isEmpty() && ! $results->browse)
                    <div class="empty">Type a word or an exact "phrase" to search.</div>
                @elseif ($results->query->isEmpty())
                    <p class="meta" style="margin-bottom:12px">{{ $results->total }} {{ Str::plural('article', $results->total) }} in this filter</p>
                @else
                    <p class="meta" style="margin-bottom:12px">
                        {{ $results->total }} {{ Str::plural('result', $results->total) }} for <strong>{{ $q }}</strong>, best match first
                    </p>
                @endif

                @forelse ($results->results as $result)
                    <article class="card result">
                        <h2><a href="{{ $result->url }}">{!! $result->titleHtml !!}</a></h2>
                        <div class="meta row" style="gap:10px">
                            <span class="badge">{{ $result->article->category->name }}</span>
                            @if (! $results->browse)
                                <span class="score" title="Relevance score">Score {{ number_format($result->score, 2) }}</span>
                                <span>matched in {{ implode(', ', $result->matchedIn) }}</span>
                            @endif
                            <span>by {{ $result->article->author->name }}</span>
                        </div>
                        @if ($result->snippetHtml !== '')
                            <p class="snippet">{!! $result->snippetHtml !!}</p>
                        @endif
                        @if ($result->passage)
                            <div class="citation">
                                Cited from
                                <a href="{{ $result->url }}">{{ $result->article->title }} &rsaquo; {{ $result->passage->section_heading }}</a>
                                <span class="muted">(#{{ $result->passage->anchor }})</span>
                            </div>
                        @endif
                    </article>
                @empty
                    @if (! $results->query->isEmpty() || $results->browse && ! $results->filters->isEmpty())
                        <div class="empty">
                            <strong>No articles matched.</strong><br>
                            Try fewer words, check the spelling, or remove a filter. This search was recorded so we can write the missing article.
                        </div>
                    @endif
                @endforelse

                {{ $paginator->links('partials.pagination') }}
            </section>
        </div>
    @endif
@endsection
