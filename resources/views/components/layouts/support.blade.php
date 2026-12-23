@props(['title' => null, 'description' => null, 'canonical' => null, 'robots' => null])
<x-layouts.base :title="$title ? $title.' · Support' : 'Support'" :description="$description" :canonical="$canonical" :robots="$robots">
    {{-- Ambient background --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -top-40 left-1/2 h-[560px] w-[1000px] -translate-x-1/2 rounded-full opacity-[.18] blur-[120px]"
             style="background: radial-gradient(closest-side, #7c5cff, transparent), radial-gradient(closest-side at 70% 60%, #22d9a0, transparent);"></div>
    </div>

    {{-- Header --}}
    <header class="sticky top-0 z-50 border-b hairline bg-ink-950/70 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('support.home') }}" class="flex items-center gap-2.5">
                <x-logo/>
                <span class="hidden rounded-md border hairline px-1.5 py-0.5 text-[11px] font-medium text-ink-400 sm:inline">Support</span>
            </a>
            <nav class="ml-auto flex items-center gap-1 text-[13.5px]">
                <a href="{{ route('support.home') }}" class="hidden rounded-lg px-3 py-2 text-ink-300 transition hover:text-white sm:block">Knowledge base</a>
                <a href="{{ config('app.url') }}" class="hidden rounded-lg px-3 py-2 text-ink-300 transition hover:text-white md:block">{{ setting('branding.site_name') }}.tech</a>
                @auth
                    <a href="{{ route('dashboard.support') }}" class="btn btn-ghost btn-sm"><x-icon name="headphones" class="size-3.5"/> My tickets</a>
                @else
                    <a href="{{ config('app.url') }}/login" class="btn btn-ghost btn-sm">Log in</a>
                @endauth
                <a href="{{ route('support.tickets.create') }}" class="btn btn-primary btn-sm"><x-icon name="headphones" class="size-3.5"/> Submit a ticket</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6">{{ $slot }}</main>

    {{-- Footer --}}
    <footer class="mt-24 border-t hairline">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-8 text-sm text-ink-500 sm:flex-row sm:px-6">
            <div class="flex items-center gap-2"><x-logo/></div>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('support.home') }}" class="hover:text-white">Knowledge base</a>
                <a href="{{ route('support.tickets.create') }}" class="hover:text-white">Contact support</a>
                <a href="{{ config('app.url') }}/pricing" class="hover:text-white">Pricing</a>
                <a href="{{ config('app.url') }}" class="hover:text-white">Back to {{ setting('branding.site_name') }}</a>
            </div>
            <div>© {{ date('Y') }} {{ setting('branding.site_name') }}</div>
        </div>
    </footer>
</x-layouts.base>
