<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CompanyService
{
    public function getUserCompanies(User $user): array
    {
        return $user->getCompaniesForApi();
    }

    public function createCompany(User $user, array $data): Company
    {
        $company = Company::create([
            'name'      => $data['name'],
            'slug'      => Str::slug($data['name']),
            'rfc'       => $data['rfc'] ?? null,
            'address'   => $data['address'] ?? null,
            'phone'     => $data['phone'] ?? null,
            'email'     => $data['email'] ?? null,
            'is_active' => true,
        ]);

        // Asociar usuario como owner
        $user->companies()->attach($company->id, ['is_owner' => true]);

        // Crear roles y permisos para esta empresa
        $this->seedCompanyRolesAndPermissions();

        // Crear employee con rol super-admin
        $employee = Employee::create([
            'company_id' => $company->id,
            'user_id'    => $user->id,
            'username'   => $user->username,
            'name'       => $user->name,
            'email'      => $user->email,
            'is_active'  => true,
        ]);

        $employee->assignRole('super-admin');

        return $company;
    }

    private function seedCompanyRolesAndPermissions(): void
    {
        $permissions = [
            'employees.view',
            'employees.create',
            'employees.edit',
            'employees.delete',
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'dashboard.view',
            'reports.view',
            'reports.export',
            'settings.view',
            'settings.edit',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate([
                'name'       => $perm,
                'guard_name' => 'sanctum',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name'       => 'super-admin',
            'guard_name' => 'sanctum',
        ]);
        $superAdmin->syncPermissions($permissions);

        $admin = Role::firstOrCreate([
            'name'       => 'admin',
            'guard_name' => 'sanctum',
        ]);
        $admin->syncPermissions([
            'employees.view', 'employees.create', 'employees.edit',
            'roles.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'settings.view',
        ]);

        $employeeRole = Role::firstOrCreate([
            'name'       => 'employee',
            'guard_name' => 'sanctum',
        ]);
        $employeeRole->syncPermissions([
            'dashboard.view',
        ]);
    }
}