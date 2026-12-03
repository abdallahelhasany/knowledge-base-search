@extends('layouts.app')
@section('title', 'Search')
@section('content')
    <section class="hero">
        <h1>Search the knowledge base</h1>
        <p>Ranked full-text search. Every result shows the matching passage and links to the exact section it came from.</p>
        <form action="{{ route('search') }}" method="GET" class="searchbox" role="search">
            <input type="search" name="q" placeholder='Try: refund window, "credit card" or webhook retries' aria-label="Search" autofocus>
            <button class="btn" type="submit">Search</button>
        </form>
        <p class="meta" style="margin-top:12px">Put words in quotes to match an exact phrase.</p>
    </section>

    <div class="grid cols-2" style="margin-top:24px">
        <div class="card">
            <h2>Browse by category</h2>
            <div class="chips" style="margin-top:14px">
                @foreach ($categories as $category)
                    <a class="chip" href="{{ route('search', ['category' => $category->slug]) }}">{{ $category->name }} ({{ $category->published_count }})</a>
                @endforeach
            </div>
            @if ($popular->isNotEmpty())
                <h2 style="margin-top:28px">Popular searches</h2>
                <div class="chips" style="margin-top:14px">
                    @foreach ($popular as $row)
                        <a class="chip" href="{{ route('search', ['q' => $row->normalized]) }}">{{ $row->normalized }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="card">
            <h2>Recently published</h2>
            <ul style="list-style:none;padding:0;margin:14px 0 0">
                @foreach ($recent as $article)
                    <li style="padding:8px 0;border-top:1px solid var(--line)">
                        <a href="{{ route('articles.show', $article) }}">{{ $article->title }}</a>
                        <div class="meta">{{ $article->category->name }} · {{ $article->published_at?->format('M j, Y') }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
