<?php

namespace App\Http\Controllers\Doctor;

use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Services\AiScribeService;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class AiScribeController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name', 'phone'])
            ->map(static fn (Patient $p): array => [
                'id' => $p->id,
                'full_name' => $p->full_name,
                'phone' => $p->phone,
            ])
            ->values();

        $recentNotes = ClinicalNote::query()
            ->with(['patient:id,first_name,last_name', 'doctor:id,name'])
            ->whereNotNull('ai_transcript')
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(static fn (ClinicalNote $note): array => [
                'id' => $note->id,
                'patient_id' => $note->patient_id,
                'patient_name' => $note->patient->full_name,
                'doctor_name' => $note->doctor !== null ? $note->doctor->name : 'Dottore',
                'body' => $note->body,
                'handover_task_text' => $note->handover_task_text,
                'created_at' => $note->created_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('doctor/scribe', [
            'clinicName' => $clinic->name,
            'patients' => $patients,
            'recentNotes' => $recentNotes,
        ]);
    }

    public function preview(Request $request, AiScribeService $scribeService): JsonResponse
    {
        $validated = $request->validate([
            'raw_dictation' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        return response()->json(
            $scribeService->structureDictation((string) $validated['raw_dictation']),
        );
    }

    public function store(
        Request $request,
        ClinicContext $clinicContext,
        AiScribeService $scribeService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'raw_dictation' => ['required', 'string', 'min:5', 'max:4000'],
            'structured_body' => ['nullable', 'string', 'max:5000'],
            'handover_task_text' => ['nullable', 'string', 'max:500'],
            'audio' => ['nullable', 'file', 'max:20480', 'mimes:webm,ogg,mp3,wav,m4a'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();
        /** @var User $doctor */
        $doctor = $request->user();

        $structured = $scribeService->structureDictation((string) $validated['raw_dictation']);

        $audioPath = null;
        if ($request->hasFile('audio')) {
            /** @var UploadedFile $audioFile */
            $audioFile = $request->file('audio');
            $stored = $audioFile->store("clinics/{$clinic->id}/scribe/{$patient->id}", (string) config('filesystems.default', 'local'));
            $audioPath = $stored !== false ? $stored : null;
        }

        $note = ClinicalNote::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'body' => ! empty($validated['structured_body'])
                ? (string) $validated['structured_body']
                : $structured['structured_body'],
            'raw_audio_path' => $audioPath,
            'ai_transcript' => (string) $validated['raw_dictation'],
            'handover_task_text' => ! empty($validated['handover_task_text'])
                ? (string) $validated['handover_task_text']
                : $structured['handover_task'],
        ]);

        $auditLogger->record(
            action: 'ai_scribe_note_created',
            auditable: $note,
            metadata: [
                'patient_id' => $patient->id,
                'detected_tooth_fdi' => $structured['detected_tooth_fdi'],
            ],
            user: $doctor,
            clinicId: $clinic->id,
            request: $request,
        );

        return back();
    }
}
