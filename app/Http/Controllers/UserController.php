<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $this->ensureAdministrator();

        $users = User::with('roles')
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'superadmin'))
            ->latest()
            ->paginate(10);
        $search = request('search');

        return view('users.index', compact('users', 'search'));
    }

    public function create()
    {
        $this->ensureAdministrator();

        return view('users.partials.create', $this->formData());
    }

    public function store(Request $request)
    {
        $this->ensureAdministrator();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', Rule::in(array_keys(User::assignableRoles()))],
            'access_modules' => ['nullable', 'array'],
            'access_modules.*' => ['string', 'distinct', Rule::in(array_keys(User::assignableModuleLabels()))],
            'access_configured' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'access_modules' => $this->requestedModules($request, $data),
        ]);

        Role::firstOrCreate(['name' => $data['role']]);
        $user->assignRole($data['role']);

        return redirect()->route('users.index')
            ->with('success', "Usuario {$user->name} registrado como ".User::assignableRoles()[$data['role']].'.');
    }

    public function edit(User $user)
    {
        $this->ensureAdministrator();
        $this->ensureAssignableUser($user);

        $userRole = $user->roles->pluck('name')->first();

        return view('users.partials.edit', array_merge(
            compact('user', 'userRole'),
            ['selectedAccess' => old('access_modules', $user->resolvedAccessModules())],
            $this->formData(),
        ));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureAdministrator();
        $this->ensureAssignableUser($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', Rule::in(array_keys(User::assignableRoles()))],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'access_modules' => ['nullable', 'array'],
            'access_modules.*' => ['string', 'distinct', Rule::in(array_keys(User::assignableModuleLabels()))],
            'access_configured' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'access_modules' => $this->requestedModules($request, $data, $user),
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        Role::firstOrCreate(['name' => $data['role']]);
        $user->syncRoles([$data['role']]);

        if ($user->is($request->user()) && ! $user->canAccessModule('users')) {
            return redirect()->route($user->landingRouteName())
                ->with('success', 'Usuario, rol y accesos actualizados correctamente.');
        }

        return redirect()->route('users.index')
            ->with('success', 'Usuario, rol y accesos actualizados correctamente.');
    }

    public function destroy(User $user)
    {
        $this->ensureAdministrator();
        $this->ensureAssignableUser($user);

        // Evitar que el admin se borre a sí mismo
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'No puedes eliminarte a ti mismo.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
    }

    private function ensureAdministrator(): void
    {
        abort_unless(auth()->user()?->canAccessModule('users'), 403);
    }

    private function ensureAssignableUser(User $user): void
    {
        abort_if($user->hasRole('superadmin'), 403);
    }

    /** @return array<string, array> */
    private function formData(): array
    {
        return [
            'roles' => User::assignableRoles(),
            'moduleLabels' => User::assignableModuleLabels(),
            'accessByRole' => User::ROLE_MODULES,
        ];
    }

    /** @return array<int, string> */
    private function normalizedModules(array $modules): array
    {
        $selected = array_flip($modules);

        return collect(array_keys(User::assignableModuleLabels()))
            ->filter(fn (string $module) => isset($selected[$module]))
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    private function requestedModules(Request $request, array $data, ?User $user = null): array
    {
        if ($request->boolean('access_configured')) {
            return $this->normalizedModules($data['access_modules'] ?? []);
        }

        $currentRole = $user?->getRoleNames()->first();
        if ($user && $currentRole === $data['role']) {
            return $this->normalizedModules($user->resolvedAccessModules());
        }

        return $this->normalizedModules(User::ROLE_MODULES[$data['role']] ?? []);
    }
}
