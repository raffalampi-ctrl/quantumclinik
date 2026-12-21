<?php

namespace App\Http\Controllers\Clinical;

use App\Domain\Clinical\Models\AnamnesisSubmission;
use App\Domain\Clinical\Models\ClinicalMediaItem;
use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\PatientAttachment;
use App\Domain\Clinical\Models\PatientMedicalAlert;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientController extends Controller
{
    public function index(Request $request, ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $search = trim($request->string('q')->toString());

        $patients = Patient::query()
            ->with([
                'activeMedicalAlerts:id,patient_id,severity,category,label',
                'preferredDoctor:id,name',
            ])
            ->withCount(['appointments', 'treatmentPlans'])
            ->when($search !== '', static function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(static function ($nested) use ($like): void {
                    $nested->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('fiscal_code', 'like', $like);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(100)
            ->get()
            ->map(static fn (Patient $patient): array => [
                'id' => $patient->id,
                'full_name' => $patient->full_name,
                'photo_url' => $patient->photoUrl(),
                'has_id_document' => $patient->id_document_path !== null && $patient->id_document_path !== '',
                'birth_date' => $patient->birth_date?->format('Y-m-d'),
                'fiscal_code' => $patient->fiscal_code,
                'phone' => $patient->phone,
                'email' => $patient->email,
                'preferred_doctor_name' => $patient->preferredDoctor !== null ? $patient->preferredDoctor->name : null,
                'privacy_accepted' => $patient->privacy_accepted_at !== null,
                'no_show_count' => $patient->no_show_count,
                'appointments_count' => $patient->appointments_count,
                'treatment_plans_count' => $patient->treatment_plans_count,
                'alerts' => $patient->activeMedicalAlerts->map(static fn (PatientMedicalAlert $a): array => [
                    'id' => $a->id,
                    'severity' => $a->severity,
                    'category' => $a->category,
                    'label' => $a->label,
                ])->values()->all(),
            ])
            ->values();

        $doctors = ClinicMembership::query()
            ->with('user:id,name')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'doctor', 'hygienist'])
            ->get()
            ->map(static fn (ClinicMembership $member): array => [
                'id' => $member->user_id,
                'name' => $member->user->name,
            ])
            ->values();

        return Inertia::render('clinical/patients-index', [
            'patients' => $patients,
            'doctors' => $doctors,
            'search' => $search,
        ]);
    }

    public function store(
        Request $request,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date'],
            'fiscal_code' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'preferred_doctor_id' => ['nullable', 'integer'],
            'billing_sdi_pec' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'id_document' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:6144'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $photoFile = $request->file('photo');
        $photoPath = $photoFile instanceof UploadedFile
            ? $photoFile->store("patients/{$clinic->id}/photos", 'local')
            : null;

        $documentFile = $request->file('id_document');
        $idDocumentPath = $documentFile instanceof UploadedFile
            ? $documentFile->store("patients/{$clinic->id}/documents", 'local')
            : null;

        $patient = Patient::query()->create([
            'clinic_id' => $clinic->id,
            'first_name' => (string) $validated['first_name'],
            'last_name' => (string) $validated['last_name'],
            'photo_path' => is_string($photoPath) ? $photoPath : null,
            'id_document_path' => is_string($idDocumentPath) ? $idDocumentPath : null,
            'birth_date' => $validated['birth_date'] ?? null,
            'fiscal_code' => isset($validated['fiscal_code']) ? strtoupper((string) $validated['fiscal_code']) : null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'preferred_doctor_id' => isset($validated['preferred_doctor_id']) ? (int) $validated['preferred_doctor_id'] : null,
            'billing_sdi_pec' => $validated['billing_sdi_pec'] ?? null,
        ]);

        $auditLogger->record(
            action: 'patient_created',
            auditable: $patient,
            metadata: [
                'patient_name' => $patient->full_name,
                'has_photo' => $patient->photo_path !== null,
                'has_id_document' => $patient->id_document_path !== null,
            ],
            user: $actor,
            clinicId: $clinic->id,
            request: $request,
        );

        return redirect()->route('clinical.patients.show', $patient);
    }

    public function show(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): Response {
        $clinic = $clinicContext->require();
        abort_unless($patient->clinic_id === $clinic->id, 404);

        /** @var User $actor */
        $actor = $request->user();

        $auditLogger->record(
            action: 'viewed_patient_chart',
            auditable: $patient,
            metadata: ['patient_id' => $patient->id],
            user: $actor,
            clinicId: $clinic->id,
            request: $request,
        );

        $patient->load([
            'preferredDoctor:id,name',
            'medicalAlerts' => static fn ($q) => $q->latest('id'),
            'anamnesisSubmissions' => static fn ($q) => $q->latest('signed_at')->limit(10),
            'odontogramEntries' => static fn ($q) => $q->with('recorder:id,name')->latest('recorded_at')->latest('id'),
            'clinicalNotes' => static fn ($q) => $q->with('doctor:id,name')->latest('created_at')->limit(50),
            'treatmentPlans' => static fn ($q) => $q->with(['doctor:id,name', 'items.performer:id,name'])->latest('created_at'),
            'payments' => static fn ($q) => $q->latest('paid_at')->limit(50),
            'attachments' => static fn ($q) => $q->with('uploader:id,name')->latest('created_at'),
            'appointments' => static fn ($q) => $q->with(['doctor:id,name', 'service:id,name'])->latest('starts_at')->limit(10),
        ]);

        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'default_price_cents']);

        $checkInUrl = URL::temporarySignedRoute(
            'patient.checkin.show',
            now()->addDays(7),
            ['patient' => $patient->id],
        );

        $totalPlannedCents = $patient->treatmentPlans->sum(
            static fn (TreatmentPlan $plan): int => (int) $plan->items
                ->where('status', '!=', 'cancelled')
                ->sum('price_cents'),
        );
        $totalPaidCents = (int) $patient->payments->sum('amount_cents');

        return Inertia::render('clinical/patient-chart', [
            'patient' => [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'full_name' => $patient->full_name,
                'photo_url' => $patient->photoUrl(),
                'id_document_url' => $patient->idDocumentUrl(),
                'id_document_is_pdf' => $patient->idDocumentIsPdf(),
                'birth_date' => $patient->birth_date?->format('Y-m-d'),
                'fiscal_code' => $patient->fiscal_code,
                'phone' => $patient->phone,
                'email' => $patient->email,
                'address' => $patient->address,
                'billing_sdi_pec' => $patient->billing_sdi_pec,
                'preferred_doctor_name' => $patient->preferredDoctor !== null ? $patient->preferredDoctor->name : null,
                'privacy_accepted_at' => $patient->privacy_accepted_at?->toIso8601String(),
                'no_show_count' => $patient->no_show_count,
                'notes' => $patient->notes,
            ],
            'checkInUrl' => $checkInUrl,
            'financialSummary' => [
                'total_planned_cents' => $totalPlannedCents,
                'total_paid_cents' => $totalPaidCents,
                'balance_due_cents' => max(0, $totalPlannedCents - $totalPaidCents),
            ],
            'medicalAlerts' => $patient->medicalAlerts->map(static fn (PatientMedicalAlert $a): array => [
                'id' => $a->id,
                'severity' => $a->severity,
                'category' => $a->category,
                'label' => $a->label,
                'details' => $a->details,
                'is_active' => $a->is_active,
            ])->values(),
            'anamnesisSubmissions' => $patient->anamnesisSubmissions->map(static fn (AnamnesisSubmission $s): array => [
                'id' => $s->id,
                'answers' => $s->answers,
                'signature_name' => $s->signature_name,
                'privacy_accepted' => $s->privacy_accepted,
                'signed_at' => $s->signed_at->toIso8601String(),
                'source' => $s->source,
            ])->values(),
            'odontogramEntries' => $patient->odontogramEntries->map(static fn (OdontogramEntry $e): array => [
                'id' => $e->id,
                'tooth_fdi' => $e->tooth_fdi,
                'surface' => $e->surface,
                'condition' => $e->condition,
                'notes' => $e->notes,
                'recorded_by_name' => $e->recorder !== null ? $e->recorder->name : 'Clinico',
                'recorded_at' => $e->recorded_at->toIso8601String(),
            ])->values(),
            'clinicalNotes' => $patient->clinicalNotes->map(static fn (ClinicalNote $n): array => [
                'id' => $n->id,
                'body' => $n->body,
                'doctor_name' => $n->doctor !== null ? $n->doctor->name : 'Dottore',
                'handover_task_text' => $n->handover_task_text,
                'handover_completed_at' => $n->handover_completed_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values(),
            'treatmentPlans' => $patient->treatmentPlans->map(static fn (TreatmentPlan $plan): array => [
                'id' => $plan->id,
                'title' => $plan->title,
                'status' => $plan->status,
                'doctor_name' => $plan->doctor !== null ? $plan->doctor->name : null,
                'notes' => $plan->notes,
                'total_cents' => (int) $plan->items->where('status', '!=', 'cancelled')->sum('price_cents'),
                'items' => $plan->items->map(static fn (TreatmentPlanItem $item): array => [
                    'id' => $item->id,
                    'tooth_fdi' => $item->tooth_fdi,
                    'title' => $item->title,
                    'price_cents' => $item->price_cents,
                    'status' => $item->status,
                    'performer_name' => $item->performer !== null ? $item->performer->name : null,
                    'completed_at' => $item->completed_at?->toIso8601String(),
                ])->values()->all(),
            ])->values(),
            'payments' => $patient->payments->map(static fn (Payment $p): array => [
                'id' => $p->id,
                'treatment_plan_id' => $p->treatment_plan_id,
                'amount_cents' => $p->amount_cents,
                'method' => $p->method,
                'paid_at' => $p->paid_at->toIso8601String(),
                'receipt_reference' => $p->receipt_reference,
                'notes' => $p->notes,
            ])->values(),
            'attachments' => $patient->attachments->map(static fn (PatientAttachment $att): array => [
                'id' => $att->id,
                'category' => $att->category,
                'title' => $att->title,
                'mime_type' => $att->mime_type,
                'size_bytes' => $att->size_bytes,
                'uploader_name' => $att->uploader !== null ? $att->uploader->name : 'Staff',
                'created_at' => $att->created_at?->toIso8601String(),
                'download_url' => URL::temporarySignedRoute(
                    'clinical.attachments.download',
                    now()->addMinutes(15),
                    ['attachment' => $att->id],
                ),
            ])->values(),
            'recentAppointments' => $patient->appointments->map(static fn (Appointment $a): array => [
                'id' => $a->id,
                'starts_at' => $a->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
                'service_name' => $a->service->name,
                'doctor_name' => $a->doctor->name,
                'status_label' => $a->status->label(),
            ])->values(),
            'clinicalMediaItems' => ClinicalMediaItem::query()
                ->where('patient_id', $patient->id)
                ->latest('taken_at')
                ->latest('id')
                ->get()
                ->map(static fn (ClinicalMediaItem $m): array => [
                    'id' => $m->id,
                    'media_type' => $m->media_type,
                    'pair_label' => $m->pair_label,
                    'title' => $m->title,
                    'url' => route('clinical.media.show', ['media' => $m->id]),
                    'annotations' => $m->annotations ?? [],
                    'taken_at' => $m->taken_at->format('Y-m-d'),
                ])
                ->values(),
            'services' => $services,
        ]);
    }

    public function updateMedia(
        Request $request,
        Patient $patient,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        abort_unless($patient->clinic_id === $clinic->id, 404);
        /** @var User $actor */
        $actor = $request->user();

        $request->validate([
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'id_document' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:6144'],
        ]);

        $updatedFields = [];

        $photoFile = $request->file('photo');
        if ($photoFile instanceof UploadedFile) {
            if (is_string($patient->photo_path) && $patient->photo_path !== '') {
                Storage::disk('local')->delete($patient->photo_path);
            }
            $stored = $photoFile->store("patients/{$clinic->id}/photos", 'local');
            if (is_string($stored)) {
                $patient->photo_path = $stored;
                $updatedFields[] = 'photo';
            }
        }

        $documentFile = $request->file('id_document');
        if ($documentFile instanceof UploadedFile) {
            if (is_string($patient->id_document_path) && $patient->id_document_path !== '') {
                Storage::disk('local')->delete($patient->id_document_path);
            }
            $stored = $documentFile->store("patients/{$clinic->id}/documents", 'local');
            if (is_string($stored)) {
                $patient->id_document_path = $stored;
                $updatedFields[] = 'id_document';
            }
        }

        if ($updatedFields !== []) {
            $patient->save();

            $auditLogger->record(
                action: 'patient_media_updated',
                auditable: $patient,
                metadata: ['fields' => $updatedFields],
                user: $actor,
                clinicId: $clinic->id,
                request: $request,
            );
        }

        return back()->with('status', 'Foto e documento del paziente aggiornati.');
    }

    public function destroyMedia(
        Request $request,
        Patient $patient,
        string $type,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        abort_unless($patient->clinic_id === $clinic->id, 404);
        /** @var User $actor */
        $actor = $request->user();

        $column = $type === 'id_document' ? 'id_document_path' : 'photo_path';
        $currentPath = $patient->{$column};

        if (is_string($currentPath) && $currentPath !== '') {
            Storage::disk('local')->delete($currentPath);
            $patient->forceFill([$column => null])->save();

            $auditLogger->record(
                action: 'patient_media_deleted',
                auditable: $patient,
                metadata: ['type' => $type],
                user: $actor,
                clinicId: $clinic->id,
                request: $request,
            );
        }

        return back()->with('status', 'File rimosso dalla cartella paziente.');
    }

    public function showMedia(
        Request $request,
        Patient $patient,
        string $type,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): StreamedResponse {
        $clinic = $clinicContext->require();
        abort_unless($patient->clinic_id === $clinic->id, 404);
        /** @var User $actor */
        $actor = $request->user();

        $path = $type === 'id_document' ? $patient->id_document_path : $patient->photo_path;
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        if ($type === 'id_document') {
            $auditLogger->record(
                action: 'viewed_patient_id_document',
                auditable: $patient,
                metadata: ['patient_id' => $patient->id],
                user: $actor,
                clinicId: $clinic->id,
                request: $request,
            );
        }

        return Storage::disk('local')->response($path);
    }
}
