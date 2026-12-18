<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WaitlistController extends Controller
{
    public function store(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'preferred_doctor_id' => ['nullable', 'integer'],
            'preferred_time_window' => ['required', 'in:any,morning,afternoon'],
            'is_urgent' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();
        Service::query()->whereKey((int) $validated['service_id'])->firstOrFail();

        WaitlistEntry::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => (int) $validated['patient_id'],
            'service_id' => (int) $validated['service_id'],
            'preferred_doctor_id' => isset($validated['preferred_doctor_id']) ? (int) $validated['preferred_doctor_id'] : null,
            'preferred_time_window' => (string) $validated['preferred_time_window'],
            'status' => 'waiting',
            'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
            'notes' => $validated['notes'] ?? null,
            'expires_at' => now()->addDays(30),
        ]);

        return back();
    }

    public function update(Request $request, WaitlistEntry $waitlistEntry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:waiting,contacted,booked,cancelled'],
        ]);

        $waitlistEntry->forceFill([
            'status' => (string) $validated['status'],
            'contacted_at' => $validated['status'] === 'contacted' ? now() : $waitlistEntry->contacted_at,
        ])->save();

        return back();
    }
}
