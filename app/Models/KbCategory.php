<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A knowledge-base section (e.g. Getting started, Updating, Add-ons). */
class KbCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function articles(): HasMany
    {
        return $this->hasMany(KbArticle::class)->orderBy('sort')->orderBy('title');
    }

    public function publishedArticles(): HasMany
    {
        return $this->articles()->where('published', true);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('published', true)->orderBy('sort')->orderBy('name');
    }
}
