@extends('layouts.app')
@section('title', '403')
@section('content')
    <div class="error-page">
        <div class="code">403</div>
        <h1 style="margin:8px 0">You do not have access to this page.</h1>
        <p class="muted" style="margin-bottom:24px">Search the knowledge base instead.</p>
        <a class="btn" href="{{ route('home') }}">Back to search</a>
    </div>
@endsection
