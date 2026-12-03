<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = ['category_id', 'user_id', 'title', 'slug', 'status', 'body', 'body_length', 'published_at', 'indexed_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'indexed_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class)->orderBy('position');
    }

    public function searchHits(): HasMany
    {
        return $this->hasMany(SearchHit::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('articles.status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
