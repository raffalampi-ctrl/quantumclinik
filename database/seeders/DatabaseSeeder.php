<?php

namespace Database\Seeders;

use App\Domain\Billing\Models\PlatformSetting;
use App\Domain\Clinical\Models\AnamnesisSubmission;
use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\PatientMedicalAlert;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Enums\ScheduleExceptionType;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\ScheduleException;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Tenancy\Enums\ClinicModule;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'gruppo-sorriso-milano'],
            [
                'name' => 'Gruppo Odontoiatrico Sorriso',
                'vat_number' => 'IT12345678901',
                'billing_email' => 'amministrazione@grupposorriso.it',
                'plan_tier' => 'pro',
                'trial_ends_at' => now()->addDays(14),
            ],
        );

        $clinicMilano = Clinic::query()->firstOrCreate(
            ['slug' => 'studio-milano-duomo'],
            [
                'organization_id' => $organization->id,
                'name' => 'Studio Milano Duomo',
                'email' => 'milano@grupposorriso.it',
                'phone_landline' => '+39021234567',
                'iban' => 'IT60X0542811101000000123456',
                'stripe_connect_account_id' => 'acct_qc_milano_demo',
                'stripe_connect_enabled' => true,
                'bank_feed_provider' => 'fabrick',
                'ai_virtual_phone' => '+39029988771',
                'address' => 'Via Torino 24',
                'city' => 'Milano',
                'postal_code' => '20123',
                'timezone' => 'Europe/Rome',
                'recording_retention_days' => 30,
                'ai_settings' => [
                    'provider' => 'retell',
                    'voice_engine' => 'elevenlabs_it',
                    'routing_mode' => 'hybrid',
                    'privacy_notice_enabled' => true,
                ],
            ],
        );

        $clinicMonza = Clinic::query()->firstOrCreate(
            ['slug' => 'studio-monza-centro'],
            [
                'organization_id' => $organization->id,
                'name' => 'Studio Monza Centro',
                'email' => 'monza@grupposorriso.it',
                'phone_landline' => '+39039234567',
                'iban' => 'IT45X0542811101000000987654',
                'stripe_connect_account_id' => 'acct_qc_monza_demo',
                'stripe_connect_enabled' => true,
                'bank_feed_provider' => 'csv_manual',
                'ai_virtual_phone' => '+39039998872',
                'address' => 'Corso Italia 18',
                'city' => 'Monza',
                'postal_code' => '20900',
                'timezone' => 'Europe/Rome',
                'recording_retention_days' => 30,
                'ai_settings' => [
                    'provider' => 'retell',
                    'voice_engine' => 'elevenlabs_it',
                    'routing_mode' => 'hybrid',
                    'privacy_notice_enabled' => true,
                ],
            ],
        );

        $clinicLab = Clinic::query()->firstOrCreate(
            ['slug' => 'laboratorio-odontotecnico-milano'],
            [
                'organization_id' => $organization->id,
                'name' => 'Istituto Odontotecnico Milano CAD/CAM',
                'facility_type' => 'dental_lab',
                'enabled_modules' => ClinicModule::defaultsForFacilityType('dental_lab'),
                'email' => 'lab@sorrisomilano.test',
                'phone_landline' => '+39028990011',
                'iban' => 'IT91R0306909606100000154321',
                'stripe_connect_account_id' => 'acct_mock_qc_lab_01',
                'stripe_connect_enabled' => true,
                'bank_feed_provider' => 'csv_manual',
                'address' => 'Via Tortona 31',
                'city' => 'Milano',
                'postal_code' => '20144',
                'timezone' => 'Europe/Rome',
                'recording_retention_days' => 30,
            ],
        );

        PlatformSetting::current();

        $owner = User::query()->firstOrCreate(
            ['email' => 'titolare@quantumclinik.test'],
            [
                'name' => 'Dr. Marco Bianchi',
                'phone' => '+393401112233',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_super_admin' => true,
                'default_clinic_id' => $clinicMilano->id,
            ],
        );
        $owner->attachToClinic($clinicMilano, ClinicRole::Owner, colorHex: '#0d9488');
        $owner->attachToClinic($clinicMonza, ClinicRole::Owner, colorHex: '#0284c7');
        $owner->attachToClinic($clinicLab, ClinicRole::Owner, colorHex: '#f59e0b');

        $reception = User::query()->firstOrCreate(
            ['email' => 'segreteria@quantumclinik.test'],
            [
                'name' => 'Giulia Conti',
                'phone' => '+393402223344',
                'password' => 'password',
                'email_verified_at' => now(),
                'default_clinic_id' => $clinicMilano->id,
            ],
        );
        $reception->attachToClinic($clinicMilano, ClinicRole::Reception, colorHex: '#6366f1');

        $doctor = User::query()->firstOrCreate(
            ['email' => 'dottore@quantumclinik.test'],
            [
                'name' => 'Dr.ssa Elena Rossi',
                'phone' => '+393403334455',
                'password' => 'password',
                'email_verified_at' => now(),
                'default_clinic_id' => $clinicMilano->id,
            ],
        );
        $doctor->attachToClinic($clinicMilano, ClinicRole::Doctor, colorHex: '#0ea5e9', commissionRate: 40.00);
        $doctor->attachToClinic($clinicMonza, ClinicRole::Doctor, colorHex: '#8b5cf6', commissionRate: 45.00);

        $hygienist = User::query()->firstOrCreate(
            ['email' => 'igienista@quantumclinik.test'],
            [
                'name' => 'Dott. Luca Ferri',
                'phone' => '+393404445566',
                'password' => 'password',
                'email_verified_at' => now(),
                'default_clinic_id' => $clinicMilano->id,
            ],
        );
        $hygienist->attachToClinic($clinicMilano, ClinicRole::Hygienist, colorHex: '#10b981', commissionRate: 35.00);

        $this->seedClinicOperations($clinicMilano, $owner, $doctor, $hygienist);
        $this->seedClinicOperations($clinicMonza, $owner, $doctor, null);
    }

    private function seedClinicOperations(Clinic $clinic, User $owner, User $doctor, ?User $hygienist): void
    {
        $chair1 = Chair::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'name' => 'Riunito 1 · Conservativa'],
            ['category' => 'standard', 'color_hex' => '#0d9488', 'sort_order' => 1, 'is_active' => true],
        );
        $chair2 = Chair::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'name' => 'Riunito 2 · Chirurgia'],
            ['category' => 'surgery', 'color_hex' => '#0284c7', 'sort_order' => 2, 'is_active' => true],
        );
        $chair3 = Chair::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'name' => 'Riunito 3 · Igiene'],
            ['category' => 'hygiene', 'color_hex' => '#10b981', 'sort_order' => 3, 'is_active' => true],
        );

        $srvFirstVisit = Service::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'code' => 'PV-01'],
            [
                'name' => 'Prima Visita + Piano di Cura',
                'category' => 'visita',
                'duration_minutes' => 30,
                'buffer_minutes' => 0,
                'default_price_cents' => 8000,
                'is_emergency_eligible' => false,
                'color_hex' => '#0ea5e9',
            ],
        );
        $srvHygiene = Service::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'code' => 'IG-01'],
            [
                'name' => 'Igiene Orale Professionale',
                'category' => 'igiene',
                'duration_minutes' => 45,
                'buffer_minutes' => 0,
                'default_price_cents' => 9500,
                'is_emergency_eligible' => false,
                'color_hex' => '#10b981',
            ],
        );
        $srvSurgery = Service::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'code' => 'CH-01'],
            [
                'name' => 'Estrazione / Chirurgia Orale',
                'category' => 'chirurgia',
                'duration_minutes' => 60,
                'buffer_minutes' => 15,
                'default_price_cents' => 25000,
                'is_emergency_eligible' => false,
                'color_hex' => '#6366f1',
            ],
        );
        $srvEmergency = Service::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'code' => 'URG-01'],
            [
                'name' => 'Urgenza Odontoiatrica (Dolore / Trauma)',
                'category' => 'urgenza',
                'duration_minutes' => 30,
                'buffer_minutes' => 0,
                'default_price_cents' => 7000,
                'is_emergency_eligible' => true,
                'color_hex' => '#ef4444',
            ],
        );

        // Abilitazioni poltrone <-> prestazioni
        $srvFirstVisit->chairs()->syncWithoutDetaching([
            $chair1->id => ['clinic_id' => $clinic->id],
            $chair2->id => ['clinic_id' => $clinic->id],
        ]);
        $srvHygiene->chairs()->syncWithoutDetaching([
            $chair3->id => ['clinic_id' => $clinic->id],
            $chair1->id => ['clinic_id' => $clinic->id],
        ]);
        $srvSurgery->chairs()->syncWithoutDetaching([
            $chair2->id => ['clinic_id' => $clinic->id],
        ]);
        $srvEmergency->chairs()->syncWithoutDetaching([
            $chair1->id => ['clinic_id' => $clinic->id],
            $chair2->id => ['clinic_id' => $clinic->id],
        ]);

        // Abilitazioni dottori <-> prestazioni
        $srvFirstVisit->doctors()->syncWithoutDetaching([
            $owner->id => ['clinic_id' => $clinic->id],
            $doctor->id => ['clinic_id' => $clinic->id],
        ]);
        $srvSurgery->doctors()->syncWithoutDetaching([
            $owner->id => ['clinic_id' => $clinic->id],
        ]);
        $srvEmergency->doctors()->syncWithoutDetaching([
            $owner->id => ['clinic_id' => $clinic->id],
            $doctor->id => ['clinic_id' => $clinic->id],
        ]);
        $hygieneDoctors = [
            $doctor->id => ['clinic_id' => $clinic->id],
        ];
        if ($hygienist !== null) {
            $hygieneDoctors[$hygienist->id] = ['clinic_id' => $clinic->id];
        }
        $srvHygiene->doctors()->syncWithoutDetaching($hygieneDoctors);

        // Turni settimanali Lun-Sab (1..6)
        foreach (range(1, 6) as $day) {
            DoctorSchedule::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'user_id' => $owner->id, 'day_of_week' => $day, 'start_time' => '09:00'],
                ['default_chair_id' => $chair2->id, 'end_time' => '13:00', 'is_active' => true],
            );
            DoctorSchedule::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'user_id' => $owner->id, 'day_of_week' => $day, 'start_time' => '14:30'],
                ['default_chair_id' => $chair2->id, 'end_time' => '19:00', 'is_active' => true],
            );

            DoctorSchedule::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'user_id' => $doctor->id, 'day_of_week' => $day, 'start_time' => '09:00'],
                ['default_chair_id' => $chair1->id, 'end_time' => '13:00', 'is_active' => true],
            );
            DoctorSchedule::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'user_id' => $doctor->id, 'day_of_week' => $day, 'start_time' => '14:30'],
                ['default_chair_id' => $chair1->id, 'end_time' => '18:30', 'is_active' => true],
            );

            if ($hygienist !== null) {
                DoctorSchedule::query()->firstOrCreate(
                    ['clinic_id' => $clinic->id, 'user_id' => $hygienist->id, 'day_of_week' => $day, 'start_time' => '09:00'],
                    ['default_chair_id' => $chair3->id, 'end_time' => '17:00', 'is_active' => true],
                );
            }
        }

        // Pazienti demo
        $patient1 = Patient::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'phone' => '+393471112233'],
            [
                'first_name' => 'Alessandro',
                'last_name' => 'Moretti',
                'birth_date' => '1986-04-12',
                'fiscal_code' => 'MRTLSN86D12F205K',
                'email' => 'alessandro.moretti@example.it',
                'portal_password' => 'password',
                'portal_enabled' => true,
                'preferred_doctor_id' => $doctor->id,
                'privacy_accepted_at' => now()->subMonths(3),
            ],
        );
        $patient2 = Patient::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'phone' => '+393482223344'],
            [
                'first_name' => 'Chiara',
                'last_name' => 'Lombardi',
                'birth_date' => '1992-09-23',
                'fiscal_code' => 'LMBCHR92P63F205T',
                'email' => 'chiara.lombardi@example.it',
                'preferred_doctor_id' => $owner->id,
                'privacy_accepted_at' => now()->subMonths(1),
            ],
        );
        $patient3 = Patient::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'phone' => '+393493334455'],
            [
                'first_name' => 'Matteo',
                'last_name' => 'Galli',
                'birth_date' => '1978-11-05',
                'fiscal_code' => 'GLLMTT78S05F205R',
                'email' => 'matteo.galli@example.it',
                'preferred_doctor_id' => $doctor->id,
            ],
        );
        Patient::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'phone' => '+393454445566'],
            [
                'first_name' => 'Nicola',
                'last_name' => 'Ferretti',
                'birth_date' => '1984-07-19',
                'fiscal_code' => 'FRRNCL84L19F205M',
                'email' => 'nicola.ferretti@example.it',
                'portal_password' => 'password',
                'portal_enabled' => true,
                'preferred_doctor_id' => $doctor->id,
                'privacy_accepted_at' => now()->subWeeks(2),
            ],
        );

        $today = now($clinic->timezone)->startOfDay();

        // Slot cuscinetto urgenze oggi pomeriggio
        ScheduleException::query()->firstOrCreate(
            [
                'clinic_id' => $clinic->id,
                'user_id' => $doctor->id,
                'type' => ScheduleExceptionType::EmergencyBuffer,
                'starts_at' => $today->setTime(16, 30),
            ],
            [
                'chair_id' => $chair1->id,
                'ends_at' => $today->setTime(17, 30),
                'auto_release_hours_before' => 4,
                'reason' => 'Cuscinetto giornaliero urgenze AI',
            ],
        );

        if (Appointment::query()->where('clinic_id', $clinic->id)->doesntExist()) {
            Appointment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'doctor_id' => $doctor->id,
                'chair_id' => $chair1->id,
                'service_id' => $srvFirstVisit->id,
                'starts_at' => $today->setTime(9, 30),
                'ends_at' => $today->setTime(10, 0),
                'status' => AppointmentStatus::WaitingRoom,
                'source' => AppointmentSource::Manual,
                'checked_in_at' => now()->subMinutes(8),
                'notes' => 'Paziente arrivato in anticipo, anamnesi aggiornata.',
            ]);

            Appointment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient2->id,
                'doctor_id' => $owner->id,
                'chair_id' => $chair2->id,
                'service_id' => $srvSurgery->id,
                'starts_at' => $today->setTime(10, 0),
                'ends_at' => $today->setTime(11, 15),
                'status' => AppointmentStatus::InChair,
                'source' => AppointmentSource::Manual,
                'checked_in_at' => now()->subMinutes(25),
                'seated_at' => now()->subMinutes(15),
                'notes' => 'Estrazione ottavo inferiore destro.',
            ]);

            Appointment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient3->id,
                'doctor_id' => $doctor->id,
                'chair_id' => $chair1->id,
                'service_id' => $srvEmergency->id,
                'starts_at' => $today->setTime(15, 0),
                'ends_at' => $today->setTime(15, 30),
                'status' => AppointmentStatus::Confirmed,
                'source' => AppointmentSource::VoiceAi,
                'is_urgent' => true,
                'notes' => 'Prenotato via Assistente Vocale AI: dolore acuto molare superiore.',
            ]);
        }

        WaitlistEntry::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient3->id, 'service_id' => $srvHygiene->id],
            [
                'preferred_doctor_id' => $hygienist !== null ? $hygienist->id : $doctor->id,
                'preferred_time_window' => 'morning',
                'status' => 'waiting',
                'is_urgent' => false,
                'notes' => 'Disponibile con preavviso di 2 ore in caso di disdetta.',
                'expires_at' => now()->addDays(30),
            ],
        );

        // Dati clinici demo (Milestone 3)
        PatientMedicalAlert::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient1->id, 'label' => 'Allergia Penicillina'],
            [
                'severity' => 'critical',
                'category' => 'allergy',
                'details' => 'Reazione cutanea documentata ad amoxicillina. Usare macrolidi.',
                'is_active' => true,
                'created_by' => $doctor->id,
            ],
        );
        PatientMedicalAlert::query()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient2->id, 'label' => 'Terapia Anticoagulante (Eliquis)'],
            [
                'severity' => 'critical',
                'category' => 'medication',
                'details' => 'Valutare sospensione pre-chirurgia con cardiologo.',
                'is_active' => true,
                'created_by' => $owner->id,
            ],
        );

        if (OdontogramEntry::query()->where('clinic_id', $clinic->id)->where('patient_id', $patient1->id)->doesntExist()) {
            OdontogramEntry::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'tooth_fdi' => '16',
                'surface' => 'O',
                'condition' => 'caries',
                'notes' => 'Carie occlusale media da trattare in conservativa.',
                'recorded_by' => $doctor->id,
                'recorded_at' => now()->subDays(12),
            ]);
            OdontogramEntry::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'tooth_fdi' => '36',
                'surface' => 'M',
                'condition' => 'filling',
                'notes' => 'Otturazione composita eseguita senza complicanze.',
                'recorded_by' => $doctor->id,
                'recorded_at' => now()->subMonths(2),
            ]);
            OdontogramEntry::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'tooth_fdi' => '46',
                'surface' => 'whole',
                'condition' => 'crown',
                'notes' => 'Corona in zirconia integra.',
                'recorded_by' => $owner->id,
                'recorded_at' => now()->subMonths(6),
            ]);
        }

        if (ClinicalNote::query()->where('clinic_id', $clinic->id)->where('patient_id', $patient1->id)->doesntExist()) {
            ClinicalNote::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'doctor_id' => $doctor->id,
                'body' => 'Controllo semestrale. Rilevata carie occlusale su 16, buona igiene complessiva. Proposto piano di conservativa.',
                'handover_task_text' => 'Fissare seduta conservativa da 45 min tra 14 giorni e consegnare preventivo firmato.',
            ]);
        }

        if (AnamnesisSubmission::query()->where('clinic_id', $clinic->id)->where('patient_id', $patient1->id)->doesntExist()) {
            AnamnesisSubmission::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'answers' => [
                    'allergies' => 'Penicillina',
                    'medications' => 'Nessuno',
                    'anticoagulants' => false,
                    'bisphosphonates' => false,
                    'diabetes' => false,
                    'hypertension' => false,
                    'pregnancy' => false,
                    'smoker' => false,
                    'notes' => 'Leggera sensibilità al freddo arcata inferiore.',
                ],
                'signature_name' => 'Alessandro Moretti',
                'privacy_accepted' => true,
                'signed_at' => now()->subDays(12),
                'signed_ip' => '127.0.0.1',
                'source' => 'pre_visit_link',
            ]);
        }

        if (TreatmentPlan::query()->where('clinic_id', $clinic->id)->where('patient_id', $patient1->id)->doesntExist()) {
            $plan = TreatmentPlan::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'doctor_id' => $doctor->id,
                'title' => 'Piano Conservativa & Igiene 2026',
                'status' => 'in_progress',
                'accepted_at' => now()->subDays(10),
                'notes' => 'Approvato dal paziente con pagamento in 2 tranche.',
            ]);

            TreatmentPlanItem::query()->create([
                'clinic_id' => $clinic->id,
                'treatment_plan_id' => $plan->id,
                'service_id' => $srvHygiene->id,
                'performed_by' => $doctor->id,
                'tooth_fdi' => null,
                'title' => 'Igiene Orale Professionale',
                'price_cents' => 9500,
                'status' => 'completed',
                'completed_at' => now()->subDays(5),
            ]);
            TreatmentPlanItem::query()->create([
                'clinic_id' => $clinic->id,
                'treatment_plan_id' => $plan->id,
                'service_id' => $srvFirstVisit->id,
                'performed_by' => $doctor->id,
                'tooth_fdi' => '16',
                'title' => 'Otturazione Composita elemento 16',
                'price_cents' => 14000,
                'status' => 'accepted',
            ]);

            Payment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient1->id,
                'treatment_plan_id' => $plan->id,
                'amount_cents' => 9500,
                'method' => 'card',
                'is_traceable' => true,
                'sts_status' => 'ready',
                'reconciliation_status' => 'unreconciled',
                'paid_at' => now()->subDays(1),
                'receipt_reference' => 'RIC-2026-001',
                'notes' => 'Saldo seduta igiene (POS)',
                'recorded_by' => $owner->id,
            ]);

            Payment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient2->id,
                'amount_cents' => 25000,
                'method' => 'bank_transfer',
                'is_traceable' => true,
                'sts_status' => 'ready',
                'reconciliation_status' => 'unreconciled',
                'paid_at' => now()->subDays(1),
                'receipt_reference' => 'RIC-2026-002',
                'notes' => 'Acconto chirurgia orale (Bonifico SEPA)',
                'recorded_by' => $owner->id,
            ]);
        }

        // Chiamate Voice AI demo + metering + WhatsApp (Milestone 4)
        if (VoiceCall::query()->where('clinic_id', $clinic->id)->doesntExist()) {
            $call1 = VoiceCall::query()->create([
                'clinic_id' => $clinic->id,
                'provider' => 'retell',
                'external_call_id' => 'demo_retell_'.$clinic->id.'_1',
                'caller_phone' => $patient3->phone ?? '+393493334455',
                'patient_id' => $patient3->id,
                'direction' => 'inbound',
                'outcome' => 'booked',
                'triage_level' => 'urgent',
                'duration_seconds' => 112,
                'summary_ai' => 'Matteo Galli ha chiamato per dolore acuto molare superiore. Triage urgenza completato e slot prenotato oggi alle 15:00 con Dr.ssa Elena Rossi.',
                'transcript' => "AI (ElevenLabs IT): Benvenuto in {$clinic->name}, sono l'assistente virtuale. Questa chiamata potrà essere registrata secondo la normativa GDPR. Come posso aiutarla?\nPaziente: Buongiorno, ho un forte dolore a un molare da stamattina.\nAI: Mi dispiace molto, attivo subito la procedura urgenze. Ho uno slot disponibile oggi alle 15:00 con la Dr.ssa Elena Rossi. Glielo confermo e le mando il riepilogo su WhatsApp.",
                'started_at' => now()->subHours(2),
                'ended_at' => now()->subHours(2)->addSeconds(112),
            ]);

            VoiceUsageRecord::query()->create([
                'organization_id' => $clinic->organization_id,
                'clinic_id' => $clinic->id,
                'voice_call_id' => $call1->id,
                'billable_seconds' => 112,
                'billing_period' => now($clinic->timezone)->format('Y-m'),
            ]);

            $call2 = VoiceCall::query()->create([
                'clinic_id' => $clinic->id,
                'provider' => 'retell',
                'external_call_id' => 'demo_retell_'.$clinic->id.'_2',
                'caller_phone' => '+393409876543',
                'direction' => 'inbound',
                'outcome' => 'callback_required',
                'triage_level' => 'routine',
                'duration_seconds' => 54,
                'summary_ai' => 'Nuovo contatto chiede informazioni su finanziamento a tasso zero per implantologia completa. Richiesta richiamata segreteria.',
                'transcript' => "AI: Benvenuto in {$clinic->name}. Come posso aiutarla?\nChiamante: Vorrei sapere se fate pagamenti rateali per un impianto.\nAI: Certamente, inoltro subito una richiesta prioritaria alla nostra segreteria che la richiamerà oggi stesso.",
                'started_at' => now()->subMinutes(45),
                'ended_at' => now()->subMinutes(44),
            ]);

            VoiceUsageRecord::query()->create([
                'organization_id' => $clinic->organization_id,
                'clinic_id' => $clinic->id,
                'voice_call_id' => $call2->id,
                'billable_seconds' => 54,
                'billing_period' => now($clinic->timezone)->format('Y-m'),
            ]);

            PatientMessage::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient3->id,
                'channel' => 'whatsapp',
                'driver' => 'mock',
                'template' => 'booking_confirmation',
                'recipient' => $patient3->phone ?? '+393493334455',
                'body' => "Ciao Matteo, confermiamo la tua urgenza presso {$clinic->name} oggi alle 15:00 con Dr.ssa Elena Rossi. Compila anamnesi e privacy prima di arrivare.",
                'status' => 'sent',
                'external_id' => 'demo_wa_'.$clinic->id.'_1',
                'sent_at' => now()->subHours(2),
            ]);
        }

        // Magazzino Materiali & Fornitori demo (Milestone 7)
        if (Supplier::query()->where('clinic_id', $clinic->id)->doesntExist()) {
            $schein = Supplier::query()->create([
                'clinic_id' => $clinic->id,
                'name' => 'Henry Schein Krugg',
                'email' => 'ordini@henryschein.it',
                'phone' => '+39029880111',
                'lead_time_days' => 2,
                'is_active' => true,
            ]);
            $dentalTrey = Supplier::query()->create([
                'clinic_id' => $clinic->id,
                'name' => 'Dental Trey Italia',
                'email' => 'ordini@dentaltrey.it',
                'phone' => '+390543929111',
                'lead_time_days' => 3,
                'is_active' => true,
            ]);

            InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $schein->id,
                'sku' => 'AN-ART4-50',
                'name' => 'Anestetico Articaina 4% (box 50 tubofiale)',
                'category' => 'anesthetics',
                'unit' => 'box',
                'stock_quantity' => 2,
                'reorder_level' => 4,
                'reorder_quantity' => 6,
                'unit_cost_cents' => 3800,
                'lot_number' => 'LOT-26A19',
                'expires_at' => now()->addDays(20)->toDateString(),
                'storage_location' => 'Armadio Farmaci · Ripiano 1',
            ]);
            InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $schein->id,
                'sku' => 'CP-A2-4G',
                'name' => 'Composito Nanoibrido A2 (siringa 4g)',
                'category' => 'composites',
                'unit' => 'siringa',
                'stock_quantity' => 1,
                'reorder_level' => 3,
                'reorder_quantity' => 8,
                'unit_cost_cents' => 4200,
                'lot_number' => 'LOT-26C08',
                'expires_at' => now()->addMonths(10)->toDateString(),
                'storage_location' => 'Riunito 1 · Cassetto B',
            ]);
            InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $dentalTrey->id,
                'sku' => 'DPI-GNT-M',
                'name' => 'Guanti Nitrile Senza Polvere M (conf. 100)',
                'category' => 'sterilization',
                'unit' => 'scatola',
                'stock_quantity' => 14,
                'reorder_level' => 5,
                'reorder_quantity' => 20,
                'unit_cost_cents' => 850,
                'lot_number' => 'LOT-26G44',
                'expires_at' => now()->addYears(2)->toDateString(),
                'storage_location' => 'Magazzino Centrale',
            ]);
            InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $dentalTrey->id,
                'sku' => 'STR-BST-90',
                'name' => 'Buste Sterilizzazione Autoclave 90x260 (conf. 200)',
                'category' => 'sterilization',
                'unit' => 'conf',
                'stock_quantity' => 3,
                'reorder_level' => 4,
                'reorder_quantity' => 10,
                'unit_cost_cents' => 1650,
                'lot_number' => 'LOT-26S11',
                'expires_at' => now()->addYears(3)->toDateString(),
                'storage_location' => 'Sala Sterilizzazione',
            ]);
            InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $schein->id,
                'sku' => 'IMP-TI-4010',
                'name' => 'Impianto Titanio 4.0×10mm Sterile',
                'category' => 'implants',
                'unit' => 'pz',
                'stock_quantity' => 4,
                'reorder_level' => 2,
                'reorder_quantity' => 5,
                'unit_cost_cents' => 14500,
                'lot_number' => 'LOT-TI-908',
                'expires_at' => now()->addYears(4)->toDateString(),
                'storage_location' => 'Sala Chirurgia · Riunito 2',
            ]);
        }

        // Vetrina B2B Novità & Partner Dentali (Milestone 8)
        if (PartnerCampaign::query()->doesntExist()) {
            PartnerCampaign::query()->create([
                'company_name' => 'Straumann Italia',
                'contact_name' => 'Matteo Riva',
                'contact_email' => 'partner@straumann-demo.it',
                'contact_phone' => '+39 02 3932831',
                'vat_number' => 'IT03112233445',
                'title' => 'Impianto BLX Roxolid SLActive · Starter Kit Chirurgico 2026',
                'tagline' => 'Stabilità primaria immediata in ogni classe ossea · Promo -20% per gli studi QuantumClinik',
                'description' => 'Sistema implantare ad alta resistenza in lega Roxolid con superficie idrofila SLActive per ridurre i tempi di osteointegrazione da 6-8 settimane a 3-4 settimane. Include cassetta chirurgica compatta e supporto clinico dedicato in studio.',
                'category' => 'implantologia',
                'placement_tier' => PartnerCampaign::TIER_HERO,
                'status' => PartnerCampaign::STATUS_APPROVED,
                'badge_label' => 'Novità Chirurgia 2026',
                'promo_code' => 'QC-STRAU20',
                'cta_label' => 'Richiedi Demo / Kit Prova',
                'cta_url' => 'https://example.it/straumann-blx-2026',
                'product_sku' => 'STR-BLX-KIT26',
                'indicative_price_cents' => 89000,
                'accent_color' => 'teal',
                'starts_at' => now()->subDays(5)->toDateString(),
                'ends_at' => now()->addDays(45)->toDateString(),
                'monthly_fee_eur' => 490,
                'target_audience' => 'all',
                'payment_method' => PartnerCampaign::PAYMENT_METHOD_STRIPE,
                'payment_status' => PartnerCampaign::PAYMENT_STATUS_PAID,
                'paid_amount_cents' => 49000,
                'payment_reference' => 'pi_qc_adv_strau2026',
                'paid_at' => now()->subDays(5),
                'impressions_count' => 128,
                'clicks_count' => 19,
                'leads_count' => 4,
                'reviewed_by_user_id' => $owner->id,
                'reviewed_at' => now()->subDays(5),
            ]);

            PartnerCampaign::query()->create([
                'company_name' => 'Ivoclar Vivadent Italia',
                'contact_name' => 'Chiara Ferri',
                'contact_email' => 'commerciale@ivoclar-demo.it',
                'contact_phone' => '+39 0471 066800',
                'vat_number' => 'IT00887766554',
                'title' => 'Tetric Plus Universal & Flow · Set 4 Siringhe Camaleontiche',
                'tagline' => '4 masse universali coprono l’intera scala VITA A1-D4 con polimerizzazione in 3 secondi',
                'description' => 'Nuovo composito nano-ibrido universale ad effetto camaleonte per restauri anteriori e posteriori fino a 4 mm di spessore. Semplifica il magazzino riducendo il numero di masse da tenere a scorta.',
                'category' => 'conservativa',
                'placement_tier' => PartnerCampaign::TIER_FEATURED,
                'status' => PartnerCampaign::STATUS_APPROVED,
                'badge_label' => 'In Evidenza · Promo -15%',
                'promo_code' => 'QC-IVOC15',
                'cta_label' => 'Richiedi Campione',
                'cta_url' => 'https://example.it/ivoclar-tetric-plus',
                'product_sku' => 'IVO-TETRIC-4',
                'indicative_price_cents' => 18500,
                'accent_color' => 'amber',
                'starts_at' => now()->subDays(3)->toDateString(),
                'ends_at' => now()->addDays(30)->toDateString(),
                'monthly_fee_eur' => 240,
                'target_audience' => 'all',
                'payment_method' => PartnerCampaign::PAYMENT_METHOD_STRIPE,
                'payment_status' => PartnerCampaign::PAYMENT_STATUS_PAID,
                'paid_amount_cents' => 24000,
                'payment_reference' => 'pi_qc_adv_ivoc2026',
                'paid_at' => now()->subDays(3),
                'impressions_count' => 94,
                'clicks_count' => 14,
                'leads_count' => 3,
                'reviewed_by_user_id' => $owner->id,
                'reviewed_at' => now()->subDays(3),
            ]);

            PartnerCampaign::query()->create([
                'company_name' => 'Medit Digital Dental Italia',
                'contact_name' => 'Lorenzo Gallo',
                'contact_email' => 'demo@medit-demo.it',
                'contact_phone' => '+39 02 9988776',
                'title' => 'Scanner Intraorale i900 Wireless · Prova Gratuita 7 Giorni',
                'tagline' => '165 grammi, interfaccia touch senza pulsanti e zero canone software annuale',
                'description' => 'Scansione full-arch ad alta precisione con riconoscimento AI di tessuti molli e margini protesici. Esportazione STL/PLY diretta per laboratorio odontotecnico e allineatori.',
                'category' => 'digitale_cadcam',
                'placement_tier' => PartnerCampaign::TIER_FEATURED,
                'status' => PartnerCampaign::STATUS_APPROVED,
                'badge_label' => 'Demo Gratuita in Studio',
                'promo_code' => 'QC-SCAN26',
                'cta_label' => 'Prenota Demo in Studio',
                'product_sku' => 'MED-I900-WL',
                'indicative_price_cents' => 1490000,
                'accent_color' => 'sky',
                'starts_at' => now()->subDays(2)->toDateString(),
                'ends_at' => now()->addDays(60)->toDateString(),
                'monthly_fee_eur' => 240,
                'target_audience' => 'all',
                'payment_method' => PartnerCampaign::PAYMENT_METHOD_BANK_TRANSFER,
                'payment_status' => PartnerCampaign::PAYMENT_STATUS_PAID,
                'paid_amount_cents' => 24000,
                'payment_reference' => 'ADV-QC-20261216-MED9',
                'paid_at' => now()->subDays(2),
                'impressions_count' => 76,
                'clicks_count' => 11,
                'leads_count' => 2,
                'reviewed_by_user_id' => $owner->id,
                'reviewed_at' => now()->subDays(2),
            ]);

            PartnerCampaign::query()->create([
                'company_name' => 'Euronda Pro System',
                'contact_name' => 'Sara Bellini',
                'contact_email' => 'info@euronda-demo.it',
                'title' => 'Autoclave E10 Classe B · Tracciabilità Lotti & Wi-Fi Integrato',
                'tagline' => 'Ciclo rapido 24 minuti con archiviazione digitale automatica dei cicli di sterilizzazione',
                'description' => 'Autoclave di classe B con pompa del vuoto potenziata, sensore di conducibilità integrato e stampa etichette barcode/QR per tracciare ogni strumento fino alla cartella clinica.',
                'category' => 'sterilizzazione',
                'placement_tier' => PartnerCampaign::TIER_STANDARD,
                'status' => PartnerCampaign::STATUS_APPROVED,
                'badge_label' => 'Sterilizzazione 4.0',
                'cta_label' => 'Richiedi Preventivo',
                'product_sku' => 'EUR-E10-24L',
                'indicative_price_cents' => 425000,
                'accent_color' => 'indigo',
                'starts_at' => now()->subDays(1)->toDateString(),
                'ends_at' => now()->addDays(60)->toDateString(),
                'monthly_fee_eur' => 99,
                'target_audience' => 'all',
                'payment_method' => PartnerCampaign::PAYMENT_METHOD_STRIPE,
                'payment_status' => PartnerCampaign::PAYMENT_STATUS_PAID,
                'paid_amount_cents' => 9900,
                'payment_reference' => 'pi_qc_adv_eur2026',
                'paid_at' => now()->subDays(1),
                'impressions_count' => 41,
                'clicks_count' => 5,
                'leads_count' => 1,
                'reviewed_by_user_id' => $owner->id,
                'reviewed_at' => now()->subDays(1),
            ]);

            PartnerCampaign::query()->create([
                'company_name' => 'Geistlich Biomaterials Italia',
                'contact_name' => 'Dr.ssa Elena Martini',
                'contact_email' => 'academy@geistlich-demo.it',
                'contact_phone' => '+39 0445 370890',
                'vat_number' => 'IT02445566778',
                'title' => 'Corso ECM 12 Crediti · Rigenerazione Ossea Guidata (GBR) Live Surgery',
                'tagline' => 'Milano · 2 giornate hands-on su modello animale + convenzione -25% iscritti QuantumClinik',
                'description' => 'Corso teorico-pratico accreditato Agenas (12 crediti ECM per odontoiatri) dedicato alla gestione dei tessuti duri e molli con biomateriali Bio-Oss e Bio-Gide.',
                'category' => 'corsi_ecm',
                'placement_tier' => PartnerCampaign::TIER_FEATURED,
                'status' => PartnerCampaign::STATUS_PENDING_REVIEW,
                'badge_label' => 'Corso ECM · 12 Crediti',
                'promo_code' => 'QC-GBR25',
                'cta_label' => 'Richiedi Programma ECM',
                'indicative_price_cents' => 39000,
                'accent_color' => 'teal',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addDays(40)->toDateString(),
                'monthly_fee_eur' => 240,
                'target_audience' => 'all',
                'payment_method' => PartnerCampaign::PAYMENT_METHOD_BANK_TRANSFER,
                'payment_status' => PartnerCampaign::PAYMENT_STATUS_AWAITING_BANK,
                'paid_amount_cents' => 0,
                'payment_reference' => 'ADV-QC-20261218-GEIS',
            ]);
        }
    }
}
