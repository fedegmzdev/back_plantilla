<?php

namespace App\Services\Tenant;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Collection;

class RolePermissionService
{
    public function listRoles(): Collection
    {
        return Role::with('permissions')->get()->map(fn (Role $role) => [
            'id'          => $role->id,
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    public function listPermissions(): Collection
    {
        return Permission::all()->pluck('name');
    }

    public function createRole(string $name, array $permissions = []): Role
    {
        $role = Role::create([
            'name'       => $name,
            'guard_name' => 'sanctum',
        ]);

        if (! empty($permissions)) {
            $role->syncPermissions($permissions);
        }

        return $role->load('permissions');
    }

    public function updateRole(Role $role, string $name, array $permissions = []): Role
    {
        if ($role->name === 'super-admin') {
            throw new \DomainException('No se puede editar el rol super-admin.');
        }

        $role->update(['name' => $name]);
        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }

    public function deleteRole(Role $role): void
    {
        if (in_array($role->name, ['super-admin', 'admin', 'employee'])) {
            throw new \DomainException('No se pueden eliminar roles del sistema.');
        }

        $role->delete();
    }
}