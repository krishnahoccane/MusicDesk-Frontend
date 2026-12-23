<x-layouts.support :title="$article->title" :description="$article->summary(155)" :canonical="route('support.kb.article', [$category, $article])">
    @push('jsonld')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'TechArticle',
        'headline' => $article->title,
        'description' => $article->summary(155),
        'dateModified' => optional($article->updated_at)->toAtomString(),
        'articleSection' => $category->name,
        'publisher' => ['@type' => 'Organization', 'name' => setting('branding.site_name')],
    ], JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush

    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-ink-500">
        <a href="{{ route('support.home') }}" class="hover:text-white">Help Center</a>
        <x-icon name="chevron-right" class="size-3"/>
        <a href="{{ route('support.kb.category', $category) }}" class="hover:text-white">{{ $category->name }}</a>
        <x-icon name="chevron-right" class="size-3"/>
        <span class="truncate text-ink-300">{{ $article->title }}</span>
    </nav>

    <div class="grid gap-10 lg:grid-cols-[1fr_240px]">
        <article>
            <h1 class="text-3xl font-semibold tracking-tight text-white">{{ $article->title }}</h1>
            <div class="mt-2 flex items-center gap-3 text-xs text-ink-500">
                <span>{{ $category->name }}</span><span>·</span>
                <span>{{ $article->readingMinutes() }} min read</span>
                @if ($article->updated_at)<span>·</span><span>Updated {{ local_time($article->updated_at)->format('M j, Y') }}</span>@endif
            </div>
            <div class="prose-md mt-8">{!! $article->html() !!}</div>

            <div class="mt-12 flex flex-col items-start gap-3 rounded-2xl border hairline bg-white/[0.02] p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="font-medium text-white">Did this answer your question?</div>
                    <p class="text-sm text-ink-400">If not, our team is one message away.</p>
                </div>
                <a href="{{ route('support.tickets.create') }}" class="btn btn-primary shrink-0">Contact support</a>
            </div>
        </article>

        <aside class="space-y-1 lg:sticky lg:top-24 lg:self-start">
            <div class="eyebrow mb-2">More in {{ $category->name }}</div>
            @forelse ($related as $r)
                <a href="{{ route('support.kb.article', [$category, $r]) }}" class="block rounded-lg px-3 py-2 text-sm text-ink-400 transition hover:bg-white/[0.04] hover:text-white">{{ $r->title }}</a>
            @empty
                <p class="px-3 text-sm text-ink-500">No other articles yet.</p>
            @endforelse
            <a href="{{ route('support.kb.category', $category) }}" class="mt-2 block rounded-lg px-3 py-2 text-sm text-volt-300 hover:text-white">All {{ $category->name }} articles →</a>
        </aside>
    </div>
</x-layouts.support>
