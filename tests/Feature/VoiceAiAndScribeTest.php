<?php

use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function setupVoiceClinicFixture(): array
{
    $clinic = Clinic::factory()->create([
        'timezone' => 'Europe/Rome',
        'phone_landline' => '+39021234567',
        'ai_virtual_phone' => '+39029988776',
    ]);
    $doctor = User::factory()->create(['name' => 'Dr.ssa Elena Rossi']);
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);

    $owner = User::factory()->create(['name' => 'Dr. Marco Bianchi']);
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $chair = Chair::factory()->create(['clinic_id' => $clinic->id, 'name' => 'Riunito 1']);
    $service = Service::factory()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Visita Controllo',
        'duration_minutes' => 30,
        'buffer_minutes' => 0,
        'is_emergency_eligible' => true,
    ]);
    $service->doctors()->attach($doctor->id, ['clinic_id' => $clinic->id]);
    $service->chairs()->attach($chair->id, ['clinic_id' => $clinic->id]);

    $targetDay = CarbonImmutable::now('Europe/Rome')->addDays(2)->startOfDay();

    DoctorSchedule::query()->create([
        'clinic_id' => $clinic->id,
        'user_id' => $doctor->id,
        'default_chair_id' => $chair->id,
        'day_of_week' => $targetDay->dayOfWeekIso,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'is_active' => true,
    ]);

    $patient = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'first_name' => 'Luca',
        'last_name' => 'Verdi',
        'birth_date' => '1988-05-15',
        'phone' => '+393401119988',
        'preferred_doctor_id' => $doctor->id,
        'privacy_accepted_at' => null,
    ]);

    $secret = (string) config('quantumclinik.voice.tool_secret');

    return compact('clinic', 'doctor', 'owner', 'chair', 'service', 'targetDay', 'patient', 'secret');
}

test('voice tool endpoints require valid secret and support full booking, conflict, cancel + waitlist, and escalation flow', function (): void {
    $fx = setupVoiceClinicFixture();
    $headers = [
        'X-Voice-Secret' => $fx['secret'],
        'X-Clinic-Id' => (string) $fx['clinic']->id,
    ];

    // Missing or invalid secret -> 401
    $this->postJson(route('api.v1.voice.lookup-caller'), ['caller_phone' => '+393401119988'])
        ->assertUnauthorized();

    // 1. Lookup caller
    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.lookup-caller'), ['caller_phone' => '+393401119988'])
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('first_name', 'Luca')
        ->assertJsonPath('privacy_completed', false);

    // 2. Verify patient identity
    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.verify-patient'), [
            'caller_phone' => '+393401119988',
            'last_name' => 'Verdi',
            'birth_date' => '1988-05-15',
        ])
        ->assertOk()
        ->assertJsonPath('verified', true);

    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.verify-patient'), [
            'caller_phone' => '+393401119988',
            'last_name' => 'Sbagliato',
            'birth_date' => '1988-05-15',
        ])
        ->assertOk()
        ->assertJsonPath('verified', false);

    // 3. Available slots via SlotEngine
    $slotsResp = $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.available-slots'), [
            'service_id' => $fx['service']->id,
            'date' => $fx['targetDay']->toDateString(),
            'days' => 1,
        ])
        ->assertOk();

    $slot = $slotsResp->json('slots.0');
    expect($slot)->not->toBeNull();

    // 4. Book appointment via Voice AI -> creates appointment + sends WhatsApp confirmation with check-in link
    $bookResp = $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.appointments.book'), [
            'caller_phone' => '+393401119988',
            'service_id' => $fx['service']->id,
            'doctor_id' => $slot['doctor_id'],
            'chair_id' => $slot['chair_id'],
            'starts_at' => $slot['starts_at'],
        ])
        ->assertCreated()
        ->assertJsonPath('booked', true)
        ->assertJsonPath('whatsapp_confirmation_sent', true);

    $appointmentId = (int) $bookResp->json('appointment_id');
    $appointment = Appointment::query()->withoutGlobalScope('clinic')->findOrFail($appointmentId);
    expect($appointment->source)->toBe(AppointmentSource::VoiceAi);

    $confirmMsg = PatientMessage::query()->withoutGlobalScope('clinic')->where('appointment_id', $appointmentId)->first();
    expect($confirmMsg)->not->toBeNull();
    expect($confirmMsg?->body)->toContain('/check-in/');

    // Simultaneous double-booking on same slot returns 409 Conflict
    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.appointments.book'), [
            'caller_phone' => '+393401119988',
            'service_id' => $fx['service']->id,
            'doctor_id' => $slot['doctor_id'],
            'chair_id' => $slot['chair_id'],
            'starts_at' => $slot['starts_at'],
        ])
        ->assertStatus(409)
        ->assertJsonPath('conflict', true);

    // 5. Add waitlist candidate and cancel appointment -> waitlist candidate receives WhatsApp offer
    $waitPatient = Patient::factory()->create(['clinic_id' => $fx['clinic']->id, 'phone' => '+393499990011']);
    $waitEntry = WaitlistEntry::query()->create([
        'clinic_id' => $fx['clinic']->id,
        'patient_id' => $waitPatient->id,
        'service_id' => $fx['service']->id,
        'preferred_doctor_id' => $fx['doctor']->id,
        'status' => 'waiting',
    ]);

    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.appointments.cancel'), [
            'appointment_id' => $appointmentId,
            'reason' => 'Imprevisto di lavoro',
        ])
        ->assertOk()
        ->assertJsonPath('cancelled', true)
        ->assertJsonPath('waitlist_candidates_notified', 1);

    expect($waitEntry->fresh()->status)->toBe('contacted');
    expect(PatientMessage::query()->withoutGlobalScope('clinic')->where('template', 'waitlist_offer')->exists())->toBeTrue();

    // 6. Escalation creates callback_required ticket and returns warm transfer landline
    $this->withHeaders($headers)
        ->postJson(route('api.v1.voice.escalate'), [
            'caller_phone' => '+393401119988',
            'reason' => 'Paziente chiede dettagli su finanziamento',
            'triage_level' => 'urgent',
        ])
        ->assertOk()
        ->assertJsonPath('escalated', true)
        ->assertJsonPath('warm_transfer_number', '+39021234567');
});

test('retell post-call webhook verifies HMAC signature, encrypts transcript, and records voice usage metering', function (): void {
    $fx = setupVoiceClinicFixture();
    $payload = [
        'event' => 'call_analyzed',
        'call' => [
            'call_id' => 'retell_call_xyz_001',
            'from_number' => $fx['patient']->phone,
            'to_number' => $fx['clinic']->ai_virtual_phone,
            'start_timestamp' => now()->subSeconds(85)->getTimestampMs(),
            'end_timestamp' => now()->getTimestampMs(),
            'duration_ms' => 85000,
            'transcript' => 'Paziente Luca Verdi chiede un controllo per dolore sensibile sul 36.',
            'metadata' => ['clinic_id' => $fx['clinic']->id],
            'call_analysis' => [
                'call_summary' => 'Richiesta controllo per sensibilità dentale.',
                'custom_analysis_data' => [
                    'outcome' => 'booked',
                    'triage_level' => 'routine',
                ],
            ],
        ],
    ];

    $jsonBody = json_encode($payload, JSON_THROW_ON_ERROR);

    // Invalid signature -> 401
    $this->call('POST', '/api/v1/voice/webhooks/retell', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_RETELL_SIGNATURE' => 'invalid-signature',
    ], $jsonBody)->assertUnauthorized();

    // Valid HMAC SHA-256 signature -> 200 + encrypted transcript + usage record
    $secret = (string) config('quantumclinik.voice.retell.webhook_secret');
    $validSignature = hash_hmac('sha256', $jsonBody, $secret);

    $this->call('POST', '/api/v1/voice/webhooks/retell', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_RETELL_SIGNATURE' => $validSignature,
    ], $jsonBody)
        ->assertOk()
        ->assertJsonPath('received', true)
        ->assertJsonPath('billable_seconds', 85);

    $rawCall = DB::table('voice_calls')->where('external_call_id', 'retell_call_xyz_001')->first();
    expect($rawCall)->not->toBeNull();
    expect((string) $rawCall->transcript)->not->toContain('sensibile sul 36');

    $call = VoiceCall::query()->withoutGlobalScope('clinic')->where('external_call_id', 'retell_call_xyz_001')->firstOrFail();
    expect($call->transcript)->toContain('sensibile sul 36');
    expect(VoiceUsageRecord::query()->withoutGlobalScope('clinic')->where('voice_call_id', $call->id)->value('billable_seconds'))->toBe(85);
});

test('doctor AI scribe structures dictation, saves encrypted clinical note, and reception simulator works', function (): void {
    $fx = setupVoiceClinicFixture();

    // Doctor AI Scribe preview
    $this->actingAs($fx['doctor'])
        ->postJson(route('doctor.scribe.preview'), [
            'raw_dictation' => 'Eseguita otturazione composita sul 36 con anestesia locale, rivedere il paziente tra 14 giorni per controllo.',
        ])
        ->assertOk()
        ->assertJsonPath('detected_tooth_fdi', '36')
        ->assertJsonPath('handover_task', 'Rivedere il paziente tra 14 giorni per controllo.');

    // Doctor AI Scribe save
    $this->actingAs($fx['doctor'])
        ->post(route('doctor.scribe.store'), [
            'patient_id' => $fx['patient']->id,
            'raw_dictation' => 'Eseguita otturazione composita sul 36 con anestesia locale, rivedere il paziente tra 14 giorni per controllo.',
        ])
        ->assertRedirect();

    $note = ClinicalNote::query()->withoutGlobalScope('clinic')->where('patient_id', $fx['patient']->id)->firstOrFail();
    expect($note->ai_transcript)->toContain('otturazione composita sul 36');
    expect($note->handover_task_text)->toContain('14 giorni');

    // Reception Voice Calls dashboard & simulator
    $this->actingAs($fx['owner'])
        ->get(route('reception.voice-calls'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('reception/voice-calls'));

    $this->actingAs($fx['owner'])
        ->post(route('reception.voice-calls.simulate'), [
            'scenario' => 'book',
            'caller_phone' => '+393470001122',
            'first_name' => 'Giulia',
            'last_name' => 'Test',
            'service_id' => $fx['service']->id,
        ])
        ->assertRedirect();

    expect(VoiceCall::query()->withoutGlobalScope('clinic')->where('caller_phone', '+393470001122')->exists())->toBeTrue();
    expect(PatientMessage::query()->withoutGlobalScope('clinic')->where('recipient', '+393470001122')->exists())->toBeTrue();
});
