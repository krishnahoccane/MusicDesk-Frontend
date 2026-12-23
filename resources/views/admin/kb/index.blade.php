<x-layouts.app area="admin" title="Knowledge base" subtitle="Articles shown on the support site. Written in Markdown and searchable by customers.">
    <x-slot:eyebrow>Admin · Storefront</x-slot:eyebrow>
    <x-slot:actions>
        <a href="{{ config('support.domain') ? '//'.config('support.domain') : url('/support') }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="globe" class="size-3.5"/> View support site</a>
        <a href="{{ route('admin.kb.export') }}" class="btn btn-ghost btn-sm"><x-icon name="download" class="size-3.5"/> Export</a>
        <button type="button" class="btn btn-outline btn-sm" @click="$dispatch('open-kb-import')"><x-icon name="upload" class="size-3.5"/> Import</button>
        <a href="{{ route('admin.kb.create', ['category' => $filter]) }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-3.5"/> New article</a>
    </x-slot:actions>

    {{-- Import --}}
    <x-modal event="open-kb-import" title="Import articles" subtitle="Add articles from Markdown files or restore a JSON export." width="max-w-lg">
        <form method="POST" action="{{ route('admin.kb.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4"
              x-data="{ json: false, onPick(e) { const n = (e.target.files[0]?.name || '').toLowerCase(); this.json = n.endsWith('.json') } }">
            @csrf
            <div>
                <label class="label" for="kb_file">File</label>
                <input id="kb_file" type="file" name="file" accept=".md,.markdown,.txt,.zip,.json" required @change="onPick"
                       class="block w-full text-sm text-ink-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-white">
                <p class="mt-1.5 text-[11px] text-ink-500">
                    <b class="text-ink-300">Markdown</b> (.md / .markdown / .txt) — one article, title from its first <span class="font-mono"># heading</span> or the file name.<br>
                    <b class="text-ink-300">ZIP</b> of Markdown files — one article each.<br>
                    <b class="text-ink-300">JSON</b> — a knowledge-base export (categories + articles, matched by slug so it updates).
                </p>
            </div>
            <div x-show="! json" x-cloak>
                <label class="label" for="kb_import_category">Import Markdown into</label>
                <select id="kb_import_category" name="kb_category_id" class="input">
                    <option value="">— choose a category —</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filter === $c->slug)>{{ $c->name }}</option>@endforeach
                </select>
                <p class="mt-1 text-[11px] text-ink-500">Not needed for a JSON export (its categories are used).</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-ink-200"><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1" checked class="size-4 accent-volt-500"> Publish imported articles</label>
            <div x-show="json" x-cloak class="rounded-xl border border-coral-500/25 bg-coral-500/[0.06] p-3">
                <label class="flex items-start gap-2 text-sm text-ink-200"><input type="hidden" name="replace" value="0"><input type="checkbox" name="replace" value="1" class="mt-0.5 size-4 accent-coral-500">
                    <span><span class="font-medium text-white">Replace the whole knowledge base</span><span class="block text-xs text-ink-400">Deletes every existing category and article first, then imports fresh from this file. Use this to clear duplicates from earlier imports. Can’t be undone — export a backup first.</span></span></label>
            </div>
            <div class="flex justify-end gap-2 border-t hairline pt-4">
                <button type="button" class="btn btn-ghost" @click="open = false">Cancel</button>
                <button class="btn btn-primary"><x-icon name="upload" class="size-3.5"/> Import</button>
            </div>
        </form>
    </x-modal>

    <div class="grid gap-5 lg:grid-cols-[300px_1fr]">
        {{-- Categories --}}
        <div class="space-y-4">
            <div class="card">
                <div class="border-b hairline p-4"><h2 class="font-semibold text-white">Categories</h2></div>
                <div class="divide-y divide-white/[0.05]">
                    <a href="{{ route('admin.kb') }}" class="flex items-center justify-between p-3 text-sm transition hover:bg-white/[0.02] {{ ! $filter ? 'bg-white/[0.03]' : '' }}">
                        <span class="text-ink-200">All articles</span>
                    </a>
                    @foreach ($categories as $c)
                        <div x-data="{ edit: false }">
                            <div class="flex items-center justify-between p-3 {{ $filter === $c->slug ? 'bg-white/[0.03]' : '' }}">
                                <a href="{{ route('admin.kb', ['category' => $c->slug]) }}" class="flex min-w-0 items-center gap-2 text-sm">
                                    <x-icon :name="$c->icon" class="size-4 shrink-0 text-volt-300"/>
                                    <span class="truncate text-ink-200">{{ $c->name }}</span>
                                    <span class="shrink-0 text-xs text-ink-600">{{ $c->articles_count }}</span>
                                    @unless ($c->published)<span class="badge badge-ink !text-[10px]">Hidden</span>@endunless
                                </a>
                                <button type="button" class="text-ink-500 hover:text-white" @click="edit = !edit" aria-label="Edit category"><x-icon name="settings" class="size-3.5"/></button>
                            </div>
                            <form x-show="edit" x-cloak method="POST" action="{{ route('admin.kb.categories.update', $c) }}" class="space-y-2 border-t hairline bg-ink-950/40 p-3">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-2 gap-2">
                                    <input name="name" value="{{ $c->name }}" class="input !py-1.5 text-sm" required>
                                    <input name="icon" value="{{ $c->icon }}" placeholder="icon" class="input !py-1.5 font-mono text-sm">
                                </div>
                                <input name="description" value="{{ $c->description }}" placeholder="Short description" class="input !py-1.5 text-sm">
                                <div class="flex items-center justify-between">
                                    <label class="flex items-center gap-2 text-xs text-ink-300"><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1" @checked($c->published) class="size-3.5 accent-volt-500"> Published</label>
                                    <div class="flex gap-1">
                                        <button form="del-cat-{{ $c->id }}" class="btn btn-ghost btn-sm !py-1 !text-coral-400">Delete</button>
                                        <button class="btn btn-primary btn-sm !py-1">Save</button>
                                    </div>
                                </div>
                            </form>
                            <form id="del-cat-{{ $c->id }}" method="POST" action="{{ route('admin.kb.categories.destroy', $c) }}" class="hidden" onsubmit="return confirm('Delete {{ $c->name }} and its {{ $c->articles_count }} article(s)?')">@csrf @method('DELETE')</form>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Add category --}}
            <form method="POST" action="{{ route('admin.kb.categories.store') }}" class="card card-pad space-y-2">
                @csrf
                <div class="text-sm font-medium text-white">Add a category</div>
                <div class="grid grid-cols-2 gap-2">
                    <input name="name" placeholder="Name" class="input !py-1.5 text-sm" required>
                    <input name="icon" placeholder="icon (e.g. book)" class="input !py-1.5 font-mono text-sm">
                </div>
                <input name="description" placeholder="Short description (optional)" class="input !py-1.5 text-sm">
                <button class="btn btn-outline btn-sm w-full">Add category</button>
            </form>
        </div>

        {{-- Articles --}}
        <div class="card">
            <form method="GET" class="flex items-center gap-2 border-b hairline p-3">
                @if ($filter)<input type="hidden" name="category" value="{{ $filter }}">@endif
                <div class="relative flex-1"><x-icon name="search" class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-500"/>
                    <input name="q" value="{{ request('q') }}" placeholder="Search articles" class="input !py-1.5 pl-9 text-[13px]"></div>
                <button class="btn btn-outline btn-sm">Search</button>
            </form>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Article</th><th>Category</th><th>Views</th><th>Updated</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($articles as $a)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.kb.edit', $a) }}" class="font-medium text-white hover:text-volt-300">{{ $a->title }}</a>
                                    <div class="font-mono text-[11px] text-ink-600">/{{ $a->category->slug }}/{{ $a->slug }}</div>
                                </td>
                                <td class="text-ink-300">{{ $a->category->name }}</td>
                                <td class="font-mono text-ink-400">{{ number_format($a->views) }}</td>
                                <td class="whitespace-nowrap text-ink-400">{{ local_time($a->updated_at)->diffForHumans() }}</td>
                                <td class="text-right">
                                    <span class="badge {{ $a->published ? 'badge-mint' : 'badge-ink' }} !text-[10px]">{{ $a->published ? 'Live' : 'Draft' }}</span>
                                    <a href="{{ route('admin.kb.edit', $a) }}" class="btn btn-ghost btn-sm">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-ink-500">No articles yet. <a href="{{ route('admin.kb.create') }}" class="text-volt-300">Write one →</a></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($articles->hasPages())<div class="border-t hairline px-4 py-3 text-sm">{{ $articles->links() }}</div>@endif
        </div>
    </div>
</x-layouts.app>
