<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\Tenant\RolePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function __construct(
        private RolePermissionService $service
    ) {}

    public function roles(): JsonResponse
    {
        return ApiResponse::success($this->service->listRoles());
    }

    public function permissions(): JsonResponse
    {
        return ApiResponse::success($this->service->listPermissions());
    }

    public function storeRole(Request $request): JsonResponse
    {
        $request->validate([
            'name'          => 'required|string|max:255|unique:roles,name',
            'permissions'   => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = $this->service->createRole(
            name: $request->name,
            permissions: $request->input('permissions', []),
        );

        return ApiResponse::success($role, 'Rol creado', 201);
    }

    public function updateRole(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name'          => 'required|string|max:255|unique:roles,name,' . $id,
            'permissions'   => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = Role::findOrFail($id);

        try {
            $updated = $this->service->updateRole(
                role: $role,
                name: $request->name,
                permissions: $request->input('permissions', []),
            );

            return ApiResponse::success($updated, 'Rol actualizado');
        } catch (\DomainException $e) {
            return ApiResponse::forbidden($e->getMessage());
        }
    }

    public function destroyRole(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        try {
            $this->service->deleteRole($role);
            return ApiResponse::success(null, 'Rol eliminado');
        } catch (\DomainException $e) {
            return ApiResponse::forbidden($e->getMessage());
        }
    }
}