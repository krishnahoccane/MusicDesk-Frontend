@php $product = setting('branding.product_name'); @endphp
<x-layouts.support :title="$product.' Help Center'" :description="'Guides and answers for '.$product.': installation, updates, licensing, backups and every add-on.'" :canonical="route('support.home')">
    {{-- Hero + search --}}
    <section class="relative overflow-hidden rounded-3xl border hairline bg-gradient-to-b from-white/[0.05] to-transparent px-6 py-14 text-center sm:px-10">
        <div class="eyebrow mb-3 justify-center">{{ setting('branding.site_name') }} · Help Center</div>
        <h1 class="display text-3xl sm:text-5xl">How can we help?</h1>
        <p class="mx-auto mt-3 max-w-xl text-ink-300">Search the {{ $product }} knowledge base, or <a href="{{ route('support.tickets.create') }}" class="text-volt-300 underline decoration-white/20 underline-offset-2 hover:text-white">open a support ticket</a>.</p>
        <form method="GET" action="{{ route('support.kb.search') }}" class="mx-auto mt-6 flex max-w-xl items-center gap-2">
            <div class="relative flex-1">
                <x-icon name="search" class="absolute left-4 top-1/2 size-4 -translate-y-1/2 text-ink-500"/>
                <input name="q" value="{{ request('q') }}" placeholder="Search guides, e.g. “install”, “update”, “DDEX”…" autofocus
                       class="input !h-12 !rounded-xl pl-11 text-[15px]">
            </div>
            <button class="btn btn-primary !h-12 !rounded-xl px-5">Search</button>
        </form>
    </section>

    {{-- Categories --}}
    <section class="mt-12">
        <h2 class="mb-5 text-lg font-semibold text-white">Browse by topic</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($categories as $category)
                <a href="{{ route('support.kb.category', $category) }}" class="card card-pad group transition hover:border-white/15 hover:bg-white/[0.04]">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-white/[0.04] text-volt-300 ring-1 ring-white/[0.06]"><x-icon :name="$category->icon" class="size-5"/></span>
                        <div>
                            <div class="font-semibold text-white group-hover:text-volt-300">{{ $category->name }}</div>
                            <div class="text-xs text-ink-500">{{ $category->articles_count }} {{ Str::plural('article', $category->articles_count) }}</div>
                        </div>
                    </div>
                    @if ($category->description)<p class="mt-3 text-sm text-ink-400">{{ $category->description }}</p>@endif
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($category->publishedArticles as $a)
                            <li class="flex items-center gap-2 text-sm text-ink-300"><x-icon name="chevron-right" class="size-3 text-ink-600"/><span class="truncate">{{ $a->title }}</span></li>
                        @endforeach
                    </ul>
                </a>
            @empty
                <div class="card card-pad col-span-full text-center text-ink-500">No articles published yet.</div>
            @endforelse
        </div>
    </section>

    {{-- Popular --}}
    @if ($popular->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-5 text-lg font-semibold text-white">Popular articles</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($popular as $a)
                    <a href="{{ route('support.kb.article', [$a->category, $a]) }}" class="flex items-start gap-3 rounded-xl border hairline bg-white/[0.02] p-4 transition hover:bg-white/[0.04]">
                        <x-icon name="file" class="mt-0.5 size-4 shrink-0 text-ink-500"/>
                        <div class="min-w-0">
                            <div class="font-medium text-white">{{ $a->title }}</div>
                            <div class="truncate text-xs text-ink-500">{{ $a->category->name }} · {{ $a->readingMinutes() }} min read</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Still need help --}}
    <section class="mt-12 flex flex-col items-center gap-3 rounded-2xl border hairline bg-white/[0.02] p-8 text-center">
        <x-icon name="headphones" class="size-6 text-volt-300"/>
        <div class="text-lg font-semibold text-white">Can’t find what you need?</div>
        <p class="max-w-md text-sm text-ink-400">Open a ticket and the {{ $product }} support team will help. If you have a {{ setting('branding.site_name') }} account, use the same email to see your tickets in your dashboard.</p>
        <a href="{{ route('support.tickets.create') }}" class="btn btn-primary mt-1">Submit a ticket</a>
    </section>
</x-layouts.support>
