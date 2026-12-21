<?php

namespace App\Domain\Finance\Services;

use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Finance\Models\QuantumInvoice;
use App\Domain\Inventory\Models\PurchaseOrder;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FatturaQuantumBridgeService
{
    /**
     * Calcola il Bilancio Aziendale Operativo live dello studio/istituto.
     *
     * @return array{
     *     revenues_cents: int,
     *     traceable_revenues_cents: int,
     *     cash_revenues_cents: int,
     *     material_costs_cents: int,
     *     doctor_commissions_cents: int,
     *     operating_margin_cents: int,
     *     synced_active_count: int,
     *     synced_passive_count: int,
     *     unsynced_payments_count: int,
     *     unsynced_orders_count: int
     * }
     */
    public function buildBalanceSheetSummary(Clinic $clinic): array
    {
        $payments = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->get();

        $paymentsTotalCents = (int) $payments->sum('amount_cents');
        $traceableCents = (int) $payments->where('is_traceable', true)->sum('amount_cents');
        $cashCents = max(0, $paymentsTotalCents - $traceableCents);

        $manualActiveInvoicesCents = (int) QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('direction', 'active')
            ->where('source_type', 'manual')
            ->sum('gross_cents');

        $revenuesCents = $paymentsTotalCents + $manualActiveInvoicesCents;

        $receivedOrdersCents = (int) PurchaseOrder::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('status', 'received')
            ->sum('total_cents');

        $manualPassiveCents = (int) QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('direction', 'passive')
            ->where('source_type', 'manual')
            ->sum('gross_cents');

        $materialCostsCents = $receivedOrdersCents + $manualPassiveCents;

        // Calcolo provvigioni maturate sui lavori completati dai collaboratori
        $commissionRates = ClinicMembership::query()
            ->where('clinic_id', $clinic->id)
            ->whereNotNull('commission_rate')
            ->pluck('commission_rate', 'user_id')
            ->all();

        $completedItems = TreatmentPlanItem::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('status', 'completed')
            ->whereNotNull('performed_by')
            ->get(['performed_by', 'price_cents']);

        $doctorCommissionsCents = 0;
        foreach ($completedItems as $item) {
            $rate = $commissionRates[$item->performed_by] ?? null;
            if ($rate !== null && is_numeric($rate)) {
                $doctorCommissionsCents += (int) round($item->price_cents * (((float) $rate) / 100));
            }
        }

        $syncedPaymentIds = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('source_type', 'payment')
            ->pluck('source_id')
            ->all();

        $syncedOrderIds = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('source_type', 'purchase_order')
            ->pluck('source_id')
            ->all();

        $unsyncedPaymentsCount = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->when($syncedPaymentIds !== [], static fn ($q) => $q->whereNotIn('id', $syncedPaymentIds))
            ->count();

        $unsyncedOrdersCount = PurchaseOrder::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('status', 'received')
            ->when($syncedOrderIds !== [], static fn ($q) => $q->whereNotIn('id', $syncedOrderIds))
            ->count();

        $syncedActiveCount = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('direction', 'active')
            ->count();

        $syncedPassiveCount = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('direction', 'passive')
            ->count();

        return [
            'revenues_cents' => $revenuesCents,
            'traceable_revenues_cents' => $traceableCents,
            'cash_revenues_cents' => $cashCents,
            'material_costs_cents' => $materialCostsCents,
            'doctor_commissions_cents' => $doctorCommissionsCents,
            'operating_margin_cents' => $revenuesCents - $materialCostsCents - $doctorCommissionsCents,
            'synced_active_count' => $syncedActiveCount,
            'synced_passive_count' => $syncedPassiveCount,
            'unsynced_payments_count' => $unsyncedPaymentsCount,
            'unsynced_orders_count' => $unsyncedOrdersCount,
        ];
    }

    /**
     * Sincronizza verso FatturaQuantum (RL Quantum Bridge API) tutti gli incassi e gli ordini ricevuti non ancora inviati.
     *
     * @return array{synced_payments: int, synced_orders: int}
     */
    public function syncClinicOperations(Clinic $clinic): array
    {
        $syncedPaymentIds = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('source_type', 'payment')
            ->pluck('source_id')
            ->all();

        $payments = Payment::query()
            ->withoutGlobalScope('clinic')
            ->with('patient:id,first_name,last_name,fiscal_code,billing_sdi_pec')
            ->where('clinic_id', $clinic->id)
            ->when($syncedPaymentIds !== [], static fn ($q) => $q->whereNotIn('id', $syncedPaymentIds))
            ->orderBy('paid_at')
            ->get();

        $syncedPayments = 0;
        foreach ($payments as $payment) {
            $this->syncPayment($clinic, $payment);
            $syncedPayments++;
        }

        $syncedOrderIds = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('source_type', 'purchase_order')
            ->pluck('source_id')
            ->all();

        $orders = PurchaseOrder::query()
            ->withoutGlobalScope('clinic')
            ->with(['supplier:id,name,vat_number', 'items.inventoryItem:id,name,unit'])
            ->where('clinic_id', $clinic->id)
            ->where('status', 'received')
            ->when($syncedOrderIds !== [], static fn ($q) => $q->whereNotIn('id', $syncedOrderIds))
            ->orderBy('received_at')
            ->get();

        $syncedOrders = 0;
        foreach ($orders as $order) {
            $this->syncPurchaseOrder($clinic, $order);
            $syncedOrders++;
        }

        return [
            'synced_payments' => $syncedPayments,
            'synced_orders' => $syncedOrders,
        ];
    }

    public function syncPayment(Clinic $clinic, Payment $payment): QuantumInvoice
    {
        $payment->loadMissing('patient:id,first_name,last_name,fiscal_code');
        $customerName = $payment->patient->full_name;
        $invoiceNumber = $payment->receipt_reference ?? ('RIC-'.now()->format('Y').'-'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT));
        $issueDate = $payment->paid_at->toDateString();

        $payload = [
            'sourceApp' => 'RLQ_CLINIK',
            'documentType' => 'TD01',
            'externalOrderId' => 'PAY-'.$payment->id,
            'issueDate' => $issueDate,
            'dueDate' => $issueDate,
            'paymentMethod' => $payment->method === 'bank_transfer' ? 'MP05' : ($payment->method === 'cash' ? 'MP01' : 'MP08'),
            'customer' => [
                'name' => $customerName,
                'taxCode' => $payment->patient->fiscal_code,
            ],
            'lines' => [
                [
                    'description' => 'Prestazione sanitaria odontoiatrica (Esente IVA Art. 10 DPR 633/72)',
                    'quantity' => 1,
                    'unit' => 'prest',
                    'unitPrice' => round($payment->amount_cents / 100, 2),
                    'vatRate' => 0,
                    'vatNature' => 'N4',
                ],
            ],
            'autoIssue' => false,
        ];

        $externalId = 'FQ-RIC-'.Str::upper(Str::random(8));
        $sdiStatus = 'not_applicable_b2c_health';

        if ($clinic->fq_driver === 'http' && is_string($clinic->fq_api_key) && $clinic->fq_api_key !== '') {
            $response = Http::timeout(6)
                ->withHeaders(['X-API-Key' => $clinic->fq_api_key])
                ->post(rtrim($clinic->fq_api_url, '/').'/api/integrations/rl-quantum/ingest-invoice', $payload);

            if ($response->successful()) {
                $remoteId = $response->json('invoice.id') ?? $response->json('id');
                if (is_string($remoteId) || is_int($remoteId)) {
                    $externalId = (string) $remoteId;
                }
            }
        }

        return QuantumInvoice::query()->create([
            'clinic_id' => $clinic->id,
            'direction' => 'active',
            'document_type' => 'RIC-SAN',
            'external_invoice_id' => $externalId,
            'invoice_number' => $invoiceNumber,
            'counterparty_name' => $customerName,
            'counterparty_vat' => $payment->patient->fiscal_code,
            'issue_date' => $issueDate,
            'due_date' => $issueDate,
            'net_cents' => $payment->amount_cents,
            'vat_cents' => 0,
            'gross_cents' => $payment->amount_cents,
            'sdi_status' => $sdiStatus,
            'is_paid' => true,
            'paid_at' => $payment->paid_at,
            'source_type' => 'payment',
            'source_id' => $payment->id,
            'synced_at' => now(),
            'raw_payload' => $payload,
        ]);
    }

    public function syncPurchaseOrder(Clinic $clinic, PurchaseOrder $order): QuantumInvoice
    {
        $order->loadMissing(['supplier:id,name,vat_number', 'items.inventoryItem:id,name,unit']);
        $supplierName = $order->supplier !== null ? $order->supplier->name : 'Fornitore Dentale';
        $supplierVat = $order->supplier !== null ? $order->supplier->vat_number : null;
        $issueDate = ($order->received_at ?? now())->toDateString();

        $lines = [];
        foreach ($order->items as $item) {
            $lines[] = [
                'description' => $item->inventoryItem->name,
                'quantity' => $item->quantity_ordered,
                'unit' => $item->inventoryItem->unit,
                'unitPrice' => round($item->unit_cost_cents / 100, 2),
                'vatRate' => 22,
            ];
        }

        $payload = [
            'sourceApp' => 'RLQ_CLINIK',
            'externalPurchaseOrderId' => $order->order_number,
            'invoiceNumber' => 'ACQ-'.$order->order_number,
            'issueDate' => $issueDate,
            'dueDate' => now()->addDays(30)->toDateString(),
            'expenseAccountCode' => '4101',
            'supplier' => [
                'name' => $supplierName,
                'vatNumber' => $supplierVat,
            ],
            'lines' => $lines,
        ];

        $externalId = 'FQ-PASS-'.Str::upper(Str::random(8));

        if ($clinic->fq_driver === 'http' && is_string($clinic->fq_api_key) && $clinic->fq_api_key !== '') {
            $response = Http::timeout(6)
                ->withHeaders(['X-API-Key' => $clinic->fq_api_key])
                ->post(rtrim($clinic->fq_api_url, '/').'/api/integrations/rl-quantum/ingest-purchase', $payload);

            if ($response->successful()) {
                $remoteId = $response->json('invoice.id') ?? $response->json('id');
                if (is_string($remoteId) || is_int($remoteId)) {
                    $externalId = (string) $remoteId;
                }
            }
        }

        $netCents = $order->total_cents;
        $vatCents = (int) round($netCents * 0.22);

        return QuantumInvoice::query()->create([
            'clinic_id' => $clinic->id,
            'direction' => 'passive',
            'document_type' => 'TD01',
            'external_invoice_id' => $externalId,
            'invoice_number' => 'ACQ-'.$order->order_number,
            'counterparty_name' => $supplierName,
            'counterparty_vat' => $supplierVat,
            'issue_date' => $issueDate,
            'due_date' => now()->addDays(30)->toDateString(),
            'net_cents' => $netCents,
            'vat_cents' => $vatCents,
            'gross_cents' => $netCents + $vatCents,
            'sdi_status' => 'recorded_passive',
            'is_paid' => false,
            'source_type' => 'purchase_order',
            'source_id' => $order->id,
            'synced_at' => now(),
            'raw_payload' => $payload,
        ]);
    }

    /**
     * Emette una fattura B2B (es. laboratorio odontotecnico verso studio dentistico o fattura verso azienda/assicurazione) via FatturaQuantum.
     *
     * @param  array<string, mixed>  $data
     */
    public function createManualB2BInvoice(Clinic $clinic, array $data): QuantumInvoice
    {
        $netCents = (int) round(((float) $data['amount_eur']) * 100);
        $vatRate = (int) ($data['vat_rate'] ?? 22);
        $vatCents = (int) round($netCents * ($vatRate / 100));
        $grossCents = $netCents + $vatCents;
        $issueDate = now()->toDateString();
        $dueDate = now()->addDays(30)->toDateString();
        $number = 'FT-'.now()->format('Y').'/'.str_pad((string) (QuantumInvoice::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->count() + 1), 3, '0', STR_PAD_LEFT);

        $payload = [
            'sourceApp' => 'RLQ_CLINIK',
            'documentType' => 'TD01',
            'externalOrderId' => $number,
            'issueDate' => $issueDate,
            'dueDate' => $dueDate,
            'paymentMethod' => 'MP05',
            'customer' => [
                'name' => (string) $data['counterparty_name'],
                'vatNumber' => isset($data['counterparty_vat']) ? (string) $data['counterparty_vat'] : null,
                'sdiCode' => isset($data['sdi_code']) && $data['sdi_code'] !== '' ? strtoupper((string) $data['sdi_code']) : '0000000',
            ],
            'lines' => [
                [
                    'description' => (string) $data['description'],
                    'quantity' => 1,
                    'unit' => 'pz',
                    'unitPrice' => round($netCents / 100, 2),
                    'vatRate' => $vatRate,
                ],
            ],
            'autoIssue' => true,
        ];

        $externalId = 'FQ-B2B-'.Str::upper(Str::random(8));
        $sdiStatus = 'sent_to_sdi';

        if ($clinic->fq_driver === 'http' && is_string($clinic->fq_api_key) && $clinic->fq_api_key !== '') {
            $response = Http::timeout(6)
                ->withHeaders(['X-API-Key' => $clinic->fq_api_key])
                ->post(rtrim($clinic->fq_api_url, '/').'/api/integrations/rl-quantum/ingest-invoice', $payload);

            if ($response->successful()) {
                $remoteId = $response->json('invoice.id') ?? $response->json('id');
                if (is_string($remoteId) || is_int($remoteId)) {
                    $externalId = (string) $remoteId;
                }
            }
        }

        return QuantumInvoice::query()->create([
            'clinic_id' => $clinic->id,
            'direction' => 'active',
            'document_type' => 'TD01',
            'external_invoice_id' => $externalId,
            'invoice_number' => $number,
            'counterparty_name' => (string) $data['counterparty_name'],
            'counterparty_vat' => isset($data['counterparty_vat']) ? (string) $data['counterparty_vat'] : null,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'net_cents' => $netCents,
            'vat_cents' => $vatCents,
            'gross_cents' => $grossCents,
            'sdi_status' => $sdiStatus,
            'is_paid' => false,
            'source_type' => 'manual',
            'synced_at' => now(),
            'raw_payload' => $payload,
        ]);
    }

    /**
     * Verifica firma HMAC-SHA256 e aggiorna stato SdI/pagamento da Webhook FatturaQuantum.
     */
    public function handleIncomingWebhook(Clinic $clinic, string $event, string $rawBody, string $signatureHeader): bool
    {
        $secret = $clinic->fq_webhook_secret;
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expected, $signatureHeader)) {
            return false;
        }

        $decoded = json_decode($rawBody, true);
        if (! is_array($decoded)) {
            return true;
        }

        $externalId = is_string($decoded['invoiceId'] ?? null)
            ? $decoded['invoiceId']
            : (is_string($decoded['id'] ?? null) ? $decoded['id'] : null);

        if ($externalId === null) {
            return true;
        }

        $invoice = QuantumInvoice::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('external_invoice_id', $externalId)
            ->first();

        if ($invoice === null) {
            return true;
        }

        if ($event === 'invoice.paid') {
            $invoice->forceFill([
                'is_paid' => true,
                'paid_at' => now(),
            ])->save();
        } elseif ($event === 'invoice.sdi_updated' && is_string($decoded['sdiStatus'] ?? null)) {
            $invoice->forceFill([
                'sdi_status' => (string) $decoded['sdiStatus'],
            ])->save();
        }

        return true;
    }
}
