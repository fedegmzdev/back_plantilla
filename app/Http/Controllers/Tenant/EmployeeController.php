<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Services\Tenant\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = app('currentCompany')->id;

        $employees = $this->employeeService->list(
            companyId: $companyId,
            filters: $request->only(['search', 'is_active', 'department', 'role']),
            perPage: $request->integer('per_page', 15),
        );

        return ApiResponse::success(
            EmployeeResource::collection($employees)->resolve(),
            pagination: $employees,
        );
    }

    public function show(string $uuid): JsonResponse
    {
        $companyId = app('currentCompany')->id;
        $employee = $this->employeeService->findByUuidOrFail($companyId, $uuid);

        return ApiResponse::success(new EmployeeResource($employee));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'employee_number' => 'nullable|string|max:50',
            'username'        => 'nullable|string|max:255',
            'name'            => 'required|string|max:255',
            'email'           => 'required|email',
            'phone'           => 'nullable|string|max:20',
            'position'        => 'nullable|string|max:255',
            'department'      => 'nullable|string|max:255',
            'is_active'       => 'boolean',
            'roles'           => 'array',
            'roles.*'         => 'string|exists:roles,name',
        ]);

        $companyId = app('currentCompany')->id;

        $employee = $this->employeeService->create(
            data: array_merge(
                $request->only(['employee_number', 'username', 'name', 'email', 'phone', 'position', 'department', 'is_active']),
                ['company_id' => $companyId]
            ),
            roles: $request->input('roles', []),
        );

        return ApiResponse::success(new EmployeeResource($employee), 'Empleado creado', 201);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'employee_number' => 'nullable|string|max:50',
            'username'        => 'nullable|string|max:255',
            'name'            => 'sometimes|string|max:255',
            'email'           => 'sometimes|email',
            'phone'           => 'nullable|string|max:20',
            'position'        => 'nullable|string|max:255',
            'department'      => 'nullable|string|max:255',
            'is_active'       => 'boolean',
            'roles'           => 'array',
            'roles.*'         => 'string|exists:roles,name',
        ]);

        $companyId = app('currentCompany')->id;
        $employee = $this->employeeService->findByUuidOrFail($companyId, $uuid);

        $updated = $this->employeeService->update(
            employee: $employee,
            data: $request->only(['employee_number', 'username', 'name', 'email', 'phone', 'position', 'department', 'is_active']),
            roles: $request->has('roles') ? $request->input('roles') : null,
        );

        return ApiResponse::success(new EmployeeResource($updated), 'Empleado actualizado');
    }

    public function destroy(string $uuid): JsonResponse
    {
        $companyId = app('currentCompany')->id;
        $employee = $this->employeeService->findByUuidOrFail($companyId, $uuid);
        $this->employeeService->delete($employee);

        return ApiResponse::success(null, 'Empleado eliminado');
    }
}