<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Manage the knowledge base shown on the support site. */
class KbAdminController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.kb.index', [
            'categories' => KbCategory::withCount('articles')->orderBy('sort')->orderBy('name')->get(),
            'articles' => KbArticle::with('category')
                ->when($request->query('category'), fn ($q, $c) => $q->whereHas('category', fn ($x) => $x->where('slug', $c)))
                ->when(trim((string) $request->query('q')), fn ($q, $term) => $q->search($term))
                ->orderByDesc('updated_at')->paginate(20)->withQueryString(),
            'filter' => $request->query('category'),
        ]);
    }

    public function edit(Request $request, ?KbArticle $article = null): View
    {
        return view('admin.kb.edit', [
            'article' => $article,
            'categories' => KbCategory::orderBy('sort')->orderBy('name')->get(),
            'presetCategory' => $request->query('category'),
        ]);
    }

    // ------------------------------------------------------------ categories

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $this->categoryData($request, null);
        KbCategory::create($data);

        return back()->with('toast', "Category “{$data['name']}” added");
    }

    public function updateCategory(Request $request, KbCategory $category): RedirectResponse
    {
        $category->update($this->categoryData($request, $category));

        return back()->with('toast', 'Category updated');
    }

    public function destroyCategory(KbCategory $category): RedirectResponse
    {
        $count = $category->articles()->count();
        $category->delete();

        return back()->with('toast', "Category deleted".($count ? " with {$count} article(s)" : ''));
    }

    private function categoryData(Request $request, ?KbCategory $category): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'alpha_dash', 'max:80', Rule::unique('kb_categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug(KbCategory::class, $data['name'], $category?->id);
        $data['icon'] = $data['icon'] ?: 'book';
        $data['published'] = $request->boolean('published', true);

        return $data;
    }

    // ------------------------------------------------------------ articles

    public function store(Request $request): RedirectResponse
    {
        $article = KbArticle::create($this->articleData($request, null));

        return redirect()->route('admin.kb.edit', $article)->with('toast', 'Article created');
    }

    public function update(Request $request, KbArticle $article): RedirectResponse
    {
        $article->update($this->articleData($request, $article));

        return redirect()->route('admin.kb.edit', $article)->with('toast', 'Article saved');
    }

    public function destroy(KbArticle $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('admin.kb')->with('toast', 'Article deleted');
    }

    private function articleData(Request $request, ?KbArticle $article): array
    {
        $data = $request->validate([
            'kb_category_id' => ['required', 'exists:kb_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'alpha_dash', 'max:200', Rule::unique('kb_articles', 'slug')->ignore($article?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug(KbArticle::class, $data['title'], $article?->id);
        $data['published'] = $request->boolean('published', true);
        $data['updated_by'] = $request->user()->id;

        return $data;
    }

    private function uniqueSlug(string $model, string $from, ?int $ignore): string
    {
        $base = Str::slug($from) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
