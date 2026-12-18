<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Billing\Services\PlanQuotaService;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicModule;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClinicResourcesController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $chairs = Chair::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Chair $chair): array => [
                'id' => $chair->id,
                'name' => $chair->name,
                'category' => $chair->category,
                'color_hex' => $chair->color_hex,
                'is_active' => $chair->is_active,
            ])
            ->values();

        $services = Service::query()
            ->with(['doctors:id,name', 'chairs:id,name'])
            ->orderBy('name')
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'code' => $service->code,
                'category' => $service->category,
                'duration_minutes' => $service->duration_minutes,
                'buffer_minutes' => $service->buffer_minutes,
                'default_price_cents' => $service->default_price_cents,
                'is_emergency_eligible' => $service->is_emergency_eligible,
                'color_hex' => $service->color_hex,
                'doctor_names' => $service->doctors->pluck('name')->values()->all(),
                'chair_names' => $service->chairs->pluck('name')->values()->all(),
            ])
            ->values();

        $doctors = ClinicMembership::query()
            ->with('user:id,name')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'doctor', 'hygienist'])
            ->orderBy('id')
            ->get()
            ->map(static fn (ClinicMembership $member): array => [
                'id' => $member->user_id,
                'name' => $member->user->name,
                'role_label' => $member->role->label(),
            ])
            ->values();

        $schedulesCount = DoctorSchedule::query()->where('is_active', true)->count();

        return Inertia::render('reception/resources', [
            'clinicBranding' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'logo_url' => $clinic->logoUrl(),
                'facility_type' => $clinic->facility_type,
                'enabled_modules' => $clinic->resolvedModules(),
            ],
            'facilityTypes' => ClinicModule::facilityTypes(),
            'moduleCatalog' => ClinicModule::catalog(),
            'chairs' => $chairs,
            'services' => $services,
            'doctors' => $doctors,
            'schedulesCount' => $schedulesCount,
        ]);
    }

    public function updateModules(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'facility_type' => ['required', 'string', Rule::in(array_keys(ClinicModule::facilityTypes()))],
            'enabled_modules' => ['required', 'array'],
            'enabled_modules.*' => ['boolean'],
        ]);

        $normalized = [];
        foreach (ClinicModule::cases() as $module) {
            $normalized[$module->value] = (bool) ($validated['enabled_modules'][$module->value] ?? false);
        }

        $clinic->forceFill([
            'facility_type' => (string) $validated['facility_type'],
            'enabled_modules' => $normalized,
        ])->save();

        return back()->with('status', 'Configurazione istituto e moduli aggiornata!');
    }

    public function storeChair(
        Request $request,
        ClinicContext $clinicContext,
        PlanQuotaService $planQuotaService,
    ): RedirectResponse {
        $clinic = $clinicContext->require();

        if (! $planQuotaService->canAddChair($clinic)) {
            return back()->withErrors([
                'name' => 'Limite massimo di poltrone raggiunto per il piano attivo. Effettua l\'upgrade nella sezione Piano & Consumi.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:standard,surgery,hygiene,orthodontics'],
            'color_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        Chair::query()->create([
            'clinic_id' => $clinic->id,
            'name' => (string) $validated['name'],
            'category' => (string) $validated['category'],
            'color_hex' => (string) $validated['color_hex'],
            'sort_order' => Chair::query()->count() + 1,
            'is_active' => true,
        ]);

        return back();
    }

    public function storeService(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['nullable', 'string', 'max:32'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:60'],
            'default_price_eur' => ['required', 'numeric', 'min:0', 'max:50000'],
            'is_emergency_eligible' => ['nullable', 'boolean'],
            'color_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'doctor_ids' => ['nullable', 'array'],
            'doctor_ids.*' => ['integer'],
            'chair_ids' => ['nullable', 'array'],
            'chair_ids.*' => ['integer'],
        ]);

        $service = Service::query()->create([
            'clinic_id' => $clinic->id,
            'name' => (string) $validated['name'],
            'code' => $validated['code'] ?? null,
            'category' => 'general',
            'duration_minutes' => (int) $validated['duration_minutes'],
            'buffer_minutes' => (int) ($validated['buffer_minutes'] ?? 0),
            'default_price_cents' => (int) round(((float) $validated['default_price_eur']) * 100),
            'is_emergency_eligible' => (bool) ($validated['is_emergency_eligible'] ?? false),
            'color_hex' => (string) $validated['color_hex'],
            'is_active' => true,
        ]);

        $doctorSync = [];
        foreach (($validated['doctor_ids'] ?? []) as $doctorId) {
            $doctorSync[(int) $doctorId] = ['clinic_id' => $clinic->id];
        }
        $service->doctors()->sync($doctorSync);

        $chairSync = [];
        foreach (($validated['chair_ids'] ?? []) as $chairId) {
            $chairSync[(int) $chairId] = ['clinic_id' => $clinic->id];
        }
        $service->chairs()->sync($chairSync);

        return back();
    }
}
