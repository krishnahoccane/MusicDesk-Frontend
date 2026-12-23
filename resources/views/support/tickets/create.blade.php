@php use App\Models\SupportTicket; @endphp
<x-layouts.support title="Submit a ticket" description="Contact the support team.">
    <div class="mx-auto max-w-2xl">
        <nav class="mb-6 flex items-center gap-2 text-sm text-ink-500">
            <a href="{{ route('support.home') }}" class="hover:text-white">Help Center</a>
            <x-icon name="chevron-right" class="size-3"/>
            <span class="text-ink-300">Submit a ticket</span>
        </nav>

        <h1 class="text-2xl font-semibold text-white">Submit a support ticket</h1>
        <p class="mt-2 text-ink-400">Tell us what’s happening and we’ll reply by email. Searching the <a href="{{ route('support.home') }}" class="text-volt-300 hover:text-white">knowledge base</a> first often gets you an instant answer.</p>

        @if ($user)
            <div class="mt-5 flex items-center gap-3 rounded-xl border border-mint-500/25 bg-mint-500/[0.06] p-3 text-sm text-ink-200">
                <x-icon name="check" class="size-4 text-mint-400"/> Signed in as <b class="text-white">{{ $user->email }}</b> — this ticket will appear in your {{ setting('branding.site_name') }} dashboard.
            </div>
        @endif

        <form method="POST" action="{{ route('support.tickets.store') }}" enctype="multipart/form-data" class="card card-pad mt-6 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="name">Your name</label><input id="name" name="name" value="{{ old('name', $user?->name) }}" class="input" required>@error('name')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" class="input" {{ $user ? 'readonly' : '' }} required>
                    <p class="mt-1 text-[11px] text-ink-500">Use your {{ setting('branding.site_name') }} email to link this to your account.</p>@error('email')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
            </div>
            <div><label class="label" for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject') }}" maxlength="200" class="input" required>@error('subject')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label" for="category">Topic</label>
                    <select id="category" name="category" class="input">@foreach (SupportTicket::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="input">@foreach (SupportTicket::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(old('priority', 'normal') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label" for="domain">Domain <span class="text-ink-500">(optional)</span></label><input id="domain" name="domain" value="{{ old('domain') }}" placeholder="portal.yourlabel.com" class="input"></div>
            </div>
            <div><label class="label" for="body">How can we help?</label><textarea id="body" name="body" rows="7" class="input" placeholder="Describe the problem, what you tried, and any error messages." required>{{ old('body') }}</textarea>@error('body')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="files">Attachments <span class="text-ink-500">(optional, up to 5)</span></label>
                <input id="files" type="file" name="files[]" multiple class="block w-full text-sm text-ink-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-white">
                <p class="mt-1 text-[11px] text-ink-500">PNG, JPG, PDF, TXT, LOG, JSON, ZIP, CSV · 10 MB each. Screenshots and logs help a lot.</p>@error('files.*')<p class="mt-1 text-xs text-coral-400">{{ $message }}</p>@enderror</div>
            <div class="flex items-center justify-between border-t hairline pt-4">
                <a href="{{ route('support.home') }}" class="btn btn-ghost">Cancel</a>
                <button class="btn btn-primary"><x-icon name="headphones" class="size-4"/> Send ticket</button>
            </div>
        </form>
    </div>
</x-layouts.support>
