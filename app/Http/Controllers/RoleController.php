<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index()
    {
        $roles = Role::where('company_id', $this->companyId())
            ->withCount('users')
            ->with('permissions')
            ->get();
        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');
        return view('roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create([
            'company_id' => $this->companyId(),
            'name' => $request->name,
            'description' => $request->description,
            'is_admin' => false,
        ]);

        $role->permissions()->sync($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Rol creado exitosamente.');
    }

    public function edit(Role $role)
    {
        $this->authorize($role);
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');
        $rolePermissions = $role->permissions->pluck('id')->toArray();
        return view('roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        $this->authorize($role);
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update(['name' => $request->name, 'description' => $request->description]);
        $role->permissions()->sync($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Rol actualizado.');
    }

    public function destroy(Role $role)
    {
        $this->authorize($role);
        if ($role->users()->count() > 0) {
            return back()->with('error', 'No se puede eliminar un rol con usuarios asignados.');
        }
        $role->delete();
        return redirect()->route('roles.index')->with('success', 'Rol eliminado.');
    }

    private function authorize(Role $role): void
    {
        if ($role->company_id !== $this->companyId()) abort(403);
    }
}
