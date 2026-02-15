<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCompanyPermission
{
    /**
     * Uso en rutas:
     * ->middleware('company.permission:employees.view')
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $companyId = app('currentCompany')->id;

        // Buscar al empleado en esta empresa
        $employee = Employee::where('company_id', $companyId)
                            ->where('user_id', $user->id)
                            ->first();

        if (! $employee) {
            return ApiResponse::forbidden('No eres empleado de esta empresa.');
        }

        if (! $employee->hasPermissionTo($permission)) {
            return ApiResponse::forbidden("No tienes el permiso: {$permission}");
        }

        // Adjuntar employee al request para uso en controllers
        app()->instance('currentEmployee', $employee);

        return $next($request);
    }
}