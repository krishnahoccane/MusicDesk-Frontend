<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A knowledge-base article (Markdown body), shown on the support site and managed in the admin. */
class KbArticle extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'views' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KbCategory::class, 'kb_category_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('published', true);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $q : $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
            ->orWhere('excerpt', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
    }

    /** Rendered HTML from the Markdown body. */
    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** A plain-text summary for listings and meta descriptions. */
    public function summary(int $length = 160): string
    {
        $text = $this->excerpt ?: trim(preg_replace('/\s+/', ' ', strip_tags(Str::markdown($this->body))));

        return Str::limit($text, $length);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags(Str::markdown($this->body))) / 200));
    }
}
