<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index()
    {
        $users = User::where('company_id', $this->companyId())
            ->with('roles')
            ->orderBy('name')
            ->paginate(20);
        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('company_id', $this->companyId())->get();
        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user = User::create([
            'company_id' => $this->companyId(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        if ($request->filled('roles')) {
            $roles = Role::where('company_id', $this->companyId())
                ->whereIn('id', $request->roles)
                ->pluck('id');
            $user->roles()->sync($roles);
        }

        return redirect()->route('users.index')->with('success', 'Usuario creado exitosamente.');
    }

    public function edit(User $user)
    {
        $this->authorizeUser($user);
        $roles = Role::where('company_id', $this->companyId())->get();
        $userRoles = $user->roles->pluck('id')->toArray();
        return view('users.edit', compact('user', 'roles', 'userRoles'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeUser($user);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        $roles = Role::where('company_id', $this->companyId())
            ->whereIn('id', $request->roles ?? [])
            ->pluck('id');
        $user->roles()->sync($roles);

        return redirect()->route('users.index')->with('success', 'Usuario actualizado.');
    }

    public function destroy(User $user)
    {
        $this->authorizeUser($user);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }
        $user->update(['is_active' => false]);
        return redirect()->route('users.index')->with('success', 'Usuario desactivado.');
    }

    private function authorizeUser(User $user): void
    {
        if ($user->company_id !== $this->companyId()) abort(403);
    }
}
