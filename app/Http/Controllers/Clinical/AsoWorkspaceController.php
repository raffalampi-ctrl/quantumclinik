<?php

namespace App\Http\Controllers\Clinical;

use App\Domain\Clinical\Models\ChairPrepChecklist;
use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\SterilizationCycle;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AsoWorkspaceController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $appointments = Appointment::query()
            ->with([
                'patient:id,first_name,last_name,photo_path',
                'patient.medicalAlerts' => static fn ($q) => $q->where('is_active', true),
                'doctor:id,name',
                'chair:id,name',
                'service:id,name',
            ])
            ->where('starts_at', '>=', now()->startOfDay())
            ->where('starts_at', '<=', now()->addDays(3)->endOfDay())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('starts_at')
            ->limit(25)
            ->get();

        $appointmentIds = $appointments->pluck('id')->all();
        $patientIds = $appointments->pluck('patient_id')->unique()->all();

        $checklists = ChairPrepChecklist::query()
            ->whereIn('appointment_id', $appointmentIds)
            ->get()
            ->keyBy('appointment_id');

        $pendingConsentsByPatient = DigitalConsent::query()
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'pending')
            ->get()
            ->groupBy('patient_id');

        $latestCycles = SterilizationCycle::query()
            ->latest('executed_at')
            ->limit(10)
            ->get(['id', 'cycle_number', 'barcode_label', 'program_name']);

        $inventoryItems = InventoryItem::query()
            ->orderBy('name')
            ->limit(40)
            ->get(['id', 'sku', 'name', 'unit', 'stock_quantity', 'reorder_level']);

        $recentConsumptions = StockMovement::query()
            ->with(['inventoryItem:id,name,unit', 'patient:id,first_name,last_name'])
            ->where('type', 'consumption')
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(static fn (StockMovement $m): array => [
                'id' => $m->id,
                'item_name' => $m->inventoryItem->name,
                'unit' => $m->inventoryItem->unit,
                'quantity' => abs($m->quantity_delta),
                'patient_name' => $m->patient !== null ? $m->patient->full_name : 'Poltrona Studio',
                'created_at' => $m->created_at?->format('H:i'),
            ])
            ->values();

        return Inertia::render('clinical/aso', [
            'clinicName' => $clinic->name,
            'appointments' => $appointments->map(static function (Appointment $appt) use ($checklists, $pendingConsentsByPatient): array {
                $checklist = $checklists->get($appt->id);
                $pendingConsents = $pendingConsentsByPatient->get($appt->patient_id, collect());

                return [
                    'id' => $appt->id,
                    'patient_id' => $appt->patient_id,
                    'patient_name' => $appt->patient->full_name,
                    'patient_photo_url' => $appt->patient->photoUrl(),
                    'doctor_name' => $appt->doctor->name,
                    'chair_name' => $appt->chair->name,
                    'service_name' => $appt->service->name,
                    'starts_at' => $appt->starts_at->format('d/m H:i'),
                    'status' => $appt->status,
                    'medical_alerts' => $appt->patient->medicalAlerts->pluck('label')->values()->all(),
                    'pending_consents' => $pendingConsents->map(static fn (DigitalConsent $c): array => [
                        'id' => $c->id,
                        'title' => $c->title,
                        'body_text' => $c->body_text,
                    ])->values()->all(),
                    'checklist' => [
                        'chair_disinfected' => $checklist instanceof ChairPrepChecklist && $checklist->chair_disinfected,
                        'sterile_kit_verified' => $checklist instanceof ChairPrepChecklist && $checklist->sterile_kit_verified,
                        'consent_verified' => $checklist instanceof ChairPrepChecklist && $checklist->consent_verified,
                        'radiograph_ready' => $checklist instanceof ChairPrepChecklist && $checklist->radiograph_ready,
                        'sterilization_barcode' => $checklist instanceof ChairPrepChecklist ? ($checklist->sterilization_barcode ?? '') : '',
                    ],
                ];
            })->values(),
            'sterilizationBarcodes' => $latestCycles->map(static fn (SterilizationCycle $c): array => [
                'id' => $c->id,
                'label' => "{$c->barcode_label} ({$c->cycle_number})",
                'barcode' => $c->barcode_label,
            ])->values(),
            'inventoryItems' => $inventoryItems->map(static fn (InventoryItem $i): array => [
                'id' => $i->id,
                'sku' => $i->sku ?? '',
                'name' => $i->name,
                'unit' => $i->unit,
                'quantity_on_hand' => $i->stock_quantity,
                'is_low' => $i->stock_quantity <= $i->reorder_level,
            ])->values(),
            'recentConsumptions' => $recentConsumptions,
        ]);
    }

    public function updateChecklist(Request $request, Appointment $appointment, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($appointment->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'chair_disinfected' => ['required', 'boolean'],
            'sterile_kit_verified' => ['required', 'boolean'],
            'consent_verified' => ['required', 'boolean'],
            'radiograph_ready' => ['required', 'boolean'],
            'sterilization_barcode' => ['nullable', 'string', 'max:80'],
        ]);

        $allDone = (bool) $validated['chair_disinfected']
            && (bool) $validated['sterile_kit_verified']
            && (bool) $validated['consent_verified']
            && (bool) $validated['radiograph_ready'];

        ChairPrepChecklist::query()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'clinic_id' => $clinic->id,
                'chair_disinfected' => (bool) $validated['chair_disinfected'],
                'sterile_kit_verified' => (bool) $validated['sterile_kit_verified'],
                'consent_verified' => (bool) $validated['consent_verified'],
                'radiograph_ready' => (bool) $validated['radiograph_ready'],
                'sterilization_barcode' => isset($validated['sterilization_barcode']) && $validated['sterilization_barcode'] !== ''
                    ? (string) $validated['sterilization_barcode']
                    : null,
                'prepared_by' => $request->user()?->id,
                'completed_at' => $allDone ? now() : null,
            ],
        );

        return back()->with('status', $allDone ? 'Poltrona pronta al 100% per il paziente!' : 'Checklist poltrona aggiornata.');
    }

    public function consumeStock(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'inventory_item_id' => ['required', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'reason' => ['nullable', 'string', 'max:180'],
        ]);

        /** @var InventoryItem $item */
        $item = InventoryItem::query()->whereKey((int) $validated['inventory_item_id'])->firstOrFail();
        $qty = (int) $validated['quantity'];

        DB::transaction(function () use ($clinic, $item, $qty, $validated, $request): void {
            $newBalance = max(0, $item->stock_quantity - $qty);
            $item->update(['stock_quantity' => $newBalance]);

            StockMovement::query()->create([
                'clinic_id' => $clinic->id,
                'inventory_item_id' => $item->id,
                'patient_id' => isset($validated['patient_id']) ? (int) $validated['patient_id'] : null,
                'type' => 'consumption',
                'quantity_delta' => -$qty,
                'balance_after' => $newBalance,
                'reason' => isset($validated['reason']) && $validated['reason'] !== '' ? (string) $validated['reason'] : 'Scarico rapido ASO alla poltrona',
                'recorded_by' => $request->user()?->id,
            ]);
        });

        return back()->with('status', "Scaricato {$qty} {$item->unit} di {$item->name} dal magazzino.");
    }
}
