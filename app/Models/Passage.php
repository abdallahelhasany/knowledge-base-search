<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Passage extends Model
{
    public $timestamps = false;

    protected $fillable = ['article_id', 'position', 'section_anchor', 'section_heading', 'section_level', 'anchor', 'kind', 'text'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
