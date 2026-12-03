<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SearchQuery extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['query', 'normalized', 'filters', 'result_count', 'user_id'];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    public function hits(): HasMany
    {
        return $this->hasMany(SearchHit::class);
    }
}
