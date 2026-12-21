<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Finance\Services\FatturaQuantumBridgeService;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LabOrderController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $isLab = $clinic->facility_type === 'dental_lab';

        $ordersQuery = LabOrder::query()
            ->with([
                'clinic:id,name,city',
                'labClinic:id,name,city',
                'patient:id,first_name,last_name',
                'doctor:id,name',
                'quantumInvoice:id,invoice_number,external_invoice_id',
            ])
            ->latest('id');

        if ($isLab) {
            $ordersQuery->where(static function ($q) use ($clinic): void {
                $q->where('lab_clinic_id', $clinic->id)
                    ->orWhere('clinic_id', $clinic->id);
            });
        } else {
            $ordersQuery->where('clinic_id', $clinic->id);
        }

        $orders = $ordersQuery->limit(80)->get();

        $partnerLabs = Clinic::query()
            ->where('facility_type', 'dental_lab')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'city'])
            ->map(static fn (Clinic $lab): array => [
                'id' => $lab->id,
                'name' => $lab->name,
                'city' => $lab->city,
            ])
            ->values();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name'])
            ->map(static fn (Patient $p): array => [
                'id' => $p->id,
                'full_name' => $p->full_name,
            ])
            ->values();

        return Inertia::render('reception/lab-orders', [
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'is_lab' => $isLab,
            ],
            'stats' => [
                'total_orders' => $orders->count(),
                'in_production' => $orders->whereIn('status', ['received', 'cad_cam', 'ceramic', 'quality_check'])->count(),
                'mdr_issued' => $orders->whereNotNull('mdr_conformity_issued_at')->count(),
                'total_value_cents' => (int) $orders->sum('price_cents'),
            ],
            'partnerLabs' => $partnerLabs,
            'patients' => $patients,
            'orders' => $orders->map(static fn (LabOrder $order): array => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'clinic_name' => $order->clinic->name,
                'lab_name' => $order->lab_name,
                'lab_clinic_id' => $order->lab_clinic_id,
                'patient_id' => $order->patient_id,
                'patient_name' => $order->patient->full_name,
                'doctor_name' => $order->doctor !== null ? $order->doctor->name : 'Dottore Studio',
                'work_type' => $order->work_type,
                'teeth_fdi' => $order->teeth_fdi,
                'shade_vita' => $order->shade_vita,
                'material' => $order->material,
                'status' => $order->status,
                'status_label' => $order->statusLabel(),
                'try_in_date' => $order->try_in_date?->format('Y-m-d'),
                'due_date' => $order->due_date?->format('Y-m-d'),
                'price_cents' => $order->price_cents,
                'notes' => $order->notes,
                'has_attachment' => $order->attachment_path !== null,
                'attachment_name' => $order->attachment_name,
                'mdr_udi_lot' => $order->mdr_udi_lot,
                'mdr_conformity_issued_at' => $order->mdr_conformity_issued_at?->format('Y-m-d H:i'),
                'quantum_invoice_number' => $order->quantumInvoice?->invoice_number,
                'created_at' => $order->created_at?->format('Y-m-d'),
            ])->values(),
        ]);
    }

    public function store(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'lab_clinic_id' => ['nullable', 'integer'],
            'lab_name' => ['nullable', 'string', 'max:160'],
            'work_type' => ['required', 'string', 'max:120'],
            'teeth_fdi' => ['nullable', 'string', 'max:120'],
            'shade_vita' => ['nullable', 'string', 'max:32'],
            'material' => ['nullable', 'string', 'max:120'],
            'try_in_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'price_eur' => ['required', 'numeric', 'min:0', 'max:50000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:20480'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        $labClinicId = isset($validated['lab_clinic_id'])
            ? (int) $validated['lab_clinic_id']
            : null;
        $labName = isset($validated['lab_name']) && is_string($validated['lab_name']) && trim($validated['lab_name']) !== ''
            ? trim($validated['lab_name'])
            : 'Laboratorio Odontotecnico Partner';

        if ($labClinicId !== null) {
            $labClinic = Clinic::query()->whereKey($labClinicId)->first();
            if ($labClinic !== null) {
                $labName = $labClinic->name;
            }
        }

        $attachmentPath = null;
        $attachmentName = null;
        $uploaded = $request->file('attachment');
        if ($uploaded instanceof UploadedFile) {
            $attachmentName = $uploaded->getClientOriginalName();
            $attachmentPath = $uploaded->store("clinics/{$clinic->id}/lab-orders", 'local');
        }

        $code = 'LAB-'.now()->format('Y').'-'.str_pad((string) (LabOrder::query()->count() + 1), 4, '0', STR_PAD_LEFT);

        $order = LabOrder::query()->create([
            'clinic_id' => $clinic->id,
            'lab_clinic_id' => $labClinicId,
            'lab_name' => $labName,
            'patient_id' => $patient->id,
            'doctor_id' => $request->user()?->id,
            'order_code' => $code,
            'work_type' => (string) $validated['work_type'],
            'teeth_fdi' => isset($validated['teeth_fdi']) ? (string) $validated['teeth_fdi'] : null,
            'shade_vita' => isset($validated['shade_vita']) ? (string) $validated['shade_vita'] : null,
            'material' => isset($validated['material']) ? (string) $validated['material'] : null,
            'status' => 'requested',
            'try_in_date' => $validated['try_in_date'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'price_cents' => (int) round(((float) $validated['price_eur']) * 100),
            'notes' => isset($validated['notes']) ? (string) $validated['notes'] : null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        AuditLog::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $request->user()?->id,
            'action' => 'lab_order_created',
            'auditable_type' => LabOrder::class,
            'auditable_id' => $order->id,
            'metadata' => ['order_code' => $order->order_code, 'lab' => $labName],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('status', "Prescrizione protesica {$order->order_code} inviata a {$labName}.");
    }

    public function updateStatus(Request $request, LabOrder $labOrder, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $this->authorizeAccess($labOrder, $clinic);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:requested,received,cad_cam,ceramic,quality_check,shipped,delivered'],
            'mdr_udi_lot' => ['nullable', 'string', 'max:80'],
        ]);

        $updates = ['status' => (string) $validated['status']];
        if (isset($validated['mdr_udi_lot']) && is_string($validated['mdr_udi_lot']) && trim($validated['mdr_udi_lot']) !== '') {
            $updates['mdr_udi_lot'] = trim($validated['mdr_udi_lot']);
        }

        $labOrder->update($updates);

        return back()->with('status', "Stato commessa {$labOrder->order_code} aggiornato: {$labOrder->statusLabel()}.");
    }

    public function issueMdrConformity(Request $request, LabOrder $labOrder, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $this->authorizeAccess($labOrder, $clinic);

        $lot = $labOrder->mdr_udi_lot ?: ('MDR-IT-'.now()->format('Y').'-'.Str::upper(Str::random(6)));
        $labOrder->update([
            'mdr_udi_lot' => $lot,
            'mdr_conformity_issued_at' => now(),
            'status' => in_array($labOrder->status, ['requested', 'received', 'cad_cam', 'ceramic'], true)
                ? 'quality_check'
                : $labOrder->status,
        ]);

        AuditLog::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $request->user()?->id,
            'action' => 'lab_order_mdr_issued',
            'auditable_type' => LabOrder::class,
            'auditable_id' => $labOrder->id,
            'metadata' => ['order_code' => $labOrder->order_code, 'mdr_udi_lot' => $lot],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('status', "Dichiarazione di Conformità MDR (UE 2017/745) emessa — Lotto {$lot}.");
    }

    public function invoiceToFatturaQuantum(
        Request $request,
        LabOrder $labOrder,
        ClinicContext $clinicContext,
        FatturaQuantumBridgeService $bridge,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $this->authorizeAccess($labOrder, $clinic);

        if ($labOrder->quantum_invoice_id !== null) {
            return back()->with('status', 'Questa lavorazione risulta già fatturata su FatturaQuantum.');
        }

        $labOrder->loadMissing(['clinic.organization', 'patient']);
        $counterparty = $clinic->id === $labOrder->lab_clinic_id
            ? $labOrder->clinic->name
            : $labOrder->lab_name;
        $counterpartyVat = $clinic->id === $labOrder->lab_clinic_id
            ? $labOrder->clinic->organization->vat_number
            : null;

        $invoice = $bridge->createManualB2BInvoice($clinic, [
            'counterparty_name' => $counterparty,
            'counterparty_vat' => $counterpartyVat,
            'sdi_code' => '0000000',
            'description' => sprintf(
                'Dispositivo medico su misura %s · Commessa %s (Denti %s, %s)',
                $labOrder->work_type,
                $labOrder->order_code,
                $labOrder->teeth_fdi ?? 'N/D',
                $labOrder->material ?? 'CAD/CAM',
            ),
            'amount_eur' => max(1.0, round($labOrder->price_cents / 100, 2)),
            'vat_rate' => 4,
        ]);

        $labOrder->update(['quantum_invoice_id' => $invoice->id]);

        return back()->with('status', "Fattura B2B {$invoice->invoice_number} (IVA 4% dispositivi medici) emessa su FatturaQuantum.");
    }

    public function mdrCertificate(LabOrder $labOrder, ClinicContext $clinicContext): HttpResponse
    {
        $clinic = $clinicContext->require();
        $this->authorizeAccess($labOrder, $clinic);
        $labOrder->loadMissing(['clinic', 'patient', 'doctor']);

        $html = view('pdf.mdr-certificate', ['order' => $labOrder])->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function downloadAttachment(LabOrder $labOrder, ClinicContext $clinicContext): StreamedResponse
    {
        $clinic = $clinicContext->require();
        $this->authorizeAccess($labOrder, $clinic);

        abort_if($labOrder->attachment_path === null || ! Storage::disk('local')->exists($labOrder->attachment_path), 404);

        return Storage::disk('local')->download(
            $labOrder->attachment_path,
            $labOrder->attachment_name ?? basename($labOrder->attachment_path),
        );
    }

    private function authorizeAccess(LabOrder $labOrder, Clinic $clinic): void
    {
        abort_unless(
            $labOrder->clinic_id === $clinic->id || $labOrder->lab_clinic_id === $clinic->id,
            404,
        );
    }
}
