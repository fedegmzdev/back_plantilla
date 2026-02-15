<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\EmployeeController;
use App\Http\Controllers\Tenant\RolePermissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Públicas
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas (requieren token)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Empresas (sin necesidad de X-Company-Id)
    Route::get('companies', [CompanyController::class, 'index']);
    Route::post('companies', [CompanyController::class, 'store']);
    Route::get('companies/{uuid}', [CompanyController::class, 'show']);

    /*
    |----------------------------------------------------------------------
    | Rutas del Tenant (requieren header X-Company-Id)
    |----------------------------------------------------------------------
    | Desde Angular enviar:
    | headers: {
    |   'Authorization': 'Bearer {token}',
    |   'X-Company-Id': '{id}'
    | }
    |----------------------------------------------------------------------
    */
    Route::middleware('company')->prefix('tenant')->group(function () {

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])
             ->middleware('company.permission:dashboard.view');

        // Empleados
        Route::get('employees', [EmployeeController::class, 'index'])
             ->middleware('company.permission:employees.view');
        Route::get('employees/{uuid}', [EmployeeController::class, 'show'])
             ->middleware('company.permission:employees.view');
        Route::post('employees', [EmployeeController::class, 'store'])
             ->middleware('company.permission:employees.create');
        Route::put('employees/{uuid}', [EmployeeController::class, 'update'])
             ->middleware('company.permission:employees.edit');
        Route::delete('employees/{uuid}', [EmployeeController::class, 'destroy'])
             ->middleware('company.permission:employees.delete');

        // Roles y Permisos
        Route::get('roles', [RolePermissionController::class, 'roles'])
             ->middleware('company.permission:roles.view');
        Route::get('permissions', [RolePermissionController::class, 'permissions'])
             ->middleware('company.permission:roles.view');
        Route::post('roles', [RolePermissionController::class, 'storeRole'])
             ->middleware('company.permission:roles.create');
        Route::put('roles/{id}', [RolePermissionController::class, 'updateRole'])
             ->middleware('company.permission:roles.edit');
        Route::delete('roles/{id}', [RolePermissionController::class, 'destroyRole'])
             ->middleware('company.permission:roles.delete');

        // Invitaciones
        Route::get('invitations', [\App\Http\Controllers\Tenant\InvitationController::class, 'index'])
             ->middleware('company.permission:employees.create');
        Route::post('invitations', [\App\Http\Controllers\Tenant\InvitationController::class, 'store'])
             ->middleware('company.permission:employees.create');
        Route::delete('invitations/{uuid}', [\App\Http\Controllers\Tenant\InvitationController::class, 'destroy'])
             ->middleware('company.permission:employees.create');
    });

    // Invitaciones (aceptar - fuera del tenant)
    Route::post('invitations/accept', [\App\Http\Controllers\Auth\InvitationAcceptController::class, 'accept']);
});