<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Messaging\Models\SecureMessage;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureChatController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $isLab = $clinic->facility_type === 'dental_lab';

        $labOrders = LabOrder::query()
            ->with(['patient:id,first_name,last_name', 'clinic:id,name'])
            ->when($isLab, static function ($q) use ($clinic): void {
                $q->where('lab_clinic_id', $clinic->id)->orWhere('clinic_id', $clinic->id);
            }, static function ($q) use ($clinic): void {
                $q->where('clinic_id', $clinic->id);
            })
            ->latest('id')
            ->limit(25)
            ->get();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->limit(25)
            ->get(['id', 'first_name', 'last_name']);

        $labOrderIds = $labOrders->pluck('id')->all();
        $patientIds = $patients->pluck('id')->all();

        $messages = SecureMessage::query()
            ->where(static function ($q) use ($clinic, $labOrderIds, $patientIds): void {
                $q->where('clinic_id', $clinic->id);
                if ($labOrderIds !== []) {
                    $q->orWhereIn('lab_order_id', $labOrderIds);
                }
                if ($patientIds !== []) {
                    $q->orWhereIn('patient_id', $patientIds);
                }
            })
            ->orderBy('created_at')
            ->get();

        $threads = [];

        foreach ($labOrders as $order) {
            $threadMsgs = $messages->where('thread_type', 'lab_order')->where('lab_order_id', $order->id)->values();
            $threads[] = [
                'key' => "lab:{$order->id}",
                'thread_type' => 'lab_order',
                'lab_order_id' => $order->id,
                'patient_id' => null,
                'title' => "{$order->order_code} · {$order->work_type}",
                'subtitle' => "{$order->patient->full_name} · {$order->lab_name}",
                'messages_count' => $threadMsgs->count(),
                'messages' => $threadMsgs->map(static fn (SecureMessage $m): array => [
                    'id' => $m->id,
                    'sender_type' => $m->sender_type,
                    'sender_name' => $m->sender_name,
                    'body' => $m->body,
                    'has_attachment' => $m->attachment_path !== null,
                    'attachment_name' => $m->attachment_name,
                    'attachment_url' => $m->attachment_path !== null ? route('reception.messages.attachment', ['message' => $m->id]) : null,
                    'created_at' => $m->created_at?->format('d/m H:i'),
                ])->all(),
            ];
        }

        foreach ($patients as $patient) {
            $threadMsgs = $messages->where('thread_type', 'patient')->where('patient_id', $patient->id)->values();
            $threads[] = [
                'key' => "patient:{$patient->id}",
                'thread_type' => 'patient',
                'lab_order_id' => null,
                'patient_id' => $patient->id,
                'title' => $patient->full_name,
                'subtitle' => 'Chat diretta GDPR con il Portale Paziente',
                'messages_count' => $threadMsgs->count(),
                'messages' => $threadMsgs->map(static fn (SecureMessage $m): array => [
                    'id' => $m->id,
                    'sender_type' => $m->sender_type,
                    'sender_name' => $m->sender_name,
                    'body' => $m->body,
                    'has_attachment' => $m->attachment_path !== null,
                    'attachment_name' => $m->attachment_name,
                    'attachment_url' => $m->attachment_path !== null ? route('reception.messages.attachment', ['message' => $m->id]) : null,
                    'created_at' => $m->created_at?->format('d/m H:i'),
                ])->all(),
            ];
        }

        // Put threads with messages first
        usort($threads, static fn (array $a, array $b): int => $b['messages_count'] <=> $a['messages_count']);

        return Inertia::render('reception/messages', [
            'clinicName' => $clinic->name,
            'isLab' => $isLab,
            'threads' => $threads,
        ]);
    }

    public function store(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'thread_type' => ['required', 'string', 'in:lab_order,patient'],
            'lab_order_id' => ['nullable', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        $threadType = (string) $validated['thread_type'];
        $labOrderId = null;
        $patientId = null;
        $targetClinicId = $clinic->id;

        if ($threadType === 'lab_order') {
            /** @var LabOrder $order */
            $order = LabOrder::query()->findOrFail((int) $validated['lab_order_id']);
            abort_unless($order->clinic_id === $clinic->id || $order->lab_clinic_id === $clinic->id, 404);
            $labOrderId = $order->id;
            $targetClinicId = $order->clinic_id;
        } else {
            /** @var Patient $patient */
            $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();
            $patientId = $patient->id;
        }

        $attachmentPath = null;
        $attachmentName = null;
        $file = $request->file('attachment');
        if ($file instanceof UploadedFile) {
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store("clinics/{$targetClinicId}/secure-chat", 'local');
        }

        SecureMessage::query()->create([
            'clinic_id' => $targetClinicId,
            'thread_type' => $threadType,
            'lab_order_id' => $labOrderId,
            'patient_id' => $patientId,
            'sender_type' => $clinic->facility_type === 'dental_lab' ? 'lab' : 'staff',
            'sender_user_id' => $request->user()?->id,
            'sender_name' => $request->user() !== null ? $request->user()->name : $clinic->name,
            'body' => (string) $validated['body'],
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        return back()->with('status', 'Messaggio cifrato inviato.');
    }

    public function attachment(SecureMessage $message, ClinicContext $clinicContext): StreamedResponse
    {
        $clinic = $clinicContext->require();
        $allowed = $message->clinic_id === $clinic->id;
        if (! $allowed && $message->lab_order_id !== null) {
            $order = LabOrder::query()->find($message->lab_order_id);
            $allowed = $order !== null && $order->lab_clinic_id === $clinic->id;
        }

        abort_unless($allowed, 404);
        abort_if($message->attachment_path === null || ! Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response($message->attachment_path, $message->attachment_name ?? basename($message->attachment_path));
    }
}
