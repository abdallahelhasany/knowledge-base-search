<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Knowledge Base Search') · Abdallah Elhasany</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="site-header">
    <div class="inner">
        <div>
            <a class="wordmark" href="{{ route('home') }}">Abdallah Elhasany</a>
            <span class="product">Knowledge Base Search</span>
        </div>
        <nav class="nav" aria-label="Main">
            <a href="{{ route('search') }}" class="{{ request()->routeIs('search') ? 'active' : '' }}">Search</a>
            @auth
                <a href="{{ route('admin.articles.index') }}" class="{{ request()->routeIs('admin.articles.*') ? 'active' : '' }}">Articles</a>
                @can('view-analytics')
                    <a href="{{ route('admin.analytics') }}" class="{{ request()->routeIs('admin.analytics') ? 'active' : '' }}">Analytics</a>
                @endcan
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn quiet small">Sign out</button></form>
            @else
                <a href="{{ route('login') }}">Sign in</a>
            @endauth
        </nav>
    </div>
</header>
<main class="container @yield('width')">
    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
<script>
document.querySelectorAll('table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
            if (td.tagName === 'TD' && heads[i] && td.colSpan < 2) { td.setAttribute('data-label', heads[i]); }
        });
    });
});
</script>
</body>
</html>
