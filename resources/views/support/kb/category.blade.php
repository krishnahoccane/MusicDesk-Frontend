<x-layouts.support :title="$category->name" :description="$category->description" :canonical="route('support.kb.category', $category)">
    {{-- Breadcrumb --}}
    <nav class="mb-6 flex items-center gap-2 text-sm text-ink-500">
        <a href="{{ route('support.home') }}" class="hover:text-white">Help Center</a>
        <x-icon name="chevron-right" class="size-3"/>
        <span class="text-ink-300">{{ $category->name }}</span>
    </nav>

    <div class="grid gap-8 lg:grid-cols-[1fr_260px]">
        <div>
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-xl bg-white/[0.04] text-volt-300 ring-1 ring-white/[0.06]"><x-icon :name="$category->icon" class="size-5"/></span>
                <div>
                    <h1 class="text-2xl font-semibold text-white">{{ $category->name }}</h1>
                    @if ($category->description)<p class="text-sm text-ink-400">{{ $category->description }}</p>@endif
                </div>
            </div>

            <div class="mt-6 divide-y divide-white/[0.06] overflow-hidden rounded-2xl border hairline">
                @forelse ($articles as $a)
                    <a href="{{ route('support.kb.article', [$category, $a]) }}" class="flex items-start gap-3 p-4 transition hover:bg-white/[0.03]">
                        <x-icon name="file" class="mt-0.5 size-4 shrink-0 text-ink-500"/>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium text-white">{{ $a->title }}</div>
                            <div class="mt-0.5 text-sm text-ink-400">{{ $a->summary(120) }}</div>
                        </div>
                        <span class="shrink-0 text-xs text-ink-600">{{ $a->readingMinutes() }} min</span>
                    </a>
                @empty
                    <div class="p-8 text-center text-ink-500">No articles in this section yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-1">
            <div class="eyebrow mb-2">All topics</div>
            @foreach ($categories as $c)
                <a href="{{ route('support.kb.category', $c) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ $c->id === $category->id ? 'bg-white/10 text-white' : 'text-ink-400 hover:text-white' }}">
                    <x-icon :name="$c->icon" class="size-4"/> {{ $c->name }}
                </a>
            @endforeach
            <div class="mt-4 rounded-xl border hairline bg-white/[0.02] p-4 text-sm">
                <div class="font-medium text-white">Still stuck?</div>
                <p class="mt-1 text-ink-400">Open a ticket and we’ll help.</p>
                <a href="{{ route('support.tickets.create') }}" class="btn btn-outline btn-sm mt-3 w-full">Submit a ticket</a>
            </div>
        </aside>
    </div>
</x-layouts.support>
