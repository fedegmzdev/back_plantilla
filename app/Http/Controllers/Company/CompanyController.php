<?php

namespace App\Http\Controllers\Company;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct(
        private CompanyService $companyService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $companies = $this->companyService->getUserCompanies($request->user());

        return ApiResponse::success($companies);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'rfc'     => 'nullable|string|max:13',
            'address' => 'nullable|string',
            'phone'   => 'nullable|string|max:20',
            'email'   => 'nullable|email',
        ]);

        $company = $this->companyService->createCompany(
            user: $request->user(),
            data: $request->only(['name', 'rfc', 'address', 'phone', 'email']),
        );

        return ApiResponse::success([
            'uuid' => $company->uuid,
            'name' => $company->name,
            'slug' => $company->slug,
        ], 'Empresa creada exitosamente', 201);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasAccessToCompany($uuid)) {
            return ApiResponse::forbidden('No tienes acceso a esta empresa.');
        }

        $company = $user->companies()->where('companies.uuid', $uuid)->first();

        return ApiResponse::success([
            'uuid'     => $company->uuid,
            'name'     => $company->name,
            'slug'     => $company->slug,
            'rfc'      => $company->rfc,
            'address'  => $company->address,
            'phone'    => $company->phone,
            'email'    => $company->email,
            'logo_url' => $company->logo_url,
            'is_owner' => (bool) $company->pivot->is_owner,
        ]);
    }
}