<x-layouts.support title="Search" robots="noindex, nofollow">
    <form method="GET" action="{{ route('support.kb.search') }}" class="mx-auto flex max-w-xl items-center gap-2">
        <div class="relative flex-1">
            <x-icon name="search" class="absolute left-4 top-1/2 size-4 -translate-y-1/2 text-ink-500"/>
            <input name="q" value="{{ $term }}" placeholder="Search the knowledge base…" autofocus class="input !h-12 !rounded-xl pl-11 text-[15px]">
        </div>
        <button class="btn btn-primary !h-12 !rounded-xl px-5">Search</button>
    </form>

    <div class="mx-auto mt-8 max-w-2xl">
        @if ($term === '')
            <p class="text-center text-ink-500">Type something to search.</p>
        @else
            <p class="mb-4 text-sm text-ink-400">{{ $results->count() }} {{ Str::plural('result', $results->count()) }} for “<span class="text-white">{{ $term }}</span>”</p>
            <div class="divide-y divide-white/[0.06] overflow-hidden rounded-2xl border hairline">
                @forelse ($results as $a)
                    <a href="{{ route('support.kb.article', [$a->category, $a]) }}" class="block p-4 transition hover:bg-white/[0.03]">
                        <div class="font-medium text-white">{{ $a->title }}</div>
                        <div class="mt-0.5 text-sm text-ink-400">{{ $a->summary(140) }}</div>
                        <div class="mt-1 text-xs text-ink-600">{{ $a->category->name }}</div>
                    </a>
                @empty
                    <div class="p-10 text-center">
                        <x-icon name="search" class="mx-auto mb-3 size-6 text-ink-600"/>
                        <p class="text-ink-300">No articles matched. Try different words, or <a href="{{ route('support.tickets.create') }}" class="text-volt-300 hover:text-white">open a ticket</a>.</p>
                    </div>
                @endforelse
            </div>
        @endif
    </div>
</x-layouts.support>
