<?php

namespace App\Http\Controllers\Clinical;

use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\PatientAttachment;
use App\Domain\Clinical\Models\PatientMedicalAlert;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicalRecordController extends Controller
{
    public function storeAlert(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'severity' => ['required', 'in:critical,warning'],
            'category' => ['required', 'in:allergy,medication,pathology,pregnancy'],
            'label' => ['required', 'string', 'max:160'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $alert = PatientMedicalAlert::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'severity' => (string) $validated['severity'],
            'category' => (string) $validated['category'],
            'label' => (string) $validated['label'],
            'details' => $validated['details'] ?? null,
            'is_active' => true,
            'created_by' => $actor->id,
        ]);

        $auditLogger->record('medical_alert_created', $alert, ['patient_id' => $patient->id], $actor, $clinic->id, $request);

        return back();
    }

    public function toggleAlert(PatientMedicalAlert $alert): RedirectResponse
    {
        $alert->forceFill(['is_active' => ! $alert->is_active])->save();

        return back();
    }

    public function storeOdontogramEntry(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'tooth_fdi' => ['required', 'regex:/^[1-8][1-8]$/'],
            'surface' => ['required', 'in:whole,O,M,D,V,L,root'],
            'condition' => ['required', 'in:healthy,caries,filling,crown,implant,missing,endodontics,planned'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $entry = OdontogramEntry::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'tooth_fdi' => (string) $validated['tooth_fdi'],
            'surface' => (string) $validated['surface'],
            'condition' => (string) $validated['condition'],
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $actor->id,
            'recorded_at' => now(),
        ]);

        $auditLogger->record('odontogram_updated', $entry, [
            'patient_id' => $patient->id,
            'tooth_fdi' => $entry->tooth_fdi,
            'condition' => $entry->condition,
        ], $actor, $clinic->id, $request);

        return back();
    }

    public function storeClinicalNote(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'handover_task_text' => ['nullable', 'string', 'max:500'],
            'appointment_id' => ['nullable', 'integer'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $note = ClinicalNote::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => isset($validated['appointment_id']) ? (int) $validated['appointment_id'] : null,
            'doctor_id' => $actor->id,
            'body' => (string) $validated['body'],
            'handover_task_text' => $validated['handover_task_text'] ?? null,
        ]);

        $auditLogger->record('clinical_note_created', $note, ['patient_id' => $patient->id], $actor, $clinic->id, $request);

        return back();
    }

    public function completeHandover(ClinicalNote $clinicalNote): RedirectResponse
    {
        $clinicalNote->forceFill(['handover_completed_at' => now()])->save();

        return back();
    }

    public function storeTreatmentPlan(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'status' => ['required', 'in:proposed,accepted,in_progress,completed'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $plan = TreatmentPlan::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $actor->id,
            'title' => (string) $validated['title'],
            'status' => (string) $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'accepted_at' => $validated['status'] !== 'proposed' ? now() : null,
        ]);

        $auditLogger->record('treatment_plan_created', $plan, ['patient_id' => $patient->id], $actor, $clinic->id, $request);

        return back();
    }

    public function storeTreatmentPlanItem(
        Request $request,
        TreatmentPlan $treatmentPlan,
        ClinicContext $clinicContext,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'service_id' => ['nullable', 'integer'],
            'tooth_fdi' => ['nullable', 'regex:/^[1-8][1-8]$/'],
            'title' => ['required', 'string', 'max:180'],
            'price_eur' => ['required', 'numeric', 'min:0', 'max:50000'],
        ]);

        TreatmentPlanItem::query()->create([
            'clinic_id' => $clinic->id,
            'treatment_plan_id' => $treatmentPlan->id,
            'service_id' => isset($validated['service_id']) ? (int) $validated['service_id'] : null,
            'tooth_fdi' => $validated['tooth_fdi'] ?? null,
            'title' => (string) $validated['title'],
            'price_cents' => (int) round(((float) $validated['price_eur']) * 100),
            'status' => 'proposed',
        ]);

        return back();
    }

    public function updateTreatmentPlanItemStatus(
        Request $request,
        TreatmentPlanItem $item,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'in:proposed,accepted,in_progress,completed,cancelled'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $newStatus = (string) $validated['status'];

        $item->forceFill([
            'status' => $newStatus,
            'performed_by' => $newStatus === 'completed' ? $actor->id : $item->performed_by,
            'completed_at' => $newStatus === 'completed' ? now() : $item->completed_at,
        ])->save();

        return back();
    }

    public function storePayment(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'treatment_plan_id' => ['nullable', 'integer'],
            'amount_eur' => ['required', 'numeric', 'min:0.5', 'max:100000'],
            'method' => ['required', 'in:card,cash,bank_transfer,financing'],
            'receipt_reference' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $method = (string) $validated['method'];
        $isTraceable = Payment::isMethodTraceable($method);
        $stsStatus = match (true) {
            ! $isTraceable => 'non_deductible',
            $patient->sts_opposition => 'opted_out',
            default => 'ready',
        };

        $payment = Payment::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => isset($validated['treatment_plan_id']) ? (int) $validated['treatment_plan_id'] : null,
            'amount_cents' => (int) round(((float) $validated['amount_eur']) * 100),
            'method' => $method,
            'is_traceable' => $isTraceable,
            'sts_status' => $stsStatus,
            'reconciliation_status' => 'unreconciled',
            'paid_at' => now(),
            'receipt_reference' => $validated['receipt_reference'] ?? ('RIC-'.now()->format('Y').'-'.strtoupper(substr(uniqid(), -5))),
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $actor->id,
        ]);

        $auditLogger->record('payment_recorded', $payment, [
            'patient_id' => $patient->id,
            'amount_cents' => $payment->amount_cents,
        ], $actor, $clinic->id, $request);

        return back();
    }

    public function storeAttachment(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'category' => ['required', 'in:rx,intraoral_photo,consent_pdf,other'],
            'title' => ['required', 'string', 'max:180'],
            'file' => ['required', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        /** @var User $actor */
        $actor = $request->user();

        $disk = (string) config('filesystems.default', 'local');
        $path = $file->store("clinics/{$clinic->id}/patients/{$patient->id}", $disk);

        if ($path === false) {
            abort(500, 'Errore durante il salvataggio del file.');
        }

        $attachment = PatientAttachment::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'category' => (string) $validated['category'],
            'title' => (string) $validated['title'],
            'disk' => $disk,
            'storage_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => (int) ($file->getSize() ?: 0),
            'uploaded_by' => $actor->id,
        ]);

        $auditLogger->record('attachment_uploaded', $attachment, [
            'patient_id' => $patient->id,
            'category' => $attachment->category,
        ], $actor, $clinic->id, $request);

        return back();
    }

    public function downloadAttachment(
        Request $request,
        PatientAttachment $attachment,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): StreamedResponse {
        $clinic = $clinicContext->require();
        /** @var User $actor */
        $actor = $request->user();

        $auditLogger->record('attachment_downloaded', $attachment, [
            'patient_id' => $attachment->patient_id,
            'title' => $attachment->title,
        ], $actor, $clinic->id, $request);

        return Storage::disk($attachment->disk)->response($attachment->storage_path, $attachment->title);
    }

    public function enablePortalAccess(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        $patient->forceFill([
            'portal_password' => (string) $validated['password'],
            'portal_enabled' => true,
        ])->save();

        /** @var User $actor */
        $actor = $request->user();
        $auditLogger->record(
            action: 'patient_portal_enabled',
            auditable: $patient,
            metadata: ['patient_id' => $patient->id],
            user: $actor,
            clinicId: $clinicContext->require()->id,
            request: $request,
        );

        return back();
    }
}
