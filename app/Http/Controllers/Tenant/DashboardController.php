<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $company = app('currentCompany');
        $currentEmployee = app('currentEmployee');

        return ApiResponse::success([
            'company' => [
                'uuid' => $company->uuid,
                'name' => $company->name,
            ],
            'stats' => [
                'total_employees'  => Employee::forCompany($company->id)->count(),
                'active_employees' => Employee::forCompany($company->id)->active()->count(),
            ],
            'employee' => [
                'uuid'        => $currentEmployee->uuid,
                'name'        => $currentEmployee->name,
                'roles'       => $currentEmployee->getRoleNames(),
                'permissions' => $currentEmployee->getPermissionNames(),
            ],
        ]);
    }
}