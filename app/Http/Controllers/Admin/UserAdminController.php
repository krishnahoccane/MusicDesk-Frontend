<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** All user accounts: customer team members (owner, admin, billing, member) and MusicDesk team members. */
class UserAdminController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $scope = $request->query('scope', 'customers');   // customers | team | all

        $users = User::query()->with('organisation', 'adminRole')
            ->when($scope === 'customers', fn ($q) => $q->where('is_admin', false)->whereNotNull('organisation_id'))
            ->when($scope === 'team', fn ($q) => $q->where('is_admin', true))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
                ->orWhereHas('organisation', fn ($o) => $o->where('name', 'like', "%{$term}%"))))
            ->orderBy('is_admin')->orderBy('organisation_id')->orderByRaw("case role when 'owner' then 0 when 'admin' then 1 else 2 end")->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'scope' => $scope,
            'counts' => [
                'customers' => User::where('is_admin', false)->whereNotNull('organisation_id')->count(),
                'team' => User::where('is_admin', true)->count(),
            ],
        ]);
    }
}
