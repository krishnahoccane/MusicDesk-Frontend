@php use Illuminate\Support\Facades\URL; @endphp
<x-layouts.support :title="'Ticket '.$ticket->number" robots="noindex, nofollow">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('support.home') }}" class="mb-6 inline-flex items-center gap-2 text-sm text-ink-500 hover:text-white"><x-icon name="chevron-right" class="size-3 rotate-180"/> Help Center</a>

        <div class="card card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="badge badge-dot {{ $ticket->badge() }}">{{ $ticket->statusLabel() }}</span>
                        <span class="font-mono text-xs text-ink-500">{{ $ticket->number }}</span>
                    </div>
                    <h1 class="mt-2 text-xl font-semibold text-white">{{ $ticket->subject }}</h1>
                    <div class="mt-1 text-xs text-ink-500">{{ $ticket->categoryLabel() }}{{ $ticket->domain ? ' · '.$ticket->domain : '' }} · opened {{ local_time($ticket->created_at)->diffForHumans() }}</div>
                </div>
            </div>
        </div>

        {{-- Thread --}}
        <div class="mt-5 space-y-4">
            @foreach ($ticket->publicMessages as $m)
                <div class="flex gap-3 {{ $m->from_staff ? '' : 'flex-row-reverse' }}">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold {{ $m->from_staff ? 'bg-volt-500/20 text-volt-300' : 'bg-white/10 text-ink-200' }}">
                        {{ $m->from_staff ? 'MD' : Str::of($m->author_name)->explode(' ')->map(fn ($w) => Str::substr($w, 0, 1))->take(2)->implode('') }}
                    </span>
                    <div class="min-w-0 max-w-[85%] rounded-2xl border hairline {{ $m->from_staff ? 'bg-white/[0.04]' : 'bg-volt-500/[0.06]' }} p-4">
                        <div class="mb-1 flex items-center gap-2 text-xs text-ink-500">
                            <span class="font-medium text-ink-200">{{ $m->from_staff ? setting('branding.site_name').' support' : $m->author_name }}</span>
                            <span>· {{ local_time($m->created_at)->diffForHumans() }}</span>
                        </div>
                        <div class="whitespace-pre-wrap text-sm text-ink-200">{{ $m->body }}</div>
                        @if ($m->attachments)
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($m->attachments as $f)<span class="inline-flex items-center gap-1 rounded-lg border hairline px-2 py-1 text-[11px] text-ink-400"><x-icon name="file" class="size-3"/>{{ $f['name'] }}</span>@endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Reply --}}
        <form method="POST" action="{{ URL::signedRoute('support.tickets.guest.reply', ['ticket' => $ticket->number, 'token' => $token]) }}" enctype="multipart/form-data" class="card card-pad mt-6 space-y-3">
            @csrf
            <label class="label" for="body">{{ $ticket->status === \App\Models\SupportTicket::RESOLVED ? 'Reopen with a reply' : 'Add a reply' }}</label>
            <textarea id="body" name="body" rows="4" class="input" placeholder="Reply to the support team…" required>{{ old('body') }}</textarea>
            @error('body')<p class="text-xs text-coral-400">{{ $message }}</p>@enderror
            <div class="flex items-center justify-between">
                <input type="file" name="files[]" multiple class="block text-sm text-ink-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-white">
                <button class="btn btn-primary">Send reply</button>
            </div>
        </form>

        <p class="mt-4 text-center text-xs text-ink-500">Keep this link to come back to your ticket. We’ll also email you when support replies.</p>
    </div>
</x-layouts.support>
