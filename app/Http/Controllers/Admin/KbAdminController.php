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

    // ------------------------------------------------------------ import / export

    /**
     * Import articles from a Markdown file (.md/.markdown/.txt), a ZIP of Markdown files, or a JSON
     * export. Markdown files go into the chosen category, one article each; JSON restores categories
     * and articles (matched by slug, so re-importing updates).
     */
    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:md,markdown,txt,zip,json'],
            'kb_category_id' => ['nullable', 'exists:kb_categories,id'],
            'published' => ['nullable', 'boolean'],
            'replace' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $published = $request->boolean('published', true);
        $replace = $request->boolean('replace') && $ext === 'json';   // replace only makes sense for a full-KB JSON

        try {
            $userId = $request->user()->id;
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($ext, $file, $data, $published, $replace, $userId) {
                if ($replace) {   // rebuild the KB from the file — clears existing categories and articles first
                    KbArticle::query()->delete();
                    KbCategory::query()->delete();
                }

                return match ($ext) {
                    'json' => $this->importJson((string) file_get_contents($file->getRealPath()), $userId, $published),
                    'zip' => $this->importZip($file->getRealPath(), $this->requireCategory($data), $userId, $published),
                    default => $this->importMarkdown($file->getClientOriginalName(), (string) file_get_contents($file->getRealPath()), $this->requireCategory($data), $userId, $published),
                };
            });
        } catch (\RuntimeException $e) {
            return back()->with(['toast' => $e->getMessage(), 'toast_tone' => 'danger']);
        }

        return back()->with('toast', ($replace ? 'Replaced the knowledge base: ' : 'Imported ')."{$result['articles']} article(s)".($result['categories'] ? " in {$result['categories']} categor".($result['categories'] === 1 ? 'y' : 'ies') : ''));
    }

    /** Download the whole knowledge base as JSON (pairs with Import). */
    public function export(): \Symfony\Component\HttpFoundation\Response
    {
        $categories = KbCategory::with('articles')->orderBy('sort')->orderBy('name')->get()->map(fn (KbCategory $c) => [
            'name' => $c->name, 'slug' => $c->slug, 'icon' => $c->icon, 'description' => $c->description, 'sort' => $c->sort, 'published' => $c->published,
            'articles' => $c->articles->map(fn (KbArticle $a) => [
                'title' => $a->title, 'slug' => $a->slug, 'excerpt' => $a->excerpt, 'body' => $a->body, 'sort' => $a->sort, 'published' => $a->published,
            ])->values(),
        ]);

        $json = json_encode(['exported_at' => now()->toAtomString(), 'categories' => $categories], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="kb-export-'.now()->format('Y-m-d').'.json"',
        ]);
    }

    private function requireCategory(array $data): KbCategory
    {
        if (empty($data['kb_category_id'])) {
            throw new \RuntimeException('Choose a category to import Markdown files into.');
        }

        return KbCategory::findOrFail($data['kb_category_id']);
    }

    /** @return array{articles: int, categories: int} */
    private function importMarkdown(string $filename, string $contents, KbCategory $category, int $userId, bool $published): array
    {
        [$title, $body] = $this->splitTitle($contents, $filename);
        $this->upsertArticle($category->id, $title, $body, null, null, $published, $userId);

        return ['articles' => 1, 'categories' => 0];
    }

    /** @return array{articles: int, categories: int} */
    private function importZip(string $path, KbCategory $category, int $userId, bool $published): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('The file is not a valid ZIP archive.');
        }
        if ($zip->numFiles > 500) {
            throw new \RuntimeException('That ZIP has too many files.');
        }
        $count = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (str_ends_with($name, '/') || ! preg_match('/\.(md|markdown|txt)$/i', $name) || str_contains($name, '..')) {
                    continue;
                }
                $contents = (string) $zip->getFromIndex($i, 2 * 1024 * 1024);
                [$title, $body] = $this->splitTitle($contents, basename($name));
                $this->upsertArticle($category->id, $title, $body, null, null, $published, $userId);
                $count++;
            }
        } finally {
            $zip->close();
        }
        if ($count === 0) {
            throw new \RuntimeException('No Markdown (.md) files were found in that ZIP.');
        }

        return ['articles' => $count, 'categories' => 0];
    }

    /**
     * JSON import. Accepts this app's export (categories with nested articles) and the richer LabelDesk
     * schema (a flat top-level "articles" array that references a category by id, with "body_markdown" /
     * "summary"). Categories are matched by id/slug, articles by slug, so re-importing updates.
     *
     * @return array{articles: int, categories: int}
     */
    private function importJson(string $raw, int $userId, bool $published): array
    {
        $data = json_decode($raw, true);
        if (! is_array($data) || ! is_array($data['categories'] ?? null)) {
            throw new \RuntimeException('That JSON isn’t a knowledge-base export (expected a "categories" array).');
        }

        $articles = 0;
        $categories = 0;
        $byRef = [];   // category id / slug => KbCategory, so flat articles can resolve their category

        foreach ($data['categories'] as $cat) {
            if (! is_array($cat) || empty($cat['name'])) {
                continue;
            }
            $ref = $cat['slug'] ?? $cat['id'] ?? null;
            $slug = $ref ? Str::slug((string) $ref) : $this->uniqueSlug(KbCategory::class, $cat['name'], null);
            // Reuse a matching category (by slug, or by name from an earlier import) so re-importing never duplicates.
            $category = KbCategory::where('slug', $slug)->first() ?? KbCategory::where('name', $cat['name'])->first();
            $wasNew = ! $category;
            $category ??= new KbCategory(['slug' => $slug]);
            $category->fill([
                'name' => $cat['name'], 'icon' => $cat['icon'] ?? ($category->icon ?: 'book'),
                'description' => $cat['description'] ?? $category->description, 'sort' => (int) ($cat['sort'] ?? $category->sort ?? 0),
                'published' => (bool) ($cat['published'] ?? ($wasNew ? true : $category->published)),
            ])->save();
            $categories += $wasNew ? 1 : 0;
            foreach (array_filter([$cat['id'] ?? null, $cat['slug'] ?? null, $slug, $category->slug]) as $key) {
                $byRef[(string) $key] = $category;
            }
            // Nested articles (this app's export format).
            foreach ((array) ($cat['articles'] ?? []) as $art) {
                $articles += $this->importJsonArticle($art, $category, $userId, $published) ? 1 : 0;
            }
        }

        // Flat top-level articles (LabelDesk schema): resolve the category by its reference.
        foreach ((array) ($data['articles'] ?? []) as $art) {
            if (! is_array($art)) {
                continue;
            }
            $ref = $art['category'] ?? $art['category_id'] ?? $art['category_slug'] ?? $art['kb_category'] ?? null;
            $category = ($ref !== null ? ($byRef[(string) $ref] ?? $byRef[Str::slug((string) $ref)] ?? null) : null)
                ?? ($byRef['uncategorized'] ??= KbCategory::firstOrCreate(['slug' => 'uncategorized'], ['name' => 'Uncategorized', 'icon' => 'book', 'published' => true]));
            $articles += $this->importJsonArticle($art, $category, $userId, $published) ? 1 : 0;
        }

        if ($articles === 0 && $categories === 0) {
            throw new \RuntimeException('Nothing to import — no categories or articles were found.');
        }

        return ['articles' => $articles, 'categories' => $categories];
    }

    /** One article from a JSON entry, tolerant of field names (body/body_markdown/content, excerpt/summary). */
    private function importJsonArticle(mixed $art, KbCategory $category, int $userId, bool $published): bool
    {
        if (! is_array($art) || empty($art['title'])) {
            return false;
        }
        $body = $art['body'] ?? $art['body_markdown'] ?? $art['content'] ?? null;
        if ($body === null || trim((string) $body) === '') {
            return false;
        }
        $this->upsertArticle($category->id, (string) $art['title'], (string) $body, $art['excerpt'] ?? $art['summary'] ?? null,
            $art['slug'] ?? null, (bool) ($art['published'] ?? $published), $userId, (int) ($art['sort'] ?? 0));

        return true;
    }

    private function upsertArticle(int $categoryId, string $title, string $body, ?string $excerpt, ?string $slug, bool $published, int $userId, int $sort = 0): void
    {
        $slug = $slug && KbArticle::where('slug', $slug)->exists()
            ? $slug                                              // existing slug: update it in place
            : ($slug ?? $this->uniqueSlug(KbArticle::class, $title, null));

        KbArticle::updateOrCreate(['slug' => $slug], [
            'kb_category_id' => $categoryId, 'title' => Str::limit($title, 200, ''), 'excerpt' => $excerpt ? Str::limit($excerpt, 500, '') : null,
            'body' => $body, 'published' => $published, 'sort' => $sort, 'updated_by' => $userId,
        ]);
    }

    /** Title from the first "# Heading" (removed from the body) or the file name; returns [title, body]. */
    private function splitTitle(string $contents, string $filename): array
    {
        $contents = trim(str_replace("\r\n", "\n", $contents));
        if (preg_match('/^#\s+(.+)$/m', $contents, $m) && str_starts_with($contents, '#')) {
            $body = trim(preg_replace('/^#\s+.+$/m', '', $contents, 1));

            return [trim($m[1]), $body];
        }
        $name = Str::of(pathinfo($filename, PATHINFO_FILENAME))->replace(['-', '_'], ' ')->trim()->title();

        return [(string) ($name ?: 'Imported article'), $contents];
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
