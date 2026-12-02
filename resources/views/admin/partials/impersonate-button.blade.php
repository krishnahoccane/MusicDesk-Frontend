{{--
    "Sign in as customer": opens the portal as $user (a customer account) or the organisation's owner.
    Direct form submit (no native confirm, which some browsers suppress). A banner + "Return to admin"
    make it safe and reversible. Expects $organisation; optional $user (User), $compact, $label.
--}}
@if (auth()->user()?->canAdmin('impersonate'))
    <form method="POST" action="{{ route('admin.customers.impersonate', $organisation) }}" class="inline">
        @csrf
        @isset($user)<input type="hidden" name="user_id" value="{{ $user->id }}">@endisset
        <button class="btn btn-ghost btn-sm {{ ($compact ?? false) ? '!p-1.5' : '' }}"
                title="Sign in to the portal as {{ $user->name ?? $organisation->name }}" aria-label="Sign in as {{ $user->name ?? $organisation->name }}">
            <x-icon name="logout" class="size-4 rotate-180"/>@unless ($compact ?? false) {{ $label ?? 'Sign in as customer' }} @endunless
        </button>
    </form>
@endif
