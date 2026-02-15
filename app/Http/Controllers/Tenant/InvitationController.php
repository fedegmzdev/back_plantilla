<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function __construct(
        private InvitationService $invitationService
    ) {}

    /**
     * GET /api/tenant/invitations
     * Lista invitaciones pendientes.
     */
    public function index(): JsonResponse
    {
        $companyId = app('currentCompany')->id;
        $invitations = $this->invitationService->pendingByCompany($companyId);

        return ApiResponse::success($invitations);
    }

    /**
     * POST /api/tenant/invitations
     * Invitar a alguien por email.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'role'  => 'required|string|exists:roles,name',
        ]);

        $companyId = app('currentCompany')->id;

        try {
            $invitation = $this->invitationService->invite(
                companyId: $companyId,
                invitedBy: $request->user()->id,
                email: $request->email,
                role: $request->role,
            );

            return ApiResponse::success([
                'uuid'         => $invitation->uuid,
                'email'      => $invitation->email,
                'role'       => $invitation->role,
                'token'      => $invitation->token,
                'expires_at' => $invitation->expires_at->toISOString(),
            ], 'Invitación enviada', 201);
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }

    /**
     * DELETE /api/tenant/invitations/{id}
     * Cancelar invitación.
     */
    public function destroy(string $uuid): JsonResponse
    {
        $companyId = app('currentCompany')->id;
        $invitation = \App\Models\CompanyInvitation::where('uuid', $uuid)
                        ->where('company_id', $companyId)
                        ->firstOrFail();

        try {
            $this->invitationService->cancel($invitation->id, $companyId);
            return ApiResponse::success(null, 'Invitación cancelada');
        } catch (\Exception $e) {
            return ApiResponse::notFound('Invitación no encontrada.');
        }
    }
}