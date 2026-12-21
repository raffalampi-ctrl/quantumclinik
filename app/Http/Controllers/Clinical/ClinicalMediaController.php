<?php

namespace App\Http\Controllers\Clinical;

use App\Domain\Clinical\Models\ClinicalMediaItem;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicalMediaController extends Controller
{
    public function store(Request $request, Patient $patient, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($patient->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'media_type' => ['required', 'string', 'in:before_photo,after_photo,radiograph'],
            'pair_label' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:160'],
            'taken_at' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:12288'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $path = $file->store("clinics/{$clinic->id}/patients/{$patient->id}/clinical-media", 'local');

        ClinicalMediaItem::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'uploaded_by' => $request->user()?->id,
            'media_type' => (string) $validated['media_type'],
            'pair_label' => isset($validated['pair_label']) && $validated['pair_label'] !== ''
                ? (string) $validated['pair_label']
                : 'Caso Clinico Principale',
            'title' => (string) $validated['title'],
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'image/png',
            'annotations' => [],
            'taken_at' => $validated['taken_at'] ?? now()->toDateString(),
        ]);

        return back()->with('status', 'Immagine clinica caricata in cartella (archivio privato protetto).');
    }

    public function show(ClinicalMediaItem $media, ClinicContext $clinicContext): StreamedResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($media->clinic_id === $clinic->id, 404);
        abort_unless(Storage::disk('local')->exists($media->file_path), 404);

        return Storage::disk('local')->response($media->file_path, basename($media->file_path), [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function saveAnnotations(Request $request, ClinicalMediaItem $media, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($media->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'annotations' => ['present', 'array', 'max:30'],
            'annotations.*.id' => ['required', 'string', 'max:40'],
            'annotations.*.x' => ['required', 'numeric', 'min:0', 'max:100'],
            'annotations.*.y' => ['required', 'numeric', 'min:0', 'max:100'],
            'annotations.*.label' => ['required', 'string', 'max:120'],
            'annotations.*.color' => ['required', 'string', 'max:20'],
        ]);

        $media->update([
            'annotations' => $validated['annotations'],
        ]);

        return back()->with('status', 'Annotazioni cliniche sulla radiografia salvate in cartella.');
    }
}
