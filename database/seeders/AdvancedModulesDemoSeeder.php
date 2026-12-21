<?php

namespace Database\Seeders;

use App\Domain\Clinical\Models\ClinicalMediaItem;
use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\ImplantLotRecord;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Prescription;
use App\Domain\Clinical\Models\SterilizationCycle;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Growth\Models\Installment;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Growth\Models\RecallEntry;
use App\Domain\Growth\Models\ReviewRequest;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Tenancy\Models\Clinic;
use App\Http\Controllers\Clinical\ClinicalComplianceController;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AdvancedModulesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $studio = Clinic::query()->where('facility_type', 'dental_clinic')->orderBy('id')->first();
        if (! $studio instanceof Clinic) {
            return;
        }

        $lab = Clinic::query()->where('facility_type', 'dental_lab')->orderBy('id')->first();
        $doctor = User::query()->where('email', 'dottore@quantumclinik.test')->first() ?? User::query()->first();

        $patients = Patient::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $studio->id)
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($patients->isEmpty()) {
            return;
        }

        /** @var Patient $firstPatient */
        $firstPatient = $patients[0];
        /** @var Patient $secondPatient */
        $secondPatient = $patients[1] ?? $firstPatient;

        // 1. Ponte Studio <-> Laboratorio Odontotecnico
        if (LabOrder::query()->where('clinic_id', $studio->id)->count() === 0) {
            LabOrder::query()->create([
                'clinic_id' => $studio->id,
                'lab_clinic_id' => $lab?->id,
                'lab_name' => $lab !== null ? $lab->name : 'Istituto Odontotecnico Milano CAD/CAM',
                'patient_id' => $firstPatient->id,
                'doctor_id' => $doctor?->id,
                'order_code' => 'LAB-2026-0001',
                'work_type' => 'Corona Zirconia Multilayer CAD/CAM',
                'teeth_fdi' => '14',
                'shade_vita' => 'A2',
                'material' => 'Zirconia Multilayer 1200 MPa CE',
                'status' => 'ceramic',
                'try_in_date' => now()->addDays(4)->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'price_cents' => 32000,
                'notes' => 'Chiusura marginale a spalla arrotondata, leggera traslucenza incisale.',
                'mdr_udi_lot' => 'MDR-IT-2026-ZIR412',
                'mdr_conformity_issued_at' => now()->subHours(6),
            ]);

            LabOrder::query()->create([
                'clinic_id' => $studio->id,
                'lab_clinic_id' => $lab?->id,
                'lab_name' => $lab !== null ? $lab->name : 'Istituto Odontotecnico Milano CAD/CAM',
                'patient_id' => $secondPatient->id,
                'doctor_id' => $doctor?->id,
                'order_code' => 'LAB-2026-0002',
                'work_type' => 'Bite Notturno Bruxismo Termostampato',
                'teeth_fdi' => 'Arcata Superiore',
                'shade_vita' => 'Trasparente',
                'material' => 'Resina Biocompatibile Classe IIa',
                'status' => 'cad_cam',
                'due_date' => now()->addDays(5)->toDateString(),
                'price_cents' => 16500,
                'notes' => 'Spessore occlusale 2.0 mm, impronta digitale STL.',
            ]);
        }

        // 2. Cicli Autoclave & Lotti Impianti
        if (SterilizationCycle::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            $cycle = SterilizationCycle::query()->create([
                'clinic_id' => $studio->id,
                'autoclave_name' => 'Euronda E10 Classe B',
                'cycle_number' => 'C-101',
                'program_name' => 'Ciclo B 134°C Prioni / Imbustato',
                'temperature_c' => 134.2,
                'pressure_bar' => 2.12,
                'duration_minutes' => 45,
                'chemical_indicator_passed' => true,
                'biological_test_passed' => true,
                'barcode_label' => 'AUT-20261220-B101',
                'performed_by' => $doctor?->id,
                'executed_at' => now()->subHours(3),
            ]);

            ImplantLotRecord::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'doctor_id' => $doctor?->id,
                'sterilization_cycle_id' => $cycle->id,
                'brand' => 'Straumann',
                'model' => 'BLX Roxolid SLActive Ø4.0 x 10mm',
                'lot_number' => 'LOT-STR-2026-771',
                'udi_code' => '(01)07613327001928(10)771',
                'tooth_fdi' => '46',
                'expiry_date' => now()->addYears(3)->toDateString(),
                'implanted_at' => now()->subDays(2),
            ]);
        }

        // 3. Consensi Informati Digitali & Ricette
        if (DigitalConsent::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            $templates = ClinicalComplianceController::consentTemplates();
            DigitalConsent::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'consent_type' => $templates[0]['key'],
                'title' => $templates[0]['title'],
                'body_text' => $templates[0]['body'],
                'status' => 'pending',
                'created_by' => $doctor?->id,
            ]);

            $signedBody = $templates[4]['body'];
            DigitalConsent::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $secondPatient->id,
                'consent_type' => $templates[4]['key'],
                'title' => $templates[4]['title'],
                'body_text' => $signedBody,
                'status' => 'signed',
                'signer_name' => $secondPatient->full_name,
                'signature_data' => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="240" height="70"><path d="M18 46 Q 45 14, 72 42 T 136 36 T 210 38" fill="none" stroke="#0f172a" stroke-width="3" stroke-linecap="round"/></svg>'),
                'signed_at' => now()->subDays(1),
                'signed_ip' => '127.0.0.1',
                'document_hash' => hash('sha256', $studio->id.'|'.$secondPatient->id.'|'.$signedBody),
                'created_by' => $doctor?->id,
            ]);
        }

        if (Prescription::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            $rxTpl = ClinicalComplianceController::prescriptionTemplates()[0];
            Prescription::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'doctor_id' => $doctor?->id,
                'template_key' => $rxTpl['key'],
                'title' => $rxTpl['title'],
                'medications' => $rxTpl['medications'],
                'post_op_instructions' => $rxTpl['instructions'],
                'issued_at' => now()->subHours(4),
            ]);
        }

        // 4. Recall, Rateizzazione & Recensioni Google
        if (InstallmentPlan::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            $treatmentPlan = TreatmentPlan::query()->withoutGlobalScope('clinic')->where('patient_id', $firstPatient->id)->first();
            $plan = InstallmentPlan::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'treatment_plan_id' => $treatmentPlan?->id,
                'title' => 'Piano Rateale Implantologia & Corona Zirconia',
                'total_cents' => 180000,
                'deposit_cents' => 30000,
                'installments_count' => 5,
                'provider' => 'studio_internal',
                'status' => 'active',
            ]);

            for ($i = 1; $i <= 5; $i++) {
                Installment::query()->create([
                    'clinic_id' => $studio->id,
                    'installment_plan_id' => $plan->id,
                    'number' => $i,
                    'amount_cents' => 30000,
                    'due_date' => now()->addMonths($i - 1)->toDateString(),
                    'status' => $i === 1 ? 'paid' : 'pending',
                    'paid_at' => $i === 1 ? now()->subDays(5) : null,
                ]);
            }
        }

        if (RecallEntry::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            RecallEntry::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $secondPatient->id,
                'reason' => 'hygiene_6m',
                'channel' => 'whatsapp',
                'status' => 'pending',
                'message_preview' => "Ciao {$secondPatient->first_name}, sono passati 6 mesi dall'ultima seduta di igiene presso {$studio->name}! Prenota in 10 secondi dal tuo Portale Paziente.",
            ]);
        }

        if (ReviewRequest::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            ReviewRequest::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'status' => 'rated_positive',
                'rating' => 5,
                'feedback_comment' => 'Studio modernissimo, dottore chiarissimo nella spiegazione e zero dolore!',
                'redirected_to_google' => true,
                'sent_at' => now()->subDays(2),
                'responded_at' => now()->subDays(1),
            ]);

            ReviewRequest::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $secondPatient->id,
                'status' => 'sent',
                'sent_at' => now()->subHours(2),
            ]);
        }

        // 5. Demo Foto Prima/Dopo & Panoramica OPT annotabile nella Cartella Paziente
        if (ClinicalMediaItem::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            $beforePath = "clinics/{$studio->id}/patients/{$firstPatient->id}/clinical-media/before_smile.svg";
            $afterPath = "clinics/{$studio->id}/patients/{$firstPatient->id}/clinical-media/after_smile.svg";
            $rxPath = "clinics/{$studio->id}/patients/{$firstPatient->id}/clinical-media/opt_panoramica.svg";

            Storage::disk('local')->put($beforePath, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400"><defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#3f2b27"/><stop offset="100%" stop-color="#221715"/></linearGradient></defs><rect width="640" height="400" fill="url(#bg)"/><ellipse cx="320" cy="200" rx="230" ry="105" fill="#7c3a3a" opacity="0.7"/><g fill="#e4d6a7" stroke="#b5a36f" stroke-width="3"><rect x="145" y="145" width="44" height="62" rx="12"/><rect x="195" y="140" width="52" height="68" rx="14"/><rect x="253" y="136" width="62" height="76" rx="16"/><rect x="323" y="136" width="62" height="76" rx="16"/><rect x="391" y="140" width="52" height="68" rx="14"/><rect x="449" y="145" width="44" height="62" rx="12"/></g><text x="320" y="345" text-anchor="middle" fill="#fde68a" font-family="sans-serif" font-size="18" font-weight="600">Colore iniziale Scala Vita A3.5 — Prima dello Sbiancamento</text></svg>');
            Storage::disk('local')->put($afterPath, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400"><defs><linearGradient id="bg2" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1d363b"/><stop offset="100%" stop-color="#0f2125"/></linearGradient></defs><rect width="640" height="400" fill="url(#bg2)"/><ellipse cx="320" cy="200" rx="230" ry="105" fill="#9f4d52" opacity="0.72"/><g fill="#f8fafc" stroke="#cbd5e1" stroke-width="2.5"><rect x="145" y="145" width="44" height="62" rx="12"/><rect x="195" y="140" width="52" height="68" rx="14"/><rect x="253" y="136" width="62" height="76" rx="16"/><rect x="323" y="136" width="62" height="76" rx="16"/><rect x="391" y="140" width="52" height="68" rx="14"/><rect x="449" y="145" width="44" height="62" rx="12"/></g><text x="320" y="345" text-anchor="middle" fill="#99f6e4" font-family="sans-serif" font-size="18" font-weight="600">Risultato Finale Scala Vita B1 — Post Sbiancamento LED</text></svg>');
            Storage::disk('local')->put($rxPath, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400"><rect width="640" height="400" fill="#090d11"/><path d="M90 190 Q320 110 550 190" fill="none" stroke="#334155" stroke-width="58" stroke-linecap="round" opacity="0.35"/><path d="M90 235 Q320 300 550 235" fill="none" stroke="#334155" stroke-width="58" stroke-linecap="round" opacity="0.35"/><g fill="#cbd5e1" opacity="0.82"><rect x="150" y="145" width="26" height="52" rx="9"/><rect x="184" y="140" width="28" height="58" rx="10"/><rect x="220" y="136" width="30" height="62" rx="10"/><rect x="258" y="134" width="32" height="66" rx="11"/><rect x="298" y="134" width="32" height="66" rx="11"/><rect x="338" y="134" width="32" height="66" rx="11"/><rect x="378" y="136" width="30" height="62" rx="10"/><rect x="416" y="140" width="28" height="58" rx="10"/><rect x="452" y="145" width="26" height="52" rx="9"/><rect x="165" y="218" width="28" height="56" rx="9"/><rect x="202" y="222" width="28" height="56" rx="9"/><rect x="238" y="224" width="30" height="56" rx="9"/><rect x="276" y="224" width="30" height="56" rx="9"/><rect x="314" y="224" width="30" height="56" rx="9"/><rect x="352" y="224" width="30" height="56" rx="9"/><rect x="390" y="222" width="28" height="56" rx="9"/><rect x="428" y="218" width="28" height="56" rx="9"/></g><text x="24" y="34" fill="#94a3b8" font-family="monospace" font-size="13">OPT DIGITALE · QUANTUMCLINIK DICOM PREVIEW · R ← → L</text></svg>');

            ClinicalMediaItem::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'uploaded_by' => $doctor?->id,
                'media_type' => 'before_photo',
                'pair_label' => 'Sbiancamento LED & Faccette',
                'title' => 'Sorriso Iniziale (A3.5)',
                'file_path' => $beforePath,
                'mime_type' => 'image/svg+xml',
                'annotations' => [],
                'taken_at' => now()->subDays(14)->toDateString(),
            ]);

            ClinicalMediaItem::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'uploaded_by' => $doctor?->id,
                'media_type' => 'after_photo',
                'pair_label' => 'Sbiancamento LED & Faccette',
                'title' => 'Sorriso Finale (B1)',
                'file_path' => $afterPath,
                'mime_type' => 'image/svg+xml',
                'annotations' => [],
                'taken_at' => now()->toDateString(),
            ]);

            ClinicalMediaItem::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $firstPatient->id,
                'uploaded_by' => $doctor?->id,
                'media_type' => 'radiograph',
                'pair_label' => 'OPT Diagnostica',
                'title' => 'Panoramica OPT Completa',
                'file_path' => $rxPath,
                'mime_type' => 'image/svg+xml',
                'annotations' => [
                    ['id' => 'demo-1', 'x' => 30.5, 'y' => 42.0, 'label' => 'Dente 14 — Corona Zirconia', 'color' => '#14b8a6'],
                    ['id' => 'demo-2', 'x' => 68.0, 'y' => 62.5, 'label' => 'Dente 46 — Impianto BLX OK', 'color' => '#14b8a6'],
                ],
                'taken_at' => now()->subDays(2)->toDateString(),
            ]);
        }
    }
}
