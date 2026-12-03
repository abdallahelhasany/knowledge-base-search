@extends('layouts.app')
@section('title', $article->exists ? 'Edit article' : 'New article')
@section('width', 'narrow')
@section('content')
    <h1 style="margin-bottom:20px">{{ $article->exists ? 'Edit article' : 'New article' }}</h1>
    <form method="POST" class="card stack" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
        @csrf
        @if ($article->exists) @method('PUT') @endif
        <div>
            <label for="title">Title</label>
            <input id="title" type="text" name="title" value="{{ old('title', $article->title) }}" required>
            @error('title')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid cols-2">
            <div>
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $article->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="draft" @selected(old('status', $article->status) === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $article->status) === 'published')>Published</option>
                </select>
                @error('status')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="tags">Tags (comma separated, up to 8)</label>
            <input id="tags" type="text" name="tags" value="{{ old('tags', $tags) }}">
            @error('tags')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="body">Body</label>
            <textarea id="body" name="body" required>{{ old('body', $article->body) }}</textarea>
            <p class="meta" style="margin-top:6px">Use <code>## Heading</code> for sections, a blank line between paragraphs, <code>- item</code> for lists and triple backticks for code. Each paragraph becomes a citable passage.</p>
            @error('body')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="row">
            <button class="btn" type="submit">Save and index</button>
            <a class="btn quiet" href="{{ route('admin.articles.index') }}">Cancel</a>
        </div>
    </form>
    @if ($article->exists)
        @can('delete', $article)
            <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" style="margin-top:16px" onsubmit="return confirm('Delete this article and its index entries?')">
                @csrf @method('DELETE')
                <button class="btn danger small" type="submit">Delete article</button>
            </form>
        @endcan
    @endif
@endsection
