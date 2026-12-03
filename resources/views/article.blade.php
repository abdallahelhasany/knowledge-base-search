@extends('layouts.app')
@section('title', $article->title)
@section('content')
    <div class="layout" style="grid-template-columns: minmax(0, 1fr) 240px">
        <article class="card article">
            @if ($citedPassage)
                <div class="cited-note">
                    Opened from the search <strong>{{ $query }}</strong>. The matching passage in
                    <a href="#{{ $citedPassage->anchor }}">{{ $citedPassage->section_heading }}</a> is highlighted below.
                </div>
            @endif

            <div class="meta row" style="gap:10px">
                <span class="badge">{{ $article->category->name }}</span>
                @unless ($article->isPublished())<span class="badge warn">Draft</span>@endunless
                <span>by {{ $article->author->name }}</span>
                <span>{{ ($article->published_at ?? $article->updated_at)->format('M j, Y') }}</span>
            </div>
            <h1 style="margin-top:10px">{!! $titleHtml !!}</h1>
            <div class="chips" style="margin-top:8px">
                @foreach ($article->tags as $tag)
                    <a class="chip" href="{{ route('search', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a>
                @endforeach
            </div>

            @foreach ($sections as $section)
                <section class="section" id="{{ $section['anchor'] }}">
                    @if ($section['anchor'] !== 'overview' || count($sections) > 1)
                        @if ($section['level'] === 3)<h3>{{ $section['heading'] }}</h3>@else<h2>{{ $section['heading'] }}</h2>@endif
                    @endif
                    @foreach ($section['passages'] as $passage)
                        <div class="passage {{ $passage['cited'] ? 'is-cited' : '' }}" id="{{ $passage['anchor'] }}" data-cited="{{ $passage['cited'] ? 'true' : 'false' }}">
                            @if ($passage['kind'] === 'list')
                                <ul class="list">@foreach ($passage['lines'] as $line)<li>{!! $line !!}</li>@endforeach</ul>
                            @elseif ($passage['kind'] === 'code')
                                <pre><code>{!! $passage['lines'][0] !!}</code></pre>
                            @else
                                <p>{!! $passage['lines'][0] !!}</p>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endforeach
        </article>

        <aside class="card tight" style="position:sticky;top:84px">
            <h3>On this page</h3>
            <ul class="toc" style="margin-top:10px">
                @foreach ($sections as $section)
                    <li class="{{ $section['level'] === 3 ? 'sub' : '' }}"><a href="#{{ $section['anchor'] }}">{{ $section['heading'] }}</a></li>
                @endforeach
            </ul>
            @auth
                @can('update', $article)
                    <p style="margin-top:18px"><a class="btn secondary small" href="{{ route('admin.articles.edit', $article) }}">Edit article</a></p>
                @endcan
            @endauth
        </aside>
    </div>
@endsection
