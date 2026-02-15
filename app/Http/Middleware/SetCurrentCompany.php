<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        $companyUuid = $request->header('X-Company-Id');

        if (! $companyUuid) {
            return ApiResponse::error('Header X-Company-Id es requerido.', 422);
        }

        $user = $request->user();

        if (! $user->hasAccessToCompany($companyUuid)) {
            return ApiResponse::forbidden('No tienes acceso a esta empresa.');
        }

        $company = Company::where('uuid', $companyUuid)->first();

        if (! $company || ! $company->is_active) {
            return ApiResponse::forbidden('Empresa no encontrada o desactivada.');
        }

        app()->instance('currentCompany', $company);
        $request->merge(['current_company_id' => $company->id]);

        return $next($request);
    }
}