<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationAcceptController extends Controller
{
    public function __construct(
        private InvitationService $invitationService
    ) {}

    /**
     * POST /api/invitations/accept
     * El usuario autenticado acepta una invitación.
     */
    public function accept(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string|size:64',
        ]);

        try {
            $result = $this->invitationService->accept(
                token: $request->token,
                user: $request->user(),
            );

            return ApiResponse::success([
                'company' => [
                    'id'   => $result['company']->id,
                    'name' => $result['company']->name,
                ],
                'role' => $result['employee']->getRoleNames(),
            ], 'Invitación aceptada');
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }
}