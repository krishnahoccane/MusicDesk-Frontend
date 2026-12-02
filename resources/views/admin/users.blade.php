<x-layouts.app area="admin" title="Users" subtitle="Everyone with a login: customer team members and the MusicDesk team.">
    <x-slot:eyebrow>Admin · Licensing</x-slot:eyebrow>

    <div class="card">
        <div class="flex flex-col gap-3 border-b hairline p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex gap-1 rounded-xl border hairline bg-white/[0.02] p-1 text-[13px]">
                @foreach (['customers' => 'Customer users ('.$counts['customers'].')', 'team' => 'MusicDesk team ('.$counts['team'].')', 'all' => 'All'] as $k => $l)
                    <a href="{{ route('admin.users', array_filter(['scope' => $k, 'q' => request('q')])) }}" class="rounded-lg px-3 py-1.5 font-medium transition {{ $scope === $k ? 'bg-white/10 text-white' : 'text-ink-400 hover:text-white' }}">{{ $l }}</a>
                @endforeach
            </div>
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <div class="relative"><x-icon name="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-500"/>
                    <input name="q" value="{{ request('q') }}" class="input !py-1.5 pl-9 text-[13px]" placeholder="Name, email or organisation"></div>
                <button class="btn btn-outline btn-sm">Search</button>
                @if (request('q'))<a href="{{ route('admin.users', ['scope' => $scope]) }}" class="btn btn-ghost btn-sm">Clear</a>@endif
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Organisation</th><th>Role</th><th>Last sign-in</th><th></th></tr></thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td class="font-medium text-white">{{ $u->name }}</td>
                            <td class="text-ink-300">{{ $u->email }}</td>
                            <td>
                                @if ($u->is_admin)
                                    <span class="badge badge-volt !text-[10px]">MusicDesk team</span>
                                @elseif ($u->organisation)
                                    <a href="{{ route('admin.customers.show', $u->organisation) }}" class="text-ink-100 hover:text-volt-300">{{ $u->organisation->name }}</a>
                                @else
                                    <span class="text-ink-500">—</span>
                                @endif
                            </td>
                            <td class="text-ink-300">{{ $u->is_admin ? ($u->adminRole?->name ?? 'Team') : ucfirst($u->role ?? 'member') }}</td>
                            <td class="whitespace-nowrap text-ink-400">{{ $u->last_login_at ? local_time($u->last_login_at)->diffForHumans() : 'Never' }}</td>
                            <td class="text-right">
                                @unless ($u->is_admin)
                                    @if ($u->organisation)@include('admin.partials.impersonate-button', ['organisation' => $u->organisation, 'user' => $u, 'compact' => true])@endif
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-ink-500">No users match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="border-t hairline px-4 py-3 text-sm">{{ $users->links() }}</div>@endif
    </div>
</x-layouts.app>
