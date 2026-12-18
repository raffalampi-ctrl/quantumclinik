<?php

namespace App\Http\Controllers\Patient;

use App\Domain\Clinical\Models\AnamnesisSubmission;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\PatientMedicalAlert;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PreVisitCheckInController extends Controller
{
    public function show(Request $request, int $patient): Response
    {
        /** @var Patient $record */
        $record = Patient::query()
            ->withoutGlobalScope('clinic')
            ->with('clinic:id,name,city,phone_landline,logo_path,updated_at')
            ->findOrFail($patient);

        $submitUrl = URL::temporarySignedRoute(
            'patient.checkin.store',
            now()->addHours(2),
            ['patient' => $record->id],
        );

        return Inertia::render('patient/check-in', [
            'clinic' => [
                'name' => $record->clinic->name,
                'city' => $record->clinic->city,
                'phone_landline' => $record->clinic->phone_landline,
                'logo_url' => $record->clinic->logoUrl(),
            ],
            'patient' => [
                'first_name' => $record->first_name,
                'full_name' => $record->full_name,
            ],
            'submitUrl' => $submitUrl,
            'completed' => $request->boolean('completed'),
        ]);
    }

    public function store(Request $request, int $patient, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var Patient $record */
        $record = Patient::query()
            ->withoutGlobalScope('clinic')
            ->findOrFail($patient);

        $validated = $request->validate([
            'allergies' => ['nullable', 'string', 'max:500'],
            'medications' => ['nullable', 'string', 'max:500'],
            'anticoagulants' => ['required', 'boolean'],
            'bisphosphonates' => ['required', 'boolean'],
            'diabetes' => ['required', 'boolean'],
            'hypertension' => ['required', 'boolean'],
            'pregnancy' => ['required', 'boolean'],
            'smoker' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'signature_name' => ['required', 'string', 'max:160'],
            'privacy_accepted' => ['accepted'],
        ]);

        $answers = [
            'allergies' => $validated['allergies'] ?? '',
            'medications' => $validated['medications'] ?? '',
            'anticoagulants' => (bool) $validated['anticoagulants'],
            'bisphosphonates' => (bool) $validated['bisphosphonates'],
            'diabetes' => (bool) $validated['diabetes'],
            'hypertension' => (bool) $validated['hypertension'],
            'pregnancy' => (bool) $validated['pregnancy'],
            'smoker' => (bool) $validated['smoker'],
            'notes' => $validated['notes'] ?? '',
        ];

        $submission = AnamnesisSubmission::query()->create([
            'clinic_id' => $record->clinic_id,
            'patient_id' => $record->id,
            'answers' => $answers,
            'signature_name' => (string) $validated['signature_name'],
            'privacy_accepted' => true,
            'signed_at' => now(),
            'signed_ip' => $request->ip(),
            'source' => 'pre_visit_link',
        ]);

        $record->forceFill(['privacy_accepted_at' => now()])->save();

        // Auto-genera Alert Clinici Critici in testata rossa per il dottore
        if (trim((string) ($validated['allergies'] ?? '')) !== '') {
            PatientMedicalAlert::query()->firstOrCreate(
                [
                    'clinic_id' => $record->clinic_id,
                    'patient_id' => $record->id,
                    'category' => 'allergy',
                    'label' => 'Allergie dichiarate: '.mb_substr(trim((string) $validated['allergies']), 0, 120),
                ],
                ['severity' => 'critical', 'is_active' => true],
            );
        }

        if ((bool) $validated['anticoagulants']) {
            PatientMedicalAlert::query()->firstOrCreate(
                [
                    'clinic_id' => $record->clinic_id,
                    'patient_id' => $record->id,
                    'category' => 'medication',
                    'label' => 'Terapia Anticoagulante (Check-in Paziente)',
                ],
                ['severity' => 'critical', 'is_active' => true],
            );
        }

        if ((bool) $validated['bisphosphonates']) {
            PatientMedicalAlert::query()->firstOrCreate(
                [
                    'clinic_id' => $record->clinic_id,
                    'patient_id' => $record->id,
                    'category' => 'medication',
                    'label' => 'Terapia Bifosfonati (Rischio Chirurgia)',
                ],
                ['severity' => 'critical', 'is_active' => true],
            );
        }

        if ((bool) $validated['pregnancy']) {
            PatientMedicalAlert::query()->firstOrCreate(
                [
                    'clinic_id' => $record->clinic_id,
                    'patient_id' => $record->id,
                    'category' => 'pregnancy',
                    'label' => 'Gravidanza in corso',
                ],
                ['severity' => 'critical', 'is_active' => true],
            );
        }

        $auditLogger->record(
            action: 'pre_visit_checkin_submitted',
            auditable: $submission,
            metadata: ['patient_id' => $record->id, 'source' => 'pre_visit_link'],
            user: null,
            clinicId: $record->clinic_id,
            request: $request,
        );

        return redirect()->to(URL::temporarySignedRoute(
            'patient.checkin.show',
            now()->addHours(2),
            ['patient' => $record->id, 'completed' => 1],
        ));
    }
}
