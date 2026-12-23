@php $editing = (bool) $article; @endphp
<x-layouts.app area="admin" :title="$editing ? 'Edit article' : 'New article'" subtitle="Markdown. Headings, lists, tables, code blocks and links all work.">
    <x-slot:eyebrow><a href="{{ route('admin.kb') }}" class="hover:text-white">Admin · Knowledge base</a></x-slot:eyebrow>
    <x-slot:actions>
        @if ($editing)
            <a href="{{ config('support.domain') ? '//'.config('support.domain').'/'.$article->category->slug.'/'.$article->slug : url('/support/'.$article->category->slug.'/'.$article->slug) }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="globe" class="size-3.5"/> View</a>
        @endif
    </x-slot:actions>

    <form method="POST" action="{{ $editing ? route('admin.kb.update', $article) : route('admin.kb.store') }}" class="grid max-w-5xl gap-5 lg:grid-cols-[1fr_300px]">
        @csrf @if ($editing)@method('PUT')@endif

        <div class="space-y-4">
            <div class="card card-pad space-y-4">
                <div><label class="label" for="title">Title</label><input id="title" name="title" value="{{ old('title', $article?->title) }}" class="input text-lg" required>@error('title')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="excerpt">Excerpt <span class="text-ink-500">(optional — shown in listings and search)</span></label><input id="excerpt" name="excerpt" value="{{ old('excerpt', $article?->excerpt) }}" maxlength="500" class="input text-sm"></div>
            </div>
            <div class="card card-pad">
                <label class="label" for="body">Body (Markdown)</label>
                <textarea id="body" name="body" rows="24" class="input mt-1 font-mono text-[13px] leading-relaxed" required placeholder="## Overview&#10;&#10;Write the guide here.&#10;&#10;```bash&#10;php artisan labeldesk:upgrade&#10;```">{{ old('body', $article?->body) }}</textarea>
                @error('body')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="space-y-4">
            <div class="card card-pad space-y-4">
                <div><label class="label" for="kb_category_id">Category</label>
                    <select id="kb_category_id" name="kb_category_id" class="input" required>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('kb_category_id', $article?->kb_category_id ?? $categories->firstWhere('slug', $presetCategory)?->id) == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    @if ($categories->isEmpty())<p class="mt-1 text-xs text-amber-glow">Add a category first.</p>@endif</div>
                <div><label class="label" for="slug">URL slug <span class="text-ink-500">(auto if blank)</span></label><input id="slug" name="slug" value="{{ old('slug', $article?->slug) }}" class="input font-mono text-sm" placeholder="install-labeldesk">@error('slug')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="sort">Sort order</label><input id="sort" type="number" name="sort" value="{{ old('sort', $article?->sort ?? 0) }}" class="input font-mono"></div>
                <label class="flex items-center gap-2 text-sm text-ink-200"><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1" @checked(old('published', $article?->published ?? true)) class="size-4 accent-volt-500"> Published</label>
            </div>
            <div class="flex flex-col gap-2">
                <button class="btn btn-primary w-full">{{ $editing ? 'Save article' : 'Create article' }}</button>
                @if ($editing)
                    <button form="del-article" class="btn btn-ghost w-full !text-coral-400">Delete article</button>
                @endif
            </div>
        </div>
    </form>
    @if ($editing)
        <form id="del-article" method="POST" action="{{ route('admin.kb.destroy', $article) }}" class="hidden" onsubmit="return confirm('Delete “{{ $article->title }}”?')">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
