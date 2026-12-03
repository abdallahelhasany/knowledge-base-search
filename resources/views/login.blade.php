@extends('layouts.app')
@section('title', 'Sign in')
@section('width', 'narrow')
@section('content')
    <div class="card" style="max-width:420px;margin:24px auto">
        <h1 style="font-size:24px;margin-bottom:18px">Sign in</h1>
        <form method="POST" action="{{ route('login') }}" class="stack">
            @csrf
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button class="btn" type="submit">Sign in</button>
        </form>
    </div>
@endsection
