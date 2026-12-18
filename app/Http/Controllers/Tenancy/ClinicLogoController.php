<?php

namespace App\Http\Controllers\Tenancy;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicLogoController extends Controller
{
    public function show(Clinic $clinic): StreamedResponse
    {
        $disk = (string) config('filesystems.default', 'local');

        if ($clinic->logo_path === null || ! Storage::disk($disk)->exists($clinic->logo_path)) {
            abort(404);
        }

        return Storage::disk($disk)->response($clinic->logo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function store(
        Request $request,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $request->validate([
            'logo' => ['required', 'image', 'max:4096', 'mimes:jpg,jpeg,png,webp'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('logo');
        $disk = (string) config('filesystems.default', 'local');

        if ($clinic->logo_path !== null && Storage::disk($disk)->exists($clinic->logo_path)) {
            Storage::disk($disk)->delete($clinic->logo_path);
        }

        $path = $file->store("clinics/{$clinic->id}/branding", $disk);

        if ($path === false) {
            abort(500, 'Errore durante il salvataggio del logo della clinica.');
        }

        $clinic->forceFill(['logo_path' => $path])->save();

        /** @var User $actor */
        $actor = $request->user();
        $auditLogger->record('clinic_logo_updated', $clinic, ['logo_path' => $path], $actor, $clinic->id, $request);

        return back();
    }

    public function destroy(
        Request $request,
        ClinicContext $clinicContext,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $disk = (string) config('filesystems.default', 'local');

        if ($clinic->logo_path !== null && Storage::disk($disk)->exists($clinic->logo_path)) {
            Storage::disk($disk)->delete($clinic->logo_path);
        }

        $clinic->forceFill(['logo_path' => null])->save();

        /** @var User $actor */
        $actor = $request->user();
        $auditLogger->record('clinic_logo_removed', $clinic, [], $actor, $clinic->id, $request);

        return back();
    }
}
