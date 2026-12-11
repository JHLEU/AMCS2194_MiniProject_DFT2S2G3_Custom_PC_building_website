<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $selectedRole = trim((string) $request->query('role', ''));

        $query = User::with('role')->withCount('orders');

        if ($selectedRole !== '') {
            $query->whereHas('role', fn ($q) => $q->where('name', $selectedRole));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('role_id')->orderBy('name')->get();
        $roles = Role::orderBy('id')->get();
        $roleCounts = User::query()
            ->selectRaw('role_id, COUNT(*) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        return view('erp.users.index', compact(
            'users',
            'roles',
            'roleCounts',
            'search',
            'selectedRole'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'    => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:30'],
            'role_id'  => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'role_id'  => (int) $validated['role_id'],
            'name'     => $validated['name'],
            'username' => $validated['username'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('erp.users.index')
            ->with('success', "Account '{$user->username}' created successfully.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email'    => ['required', 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'    => ['nullable', 'string', 'max:30'],
            'role_id'  => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $adminRoleId = Role::where('name', Role::ROLE_ADMIN)->value('id');
        if ($user->id === Auth::id() && $adminRoleId && (int) $validated['role_id'] !== (int) $adminRoleId) {
            return redirect()
                ->route('erp.users.index')
                ->with('error', 'You cannot remove the Admin role from your own active account.');
        }

        $payload = [
            'role_id'  => (int) $validated['role_id'],
            'name'     => $validated['name'],
            'username' => $validated['username'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('erp.users.index')
            ->with('success', "Account '{$user->username}' updated successfully.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()
                ->route('erp.users.index')
                ->with('error', 'You cannot delete your own active Admin account.');
        }

        $username = $user->username;
        $user->delete();

        return redirect()
            ->route('erp.users.index')
            ->with('success', "Account '{$username}' deleted successfully.");
    }
}
