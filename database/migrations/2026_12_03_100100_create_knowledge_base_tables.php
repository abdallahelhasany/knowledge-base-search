<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->longText('body');
            $table->unsignedInteger('body_length')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'tag_id']);
        });

        // One row per paragraph or list: the unit a citation points at.
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('section_anchor', 120);
            $table->string('section_heading', 180);
            $table->unsignedTinyInteger('section_level')->default(2);
            $table->string('anchor', 140);
            $table->string('kind', 12)->default('paragraph');
            $table->text('text');
            $table->unique(['article_id', 'position']);
            $table->unique(['article_id', 'anchor']);
        });

        // The inverted index at article level: one row per (article, stemmed term).
        Schema::create('article_terms', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('term', 64);
            $table->unsignedInteger('title_tf')->default(0);
            $table->unsignedInteger('tag_tf')->default(0);
            $table->unsignedInteger('body_tf')->default(0);
            $table->primary(['article_id', 'term']);
            $table->index('term');
        });

        Schema::create('search_queries', function (Blueprint $table) {
            $table->id();
            $table->string('query', 255);
            $table->string('normalized', 255)->index();
            $table->json('filters')->nullable();
            $table->unsignedInteger('result_count')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('search_hits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_query_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passage_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('rank');
            $table->decimal('score', 10, 4);
            $table->timestamp('clicked_at')->nullable();
            $table->index('article_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_hits');
        Schema::dropIfExists('search_queries');
        Schema::dropIfExists('article_terms');
        Schema::dropIfExists('passages');
        Schema::dropIfExists('article_tag');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
