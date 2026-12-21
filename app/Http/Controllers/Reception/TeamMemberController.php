<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeamMemberController extends Controller
{
    public function store(
        Request $request,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $currentClinic = $clinicContext->require();
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', 'string', Rule::in([
                ClinicRole::Doctor->value,
                ClinicRole::Hygienist->value,
                ClinicRole::Assistant->value,
                ClinicRole::Reception->value,
                ClinicRole::Admin->value,
            ])],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'color_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'clinic_ids' => ['required', 'array', 'min:1'],
            'clinic_ids.*' => ['integer'],
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $role = ClinicRole::from((string) $validated['role']);
        $commissionRate = isset($validated['commission_rate']) && is_numeric($validated['commission_rate'])
            ? (float) $validated['commission_rate']
            : null;
        $colorHex = (string) $validated['color_hex'];

        /** @var list<int> $requestedClinicIds */
        $requestedClinicIds = array_values(array_map('intval', $validated['clinic_ids']));

        $targetClinics = Clinic::query()
            ->where('organization_id', $currentClinic->organization_id)
            ->where('is_active', true)
            ->whereIn('id', $requestedClinicIds)
            ->orderBy('id')
            ->get();

        if ($targetClinics->isEmpty()) {
            return back()->withErrors([
                'clinic_ids' => 'Seleziona almeno una sede valida della tua organizzazione.',
            ]);
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser !== null) {
            $belongsToSameOrg = $existingUser->memberships()
                ->whereHas('clinic', static fn ($q) => $q->where('organization_id', $currentClinic->organization_id))
                ->exists();

            if (! $belongsToSameOrg) {
                return back()->withErrors([
                    'email' => 'Questa email è già registrata su un’altra organizzazione. Usa un indirizzo email dedicato.',
                ]);
            }
        }

        $plainPassword = (string) $validated['password'];

        /** @var User $memberUser */
        $memberUser = DB::transaction(function () use (
            $existingUser,
            $validated,
            $email,
            $plainPassword,
            $targetClinics,
            $role,
            $colorHex,
            $commissionRate,
        ): User {
            /** @var Clinic $primaryClinic */
            $primaryClinic = $targetClinics->first();

            if ($existingUser !== null) {
                $user = $existingUser;
            } else {
                $user = User::query()->create([
                    'name' => trim((string) $validated['name']),
                    'email' => $email,
                    'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                        ? trim((string) $validated['phone'])
                        : null,
                    'password' => $plainPassword,
                    'default_clinic_id' => $primaryClinic->id,
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
            }

            foreach ($targetClinics as $clinic) {
                $user->attachToClinic(
                    clinic: $clinic,
                    role: $role,
                    colorHex: $colorHex,
                    commissionRate: $role->isClinical() ? $commissionRate : null,
                    defaultWorkspace: $role->defaultWorkspace(),
                );
            }

            return $user;
        });

        $auditLogger->record(
            action: 'team_member_created',
            auditable: $memberUser,
            metadata: [
                'email' => $memberUser->email,
                'role' => $role->value,
                'clinic_ids' => $targetClinics->pluck('id')->all(),
            ],
            user: $actor,
            clinicId: $currentClinic->id,
        );

        return back()->with('created_member', [
            'name' => $memberUser->name,
            'email' => $memberUser->email,
            'password' => $existingUser === null ? $plainPassword : null,
            'role_label' => $role->label(),
            'default_workspace' => $role->defaultWorkspace(),
            'clinic_names' => $targetClinics->pluck('name')->values()->all(),
        ]);
    }

    public function destroy(
        Request $request,
        int $membership,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $currentClinic = $clinicContext->require();
        /** @var User $actor */
        $actor = $request->user();

        /** @var ClinicMembership $record */
        $record = ClinicMembership::query()
            ->where('clinic_id', $currentClinic->id)
            ->findOrFail($membership);

        if ($record->user_id === $actor->id) {
            return back()->withErrors([
                'membership' => 'Non puoi disattivare il tuo stesso account da questa sede.',
            ]);
        }

        $record->forceFill(['is_active' => false])->save();

        $auditLogger->record(
            action: 'team_member_deactivated',
            auditable: $record,
            metadata: ['user_id' => $record->user_id],
            user: $actor,
            clinicId: $currentClinic->id,
        );

        return back()->with('status', 'Collaboratore rimosso dalla sede.');
    }
}
