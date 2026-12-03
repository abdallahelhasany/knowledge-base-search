@extends('layouts.app')
@section('title', 'Found via')
@section('content')
    <p class="meta"><a href="{{ route('admin.articles.index') }}">Articles</a> &rsaquo; {{ $article->title }}</p>
    <h1 style="margin:6px 0 20px">Found via these searches</h1>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Search</th><th class="num">Times shown</th><th class="num">Best rank</th><th class="num">Clicks</th><th>Last</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td><a href="{{ route('search', ['q' => $row->normalized]) }}">{{ $row->normalized }}</a></td>
                    <td class="num">{{ $row->appearances }}</td>
                    <td class="num">{{ $row->best_rank }}</td>
                    <td class="num">{{ $row->clicks }}</td>
                    <td class="meta">{{ \Illuminate\Support\Carbon::parse($row->last_at)->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">No search has surfaced this article yet.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
