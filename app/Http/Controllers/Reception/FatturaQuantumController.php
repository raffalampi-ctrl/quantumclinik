<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Finance\Models\QuantumInvoice;
use App\Domain\Finance\Services\FatturaQuantumBridgeService;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\Clinic;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FatturaQuantumController extends Controller
{
    public function index(
        ClinicContext $clinicContext,
        FatturaQuantumBridgeService $bridge,
    ): Response {
        $clinic = $clinicContext->require();
        $clinic->loadMissing('organization:id,vat_number');
        $balanceSheet = $bridge->buildBalanceSheetSummary($clinic);

        $invoices = QuantumInvoice::query()
            ->latest('issue_date')
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(static fn (QuantumInvoice $invoice): array => [
                'id' => $invoice->id,
                'direction' => $invoice->direction,
                'document_type' => $invoice->document_type,
                'external_invoice_id' => $invoice->external_invoice_id,
                'invoice_number' => $invoice->invoice_number,
                'counterparty_name' => $invoice->counterparty_name,
                'counterparty_vat' => $invoice->counterparty_vat,
                'issue_date' => $invoice->issue_date->format('Y-m-d'),
                'due_date' => $invoice->due_date?->format('Y-m-d'),
                'net_cents' => $invoice->net_cents,
                'vat_cents' => $invoice->vat_cents,
                'gross_cents' => $invoice->gross_cents,
                'sdi_status' => $invoice->sdi_status,
                'sdi_status_label' => $invoice->sdiStatusLabel(),
                'is_paid' => $invoice->is_paid,
                'source_type' => $invoice->source_type,
                'synced_at' => $invoice->synced_at?->format('Y-m-d H:i'),
            ])
            ->values();

        $baseUrl = rtrim($clinic->fq_web_url !== '' ? $clinic->fq_web_url : 'http://localhost:5174', '/');

        return Inertia::render('reception/fatturaquantum', [
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'facility_type' => $clinic->facility_type,
                'vat_number' => $clinic->organization->vat_number,
            ],
            'balanceSheet' => $balanceSheet,
            'invoices' => $invoices,
            'connection' => [
                'fq_enabled' => $clinic->fq_enabled,
                'fq_driver' => $clinic->fq_driver,
                'fq_web_url' => $baseUrl,
                'fq_api_url' => $clinic->fq_api_url,
                'has_api_key' => is_string($clinic->fq_api_key) && $clinic->fq_api_key !== '',
                'has_webhook_secret' => is_string($clinic->fq_webhook_secret) && $clinic->fq_webhook_secret !== '',
                'webhook_url' => route('api.v1.integrations.fatturaquantum.webhook', ['clinic' => $clinic->id]),
                'quick_links' => [
                    'portal' => $baseUrl,
                    'invoices' => $baseUrl.'/invoices',
                    'purchases' => $baseUrl.'/purchases',
                    'accounting' => $baseUrl.'/accounting',
                    'accountant' => $baseUrl.'/accountant',
                ],
            ],
        ]);
    }

    public function sync(
        ClinicContext $clinicContext,
        FatturaQuantumBridgeService $bridge,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $result = $bridge->syncClinicOperations($clinic);

        $total = $result['synced_payments'] + $result['synced_orders'];
        $message = $total > 0
            ? sprintf(
                'Sincronizzazione FatturaQuantum completata: %d incassi e %d ordini fornitori inviati.',
                $result['synced_payments'],
                $result['synced_orders'],
            )
            : 'Tutti gli incassi e gli ordini ricevuti risultano già sincronizzati con FatturaQuantum.';

        return back()->with('status', $message);
    }

    public function storeB2BInvoice(
        Request $request,
        ClinicContext $clinicContext,
        FatturaQuantumBridgeService $bridge,
    ): RedirectResponse {
        $validated = $request->validate([
            'counterparty_name' => ['required', 'string', 'max:180'],
            'counterparty_vat' => ['nullable', 'string', 'max:32'],
            'sdi_code' => ['nullable', 'string', 'max:12'],
            'description' => ['required', 'string', 'max:255'],
            'amount_eur' => ['required', 'numeric', 'min:0.01', 'max:500000'],
            'vat_rate' => ['required', 'integer', 'in:0,4,10,22'],
        ]);

        $clinic = $clinicContext->require();
        $invoice = $bridge->createManualB2BInvoice($clinic, $validated);

        return back()->with(
            'status',
            sprintf(
                'Fattura B2B %s emessa verso %s e sincronizzata con FatturaQuantum (%s).',
                $invoice->invoice_number,
                $invoice->counterparty_name,
                $invoice->external_invoice_id ?? 'bridge',
            ),
        );
    }

    public function updateSettings(
        Request $request,
        ClinicContext $clinicContext,
    ): RedirectResponse {
        $validated = $request->validate([
            'fq_enabled' => ['required', 'boolean'],
            'fq_driver' => ['required', 'string', 'in:mock,http'],
            'fq_web_url' => ['required', 'url', 'max:255'],
            'fq_api_url' => ['required', 'url', 'max:255'],
            'fq_api_key' => ['nullable', 'string', 'max:255'],
            'fq_webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        $clinic = $clinicContext->require();

        $updates = [
            'fq_enabled' => (bool) $validated['fq_enabled'],
            'fq_driver' => (string) $validated['fq_driver'],
            'fq_web_url' => rtrim((string) $validated['fq_web_url'], '/'),
            'fq_api_url' => rtrim((string) $validated['fq_api_url'], '/'),
        ];

        if (isset($validated['fq_api_key']) && is_string($validated['fq_api_key']) && trim($validated['fq_api_key']) !== '') {
            $updates['fq_api_key'] = trim($validated['fq_api_key']);
        }

        if (isset($validated['fq_webhook_secret']) && is_string($validated['fq_webhook_secret']) && trim($validated['fq_webhook_secret']) !== '') {
            $updates['fq_webhook_secret'] = trim($validated['fq_webhook_secret']);
        }

        $clinic->update($updates);

        return back()->with('status', 'Configurazione bridge FatturaQuantum salvata correttamente.');
    }

    public function webhook(
        Request $request,
        Clinic $clinic,
        FatturaQuantumBridgeService $bridge,
    ): JsonResponse {
        $event = (string) $request->header('X-RLQuantum-Event', '');
        $signature = (string) $request->header('X-RLQuantum-Signature', '');
        $rawBody = $request->getContent();

        if (! $bridge->handleIncomingWebhook($clinic, $event, $rawBody, $signature)) {
            return response()->json([
                'ok' => false,
                'error' => 'Invalid X-RLQuantum-Signature',
            ], 401);
        }

        return response()->json([
            'ok' => true,
            'event' => $event,
            'clinic_id' => $clinic->id,
        ]);
    }
}
