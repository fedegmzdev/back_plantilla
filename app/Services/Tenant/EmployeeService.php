<?php

namespace App\Services\Tenant;

use App\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeService
{
    public function list(int $companyId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Employee::forCompany($companyId);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (! empty($filters['department'])) {
            $query->where('department', $filters['department']);
        }

        if (! empty($filters['role'])) {
            $query->role($filters['role']);
        }

        return $query->with('roles')->orderBy('name')->paginate($perPage);
    }

    public function create(array $data, array $roles = []): Employee
    {
        $employee = Employee::create($data);

        if (! empty($roles)) {
            $employee->syncRoles($roles);
        }

        return $employee->load('roles', 'permissions');
    }

    public function update(Employee $employee, array $data, ?array $roles = null): Employee
    {
        $employee->update($data);

        if ($roles !== null) {
            $employee->syncRoles($roles);
        }

        return $employee->load('roles', 'permissions');
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    public function findOrFail(int $companyId, int $id): Employee
    {
        return Employee::forCompany($companyId)
                       ->with('roles', 'permissions')
                       ->findOrFail($id);
    }

    public function findByUuidOrFail(int $companyId, string $uuid): Employee
    {
        return Employee::forCompany($companyId)
                    ->where('uuid', $uuid)
                    ->with('roles', 'permissions')
                    ->firstOrFail();
    }
}