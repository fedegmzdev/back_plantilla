<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvitation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Str;

class InvitationService
{
    /**
     * Crea una invitación para unirse a una empresa.
     */
    public function invite(int $companyId, int $invitedBy, string $email, string $role = 'employee'): CompanyInvitation
    {
        // Verificar que no esté ya invitado o sea miembro
        $existingEmployee = Employee::where('company_id', $companyId)
                                     ->where('email', $email)
                                     ->first();

        if ($existingEmployee) {
            throw new \DomainException('Este email ya es empleado de esta empresa.');
        }

        $existingInvitation = CompanyInvitation::where('company_id', $companyId)
                                                ->where('email', $email)
                                                ->pending()
                                                ->first();

        if ($existingInvitation) {
            throw new \DomainException('Ya existe una invitación pendiente para este email.');
        }

        return CompanyInvitation::create([
            'company_id' => $companyId,
            'invited_by' => $invitedBy,
            'email'      => $email,
            'role'       => $role,
            'token'      => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);
    }

    /**
     * Acepta una invitación.
     * Si el usuario ya existe, lo vincula. Si no, debe registrarse primero.
     */
    public function accept(string $token, User $user): array
    {
        $invitation = CompanyInvitation::where('token', $token)->firstOrFail();

        if ($invitation->isAccepted()) {
            throw new \DomainException('Esta invitación ya fue aceptada.');
        }

        if ($invitation->isExpired()) {
            throw new \DomainException('Esta invitación ha expirado.');
        }

        if ($invitation->email !== $user->email) {
            throw new \DomainException('Esta invitación no corresponde a tu email.');
        }

        // Vincular usuario a la empresa
        $user->companies()->syncWithoutDetaching([
            $invitation->company_id => ['is_owner' => false],
        ]);

        // Crear employee en la empresa
        $employee = Employee::create([
            'company_id' => $invitation->company_id,
            'user_id'    => $user->id,
            'username'   => $user->username,
            'name'       => $user->name,
            'email'      => $user->email,
            'is_active'  => true,
        ]);

        $employee->assignRole($invitation->role);

        // Marcar invitación como aceptada
        $invitation->update(['accepted_at' => now()]);

        return [
            'company'  => $invitation->company,
            'employee' => $employee,
        ];
    }

    /**
     * Lista invitaciones pendientes de una empresa.
     */
    public function pendingByCompany(int $companyId): array
    {
        return CompanyInvitation::where('company_id', $companyId)
                                ->pending()
                                ->with('inviter:id,name')
                                ->get()
                                ->map(fn ($inv) => [
                                    'id'         => $inv->id,
                                    'email'      => $inv->email,
                                    'role'       => $inv->role,
                                    'invited_by' => $inv->inviter->name,
                                    'expires_at' => $inv->expires_at->toISOString(),
                                ])->toArray();
    }

    /**
     * Cancela una invitación.
     */
    public function cancel(int $invitationId, int $companyId): void
    {
        $invitation = CompanyInvitation::where('id', $invitationId)
                                        ->where('company_id', $companyId)
                                        ->pending()
                                        ->firstOrFail();

        $invitation->delete();
    }
}