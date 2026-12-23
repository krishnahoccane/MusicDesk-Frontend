<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public knowledge base on the support site (support.musicdesk.tech). */
class KbController extends Controller
{
    public function index(): View
    {
        return view('support.kb.index', [
            'categories' => KbCategory::published()->withCount(['publishedArticles as articles_count'])
                ->with(['publishedArticles' => fn ($q) => $q->orderBy('sort')->orderBy('title')->limit(5)])->get(),
            'popular' => KbArticle::published()->with('category')->orderByDesc('views')->limit(6)->get(),
        ]);
    }

    public function category(KbCategory $category): View
    {
        abort_unless($category->published, 404);

        return view('support.kb.category', [
            'category' => $category,
            'articles' => $category->publishedArticles()->get(),
            'categories' => KbCategory::published()->get(),
        ]);
    }

    public function article(KbCategory $category, KbArticle $article): View
    {
        abort_unless($category->published && $article->published && $article->kb_category_id === $category->id, 404);
        $article->incrementQuietly('views');

        return view('support.kb.article', [
            'category' => $category,
            'article' => $article,
            'related' => $category->publishedArticles()->whereKeyNot($article->id)->limit(5)->get(),
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $results = $term === '' ? collect() : KbArticle::published()->search($term)->with('category')->orderByDesc('views')->limit(30)->get();

        return view('support.kb.search', ['term' => $term, 'results' => $results]);
    }
}
