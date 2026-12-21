<?php

namespace App\Http\Controllers\Tenancy;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClinicAppQrController extends Controller
{
    public function qrSvg(ClinicContext $clinicContext, string $mode = 'install'): HttpResponse
    {
        $clinic = $clinicContext->require();
        $targetUrl = $mode === 'invite'
            ? self::inviteUrlFor($clinic)
            : self::installUrlFor($clinic);

        $renderer = new ImageRenderer(
            new RendererStyle(
                size: 320,
                margin: 2,
                fill: Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(13, 59, 64)),
            ),
            new SvgImageBackEnd,
        );

        $writer = new Writer($renderer);
        $svg = $writer->writeString($targetUrl);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function showInstallPage(Request $request, Clinic $clinic): Response
    {
        abort_unless($clinic->is_active, 404);
        $clinic->loadMissing('organization');

        $isInviteValid = $request->boolean('invite') && $request->hasValidSignature();
        $registerPostUrl = $isInviteValid
            ? URL::temporarySignedRoute(
                'clinic.app-install.register',
                now()->addHours(2),
                ['clinic' => $clinic->slug],
            )
            : null;

        return Inertia::render('tenancy/app-install', [
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'city' => $clinic->city,
                'organization_name' => $clinic->organization->name,
                'logo_url' => $clinic->logoUrl(),
            ],
            'canSelfRegister' => $isInviteValid,
            'registerPostUrl' => $registerPostUrl,
            'installUrl' => self::installUrlFor($clinic),
            'roles' => [
                ['value' => ClinicRole::Doctor->value, 'label' => ClinicRole::Doctor->label()],
                ['value' => ClinicRole::Hygienist->value, 'label' => ClinicRole::Hygienist->label()],
                ['value' => ClinicRole::Assistant->value, 'label' => ClinicRole::Assistant->label()],
                ['value' => ClinicRole::Reception->value, 'label' => ClinicRole::Reception->label()],
            ],
        ]);
    }

    public function registerFromInvite(
        Request $request,
        Clinic $clinic,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($clinic->is_active, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'role' => ['required', 'string', Rule::in([
                ClinicRole::Doctor->value,
                ClinicRole::Hygienist->value,
                ClinicRole::Assistant->value,
                ClinicRole::Reception->value,
            ])],
        ]);

        $role = ClinicRole::from((string) $validated['role']);
        $email = strtolower(trim((string) $validated['email']));

        /** @var User $user */
        $user = DB::transaction(function () use ($validated, $email, $clinic, $role): User {
            $created = User::query()->create([
                'name' => trim((string) $validated['name']),
                'email' => $email,
                'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                    ? trim((string) $validated['phone'])
                    : null,
                'password' => (string) $validated['password'],
                'default_clinic_id' => $clinic->id,
            ]);

            $created->forceFill(['email_verified_at' => now()])->save();

            $created->attachToClinic(
                clinic: $clinic,
                role: $role,
                colorHex: $role === ClinicRole::Assistant ? '#f59e0b' : '#0d9488',
                defaultWorkspace: $role->defaultWorkspace(),
            );

            return $created;
        });

        $auditLogger->record(
            action: 'staff_registered_via_qr_invite',
            auditable: $user,
            metadata: [
                'email' => $user->email,
                'role' => $role->value,
                'clinic_id' => $clinic->id,
            ],
            user: $user,
            clinicId: $clinic->id,
            request: $request,
        );

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_clinic_id', $clinic->id);

        return redirect()->to(
            $role->defaultWorkspace() === 'doctor'
                ? route('doctor.today')
                : route('reception.agenda')
        );
    }

    public static function installUrlFor(Clinic $clinic): string
    {
        return route('clinic.app-install.show', ['clinic' => $clinic->slug]);
    }

    public static function inviteUrlFor(Clinic $clinic): string
    {
        return URL::temporarySignedRoute(
            'clinic.app-install.show',
            now()->addDays(7),
            ['clinic' => $clinic->slug, 'invite' => 1],
        );
    }
}
