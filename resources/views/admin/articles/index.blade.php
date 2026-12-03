@extends('layouts.app')
@section('title', 'Articles')
@section('content')
    <div class="row" style="justify-content:space-between;margin-bottom:20px">
        <h1>Articles</h1>
        <a class="btn" href="{{ route('admin.articles.create') }}">New article</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Status</th><th class="num">Index terms</th><th></th></tr></thead>
            <tbody>
            @forelse ($articles as $article)
                <tr>
                    <td><a href="{{ route('articles.show', $article) }}">{{ $article->title }}</a></td>
                    <td>{{ $article->category->name }}</td>
                    <td>{{ $article->author->name }}</td>
                    <td><span class="badge {{ $article->isPublished() ? 'ok' : 'neutral' }}">{{ ucfirst($article->status) }}</span></td>
                    <td class="num">{{ number_format($article->body_length) }}</td>
                    <td class="num">
                        <a href="{{ route('admin.articles.searches', $article) }}">Found via</a> ·
                        <a href="{{ route('admin.articles.edit', $article) }}">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">No articles yet.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $articles->links('partials.pagination') }}
@endsection
