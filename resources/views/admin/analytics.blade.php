@extends('layouts.app')
@section('title', 'Search analytics')
@section('content')
    <div class="row" style="justify-content:space-between;margin-bottom:20px">
        <h1>Search analytics</h1>
        <div class="chips">
            @foreach ([7, 30, 90] as $range)
                <a class="chip {{ $days === $range ? 'active' : '' }}" href="{{ route('admin.analytics', ['days' => $range]) }}">Last {{ $range }} days</a>
            @endforeach
        </div>
    </div>

    <div class="grid cols-4" style="margin-bottom:16px">
        <div class="card tight"><div class="meta">Searches</div><div class="stat">{{ number_format($summary['searches']) }}</div></div>
        <div class="card tight"><div class="meta">Distinct queries</div><div class="stat">{{ number_format($summary['distinct']) }}</div></div>
        <div class="card tight"><div class="meta">Zero-result searches</div><div class="stat">{{ number_format($summary['zero']) }}</div></div>
        <div class="card tight"><div class="meta">Zero-result rate</div><div class="stat">{{ $summary['zero_rate'] }}%</div></div>
    </div>

    <div class="grid cols-2">
        <div>
            <h2 style="margin-bottom:12px">Most frequent queries</h2>
            <div class="table-wrap"><table>
                <thead><tr><th>Query</th><th class="num">Searches</th></tr></thead>
                <tbody>
                @forelse ($top as $row)
                    <tr><td><a href="{{ route('search', ['q' => $row->normalized]) }}">{{ $row->normalized }}</a></td><td class="num">{{ $row->searches }}</td></tr>
                @empty
                    <tr><td colspan="2"><div class="empty">No searches yet.</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div>
            <h2 style="margin-bottom:12px">Zero-result queries <span class="muted" style="font-weight:400;font-size:14px">(articles to write)</span></h2>
            <div class="table-wrap"><table>
                <thead><tr><th>Query</th><th class="num">Searches</th></tr></thead>
                <tbody>
                @forelse ($zero as $row)
                    <tr><td>{{ $row->normalized }}</td><td class="num">{{ $row->searches }}</td></tr>
                @empty
                    <tr><td colspan="2"><div class="empty">Every search found something.</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <h2 style="margin:28px 0 12px">Most surfaced articles</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Article</th><th class="num">Times shown</th><th class="num">Clicks</th><th></th></tr></thead>
        <tbody>
        @forelse ($reach as $row)
            <tr>
                <td><a href="{{ route('articles.show', $row->slug) }}">{{ $row->title }}</a></td>
                <td class="num">{{ $row->appearances }}</td>
                <td class="num">{{ $row->clicks }}</td>
                <td class="num"><a href="{{ route('admin.articles.searches', $row->slug) }}">Found via</a></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty">Nothing yet.</div></td></tr>
        @endforelse
        </tbody>
    </table></div>

    <form method="POST" action="{{ route('admin.reindex') }}" style="margin-top:24px">
        @csrf
        <button class="btn secondary small" type="submit">Rebuild the search index</button>
    </form>
@endsection
