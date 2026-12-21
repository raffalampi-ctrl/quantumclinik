<?php

namespace App\Http\Controllers\Clinical;

use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\ImplantLotRecord;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\Prescription;
use App\Domain\Clinical\Models\SterilizationCycle;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClinicalComplianceController extends Controller
{
    /**
     * @return array<int, array{key: string, title: string, body: string}>
     */
    public static function consentTemplates(): array
    {
        return [
            [
                'key' => 'implantology',
                'title' => 'Consenso Informato Implantologia Osteointegrata',
                'body' => 'Dichiaro di essere stato adeguatamente informato dall\'odontoiatra sulle fasi chirurgiche di inserimento dell\'impianto dentale, sulle alternative protesiche, sui possibili rischi post-operatori (edema, infezione, mancata osteointegrazione) e sul protocollo di igiene e controlli periodici necessari al mantenimento del dispositivo medico.',
            ],
            [
                'key' => 'endodontics',
                'title' => 'Consenso Informato Terapia Endodontica (Devitalizzazione)',
                'body' => 'Dichiaro di aver ricevuto informazioni chiare sulla terapia canalare, sulle eventuali complicanze (calcificazioni, riassorbimenti, frattura radicolare) e sulla necessità di una successiva ricostruzione coronale protettiva per preservare l\'elemento dentale.',
            ],
            [
                'key' => 'extraction',
                'title' => 'Consenso Informato Estrazione Dentale / Chirurgia Orale',
                'body' => 'Acconsento all\'intervento di estrazione dentale dopo essere stato informato sulle modalità dell\'anestesia locale, sui rischi operatori e sulle istruzioni post-operatorie da osservare nelle 48 ore successive.',
            ],
            [
                'key' => 'orthodontics',
                'title' => 'Consenso Informato Trattamento Ortodontico / Allineatori',
                'body' => 'Dichiaro di comprendere la durata stimata del percorso ortodontico, l\'importanza della collaborazione quotidiana (almeno 22 ore/giorno per allineatori trasparenti) e la necessità della contenzione finale per evitare recidive.',
            ],
            [
                'key' => 'gdpr_privacy',
                'title' => 'Informativa Privacy GDPR Art. 9 & Sistema Tessera Sanitaria',
                'body' => 'Presa visione dell\'informativa ai sensi del Regolamento (UE) 2016/679 (GDPR), autorizzo il trattamento dei dati particolari relativi alla mia salute per finalità di diagnosi, cura e gestione amministrativo-fiscale da parte dello studio odontoiatrico.',
            ],
            [
                'key' => 'treatment_plan',
                'title' => 'Accettazione Preventivo & Piano di Cura Odontoiatrico',
                'body' => 'Approvo il piano di cura odontoiatrico presentato, i relativi importi economici e le modalità di pagamento concordate, impegnandomi a comunicare eventuali variazioni con almeno 24 ore di anticipo.',
            ],
        ];
    }

    /**
     * @return array<int, array{key: string, title: string, medications: array<int, array{drug: string, dosage: string, duration: string}>, instructions: string}>
     */
    public static function prescriptionTemplates(): array
    {
        return [
            [
                'key' => 'post_extraction',
                'title' => 'Protocollo Post-Estrazione Dentale',
                'medications' => [
                    ['drug' => 'Ibuprofene 600 mg (o Paracetamolo 1000 mg)', 'dosage' => '1 compressa a stomaco pieno al bisogno (max 2/die)', 'duration' => '3 giorni'],
                    ['drug' => 'Collutorio Clorexidina 0,20%', 'dosage' => 'Sciacqui delicati dalla sera del giorno dopo, 2 volte/die', 'duration' => '7 giorni'],
                ],
                'instructions' => 'Applicare ghiaccio esterno a intervalli di 15 minuti per le prime 4 ore. Non sciacquare energicamente, non fumare e non assumere cibi/bevande caldi nelle prime 24 ore. Dormire con la testa leggermente sollevata.',
            ],
            [
                'key' => 'antibiotic_implant',
                'title' => 'Copertura Antibiotica & Post-Impianto',
                'medications' => [
                    ['drug' => 'Amoxicillina + Acido Clavulanico 875/125 mg', 'dosage' => '1 compressa ogni 12 ore dopo i pasti', 'duration' => '6 giorni'],
                    ['drug' => 'Fermenti lattici probiotici', 'dosage' => '1 flaconcino lontano dall\'antibiotico', 'duration' => '10 giorni'],
                    ['drug' => 'Gel Clorexidina 0,20%', 'dosage' => 'Applicare localmente sulla ferita 2 volte/die', 'duration' => '10 giorni'],
                ],
                'instructions' => 'Dieta fredda e morbida per 48 ore. Evitare attività sportiva intensa per 3 giorni. Non toccare i punti di sutura; controllo e rimozione suture tra 7-10 giorni.',
            ],
            [
                'key' => 'hygiene_maintenance',
                'title' => 'Istruzioni Igiene Orale & Sensibilità Post-Seduta',
                'medications' => [
                    ['drug' => 'Dentifricio desensibilizzante con idrossiapatite', 'dosage' => 'Spazzolamento delicato 2 volte/die', 'duration' => '30 giorni'],
                    ['drug' => 'Scovolini interdentali misura calibrata', 'dosage' => '1 passaggio la sera prima di dormire', 'duration' => 'Quotidiano'],
                ],
                'instructions' => 'Evitare caffè, tè, vino rosso e cibi pigmentanti per le 24 ore successive alla seduta di igiene o sbiancamento. Prossimo richiamo consigliato tra 6 mesi.',
            ],
        ];
    }

    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $consents = DigitalConsent::query()
            ->with(['patient:id,first_name,last_name', 'treatmentPlan:id,title,total_cents'])
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(static fn (DigitalConsent $c): array => [
                'id' => $c->id,
                'patient_id' => $c->patient_id,
                'patient_name' => $c->patient->full_name,
                'treatment_plan_title' => $c->treatmentPlan?->title,
                'consent_type' => $c->consent_type,
                'title' => $c->title,
                'body_text' => $c->body_text,
                'status' => $c->status,
                'signer_name' => $c->signer_name,
                'signed_at' => $c->signed_at?->format('Y-m-d H:i'),
                'document_hash' => $c->document_hash,
                'created_at' => $c->created_at?->format('Y-m-d'),
            ])
            ->values();

        $prescriptions = Prescription::query()
            ->with(['patient:id,first_name,last_name', 'doctor:id,name'])
            ->latest('issued_at')
            ->limit(50)
            ->get()
            ->map(static fn (Prescription $p): array => [
                'id' => $p->id,
                'patient_id' => $p->patient_id,
                'patient_name' => $p->patient->full_name,
                'doctor_name' => $p->doctor !== null ? $p->doctor->name : 'Odontoiatra',
                'title' => $p->title,
                'medications' => $p->medications,
                'post_op_instructions' => $p->post_op_instructions,
                'issued_at' => $p->issued_at->format('Y-m-d H:i'),
            ])
            ->values();

        $cycles = SterilizationCycle::query()
            ->with('performer:id,name')
            ->latest('executed_at')
            ->limit(40)
            ->get()
            ->map(static fn (SterilizationCycle $s): array => [
                'id' => $s->id,
                'autoclave_name' => $s->autoclave_name,
                'cycle_number' => $s->cycle_number,
                'program_name' => $s->program_name,
                'temperature_c' => $s->temperature_c,
                'pressure_bar' => $s->pressure_bar,
                'duration_minutes' => $s->duration_minutes,
                'chemical_indicator_passed' => $s->chemical_indicator_passed,
                'biological_test_passed' => $s->biological_test_passed,
                'barcode_label' => $s->barcode_label,
                'performer_name' => $s->performer !== null ? $s->performer->name : 'Staff Studio',
                'executed_at' => $s->executed_at->format('Y-m-d H:i'),
            ])
            ->values();

        $implantLots = ImplantLotRecord::query()
            ->with(['patient:id,first_name,last_name', 'doctor:id,name', 'sterilizationCycle:id,barcode_label'])
            ->latest('implanted_at')
            ->limit(40)
            ->get()
            ->map(static fn (ImplantLotRecord $r): array => [
                'id' => $r->id,
                'patient_name' => $r->patient->full_name,
                'doctor_name' => $r->doctor !== null ? $r->doctor->name : 'Odontoiatra',
                'brand' => $r->brand,
                'model' => $r->model,
                'lot_number' => $r->lot_number,
                'udi_code' => $r->udi_code,
                'tooth_fdi' => $r->tooth_fdi,
                'expiry_date' => $r->expiry_date?->format('Y-m-d'),
                'autoclave_barcode' => $r->sterilizationCycle?->barcode_label,
                'implanted_at' => $r->implanted_at->format('Y-m-d'),
            ])
            ->values();

        // Sistema Tessera Sanitaria (730 Precompilato) Audit & Readiness
        $payments = Payment::query()
            ->with('patient:id,first_name,last_name,fiscal_code,sts_opposition')
            ->latest('paid_at')
            ->limit(100)
            ->get();

        $stsRows = $payments->map(static function (Payment $payment): array {
            $cf = trim((string) ($payment->patient->fiscal_code ?? ''));
            $cfValid = preg_match('/^[A-Z0-9]{16}$/i', $cf) === 1;
            $opposed = $payment->patient->sts_opposition;
            $ready = ! $opposed && $cfValid && $payment->is_traceable;

            return [
                'id' => $payment->id,
                'receipt_reference' => $payment->receipt_reference ?? ('RIC-'.$payment->id),
                'patient_name' => $payment->patient->full_name,
                'fiscal_code' => $cf !== '' ? strtoupper($cf) : null,
                'cf_valid' => $cfValid,
                'sts_opposition' => $opposed,
                'is_traceable' => $payment->is_traceable,
                'sts_status' => $payment->sts_status,
                'amount_cents' => $payment->amount_cents,
                'paid_at' => $payment->paid_at->format('Y-m-d'),
                'ready_for_xml' => $ready,
            ];
        })->values();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name'])
            ->map(static fn (Patient $p): array => [
                'id' => $p->id,
                'full_name' => $p->full_name,
            ])
            ->values();

        $treatmentPlans = TreatmentPlan::query()
            ->with(['patient:id,first_name,last_name', 'items'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(static function (TreatmentPlan $tp): array {
                $totalCents = (int) $tp->items->where('status', '!=', 'cancelled')->sum('price_cents');

                return [
                    'id' => $tp->id,
                    'patient_id' => $tp->patient_id,
                    'label' => $tp->patient->full_name.' · '.$tp->title.' (€'.number_format($totalCents / 100, 2, ',', '.').')',
                ];
            })
            ->values();

        return Inertia::render('clinical/compliance', [
            'clinicName' => $clinic->name,
            'consents' => $consents,
            'consentTemplates' => self::consentTemplates(),
            'prescriptions' => $prescriptions,
            'prescriptionTemplates' => self::prescriptionTemplates(),
            'sterilizationCycles' => $cycles,
            'implantLots' => $implantLots,
            'stsSummary' => [
                'total_count' => $stsRows->count(),
                'ready_count' => $stsRows->where('ready_for_xml', true)->count(),
                'exported_count' => $stsRows->where('sts_status', 'exported')->count(),
                'missing_cf_count' => $stsRows->where('cf_valid', false)->count(),
                'opposed_count' => $stsRows->where('sts_opposition', true)->count(),
                'deductible_cents' => (int) $stsRows->where('ready_for_xml', true)->sum('amount_cents'),
                'rows' => $stsRows,
            ],
            'patients' => $patients,
            'treatmentPlans' => $treatmentPlans,
        ]);
    }

    public function storeConsent(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'consent_type' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'body_text' => ['required', 'string', 'max:5000'],
            'signer_name' => ['nullable', 'string', 'max:160'],
            'signature_data' => ['nullable', 'string'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        $signatureData = isset($validated['signature_data']) && is_string($validated['signature_data']) && str_starts_with($validated['signature_data'], 'data:image/')
            ? $validated['signature_data']
            : null;

        $isSigned = $signatureData !== null;
        $signedAt = $isSigned ? now() : null;
        $signerName = $isSigned
            ? (isset($validated['signer_name']) && trim((string) $validated['signer_name']) !== '' ? trim((string) $validated['signer_name']) : $patient->full_name)
            : null;
        $hash = $isSigned
            ? hash('sha256', $clinic->id.'|'.$patient->id.'|'.$validated['title'].'|'.$validated['body_text'].'|'.$signedAt->toIso8601String())
            : null;

        $consent = DigitalConsent::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => isset($validated['treatment_plan_id']) ? (int) $validated['treatment_plan_id'] : null,
            'consent_type' => (string) $validated['consent_type'],
            'title' => (string) $validated['title'],
            'body_text' => (string) $validated['body_text'],
            'status' => $isSigned ? 'signed' : 'pending',
            'signature_data' => $signatureData,
            'signer_name' => $signerName,
            'signed_at' => $signedAt,
            'signed_ip' => $isSigned ? $request->ip() : null,
            'document_hash' => $hash,
            'created_by' => $request->user()?->id,
        ]);

        if ($isSigned && $consent->treatment_plan_id !== null) {
            TreatmentPlan::query()->whereKey($consent->treatment_plan_id)->update(['status' => 'accepted']);
        }

        return back()->with(
            'status',
            $isSigned
                ? "Consenso firmato digitalmente da {$signerName} e archiviato in cartella."
                : "Consenso inviato al Portale Paziente di {$patient->full_name} in attesa di firma.",
        );
    }

    public function signConsent(Request $request, DigitalConsent $consent, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($consent->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'signer_name' => ['required', 'string', 'max:160'],
            'signature_data' => ['required', 'string'],
        ]);

        abort_unless(str_starts_with((string) $validated['signature_data'], 'data:image/'), 422);

        $signedAt = now();
        $hash = hash('sha256', $clinic->id.'|'.$consent->patient_id.'|'.$consent->title.'|'.$consent->body_text.'|'.$signedAt->toIso8601String());

        $consent->update([
            'status' => 'signed',
            'signer_name' => (string) $validated['signer_name'],
            'signature_data' => (string) $validated['signature_data'],
            'signed_at' => $signedAt,
            'signed_ip' => $request->ip(),
            'document_hash' => $hash,
        ]);

        if ($consent->treatment_plan_id !== null) {
            TreatmentPlan::query()->whereKey($consent->treatment_plan_id)->update(['status' => 'accepted']);
        }

        AuditLog::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $request->user()?->id,
            'action' => 'digital_consent_signed',
            'auditable_type' => DigitalConsent::class,
            'auditable_id' => $consent->id,
            'metadata' => ['signer' => $validated['signer_name'], 'hash' => $hash],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('status', "Consenso firmato digitalmente con impronta SHA-256 ({$consent->title}).");
    }

    public function printConsent(DigitalConsent $consent, ClinicContext $clinicContext): HttpResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($consent->clinic_id === $clinic->id, 404);
        $consent->loadMissing(['patient', 'treatmentPlan']);

        return response(
            view('pdf.consent-document', ['consent' => $consent, 'clinic' => $clinic])->render(),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    public function storePrescription(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'template_key' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'medications' => ['required', 'array', 'min:1'],
            'medications.*.drug' => ['required', 'string', 'max:160'],
            'medications.*.dosage' => ['required', 'string', 'max:180'],
            'medications.*.duration' => ['required', 'string', 'max:80'],
            'post_op_instructions' => ['nullable', 'string', 'max:3000'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        Prescription::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $request->user()?->id,
            'template_key' => isset($validated['template_key']) ? (string) $validated['template_key'] : null,
            'title' => (string) $validated['title'],
            'medications' => $validated['medications'],
            'post_op_instructions' => isset($validated['post_op_instructions']) ? (string) $validated['post_op_instructions'] : null,
            'issued_at' => now(),
        ]);

        return back()->with('status', "Ricetta e istruzioni post-operatorie emesse per {$patient->full_name} (visibili nel Portale Paziente).");
    }

    public function printPrescription(Prescription $prescription, ClinicContext $clinicContext): HttpResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($prescription->clinic_id === $clinic->id, 404);
        $prescription->loadMissing(['patient', 'doctor']);

        return response(
            view('pdf.prescription-document', ['prescription' => $prescription, 'clinic' => $clinic])->render(),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    public function storeSterilizationCycle(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'autoclave_name' => ['required', 'string', 'max:120'],
            'cycle_number' => ['required', 'string', 'max:60'],
            'program_name' => ['required', 'string', 'max:120'],
            'temperature_c' => ['required', 'numeric', 'min:100', 'max:160'],
            'pressure_bar' => ['required', 'numeric', 'min:0.5', 'max:5'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'chemical_indicator_passed' => ['required', 'boolean'],
            'biological_test_passed' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $barcode = 'AUT-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));

        SterilizationCycle::query()->create([
            'clinic_id' => $clinic->id,
            'autoclave_name' => (string) $validated['autoclave_name'],
            'cycle_number' => (string) $validated['cycle_number'],
            'program_name' => (string) $validated['program_name'],
            'temperature_c' => (float) $validated['temperature_c'],
            'pressure_bar' => (float) $validated['pressure_bar'],
            'duration_minutes' => (int) $validated['duration_minutes'],
            'chemical_indicator_passed' => (bool) $validated['chemical_indicator_passed'],
            'biological_test_passed' => (bool) $validated['biological_test_passed'],
            'barcode_label' => $barcode,
            'notes' => isset($validated['notes']) ? (string) $validated['notes'] : null,
            'performed_by' => $request->user()?->id,
            'executed_at' => now(),
        ]);

        return back()->with('status', "Ciclo autoclave registrato — Etichetta buste sterili: {$barcode}.");
    }

    public function storeImplantLot(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'sterilization_cycle_id' => ['nullable', 'integer'],
            'brand' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'lot_number' => ['required', 'string', 'max:80'],
            'udi_code' => ['nullable', 'string', 'max:120'],
            'tooth_fdi' => ['nullable', 'string', 'max:16'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        ImplantLotRecord::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $request->user()?->id,
            'sterilization_cycle_id' => isset($validated['sterilization_cycle_id']) ? (int) $validated['sterilization_cycle_id'] : null,
            'brand' => (string) $validated['brand'],
            'model' => (string) $validated['model'],
            'lot_number' => (string) $validated['lot_number'],
            'udi_code' => isset($validated['udi_code']) ? (string) $validated['udi_code'] : null,
            'tooth_fdi' => isset($validated['tooth_fdi']) ? (string) $validated['tooth_fdi'] : null,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'implanted_at' => now(),
        ]);

        return back()->with('status', "Lotto impianto {$validated['lot_number']} associato alla cartella di {$patient->full_name}.");
    }

    public function exportStsXml(Request $request, ClinicContext $clinicContext): HttpResponse
    {
        $clinic = $clinicContext->require();
        $clinic->loadMissing('organization:id,vat_number');

        $payments = Payment::query()
            ->with('patient:id,first_name,last_name,fiscal_code,sts_opposition')
            ->where('is_traceable', true)
            ->orderBy('paid_at')
            ->get()
            ->filter(static function (Payment $p): bool {
                $cf = trim((string) ($p->patient->fiscal_code ?? ''));

                return ! $p->patient->sts_opposition && preg_match('/^[A-Z0-9]{16}$/i', $cf) === 1;
            });

        $piva = htmlspecialchars((string) ($clinic->organization->vat_number ?? '00000000000'), ENT_XML1);
        $clinicName = htmlspecialchars($clinic->name, ENT_XML1);

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<precompilata xsi:noNamespaceSchemaLocation="730_precompilata.xsd" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">',
            '  <proprietario>',
            "    <pIva>{$piva}</pIva>",
            "    <denominazione>{$clinicName}</denominazione>",
            '  </proprietario>',
        ];

        $exportedIds = [];
        foreach ($payments as $payment) {
            $exportedIds[] = $payment->id;
            $cf = htmlspecialchars(strtoupper((string) $payment->patient->fiscal_code), ENT_XML1);
            $numDoc = htmlspecialchars($payment->receipt_reference ?? ('RIC-'.$payment->id), ENT_XML1);
            $date = $payment->paid_at->format('Y-m-d');
            $amount = number_format($payment->amount_cents / 100, 2, '.', '');

            $lines[] = '  <documentoSpesa>';
            $lines[] = '    <idSpesa>';
            $lines[] = "      <pIva>{$piva}</pIva>";
            $lines[] = "      <dataEmissione>{$date}</dataEmissione>";
            $lines[] = '      <numDocumentoFiscale>';
            $lines[] = '        <dispositivo>1</dispositivo>';
            $lines[] = "        <numDocumento>{$numDoc}</numDocumento>";
            $lines[] = '      </numDocumentoFiscale>';
            $lines[] = '    </idSpesa>';
            $lines[] = "    <dataPagamento>{$date}</dataPagamento>";
            $lines[] = '    <flagOperazione>I</flagOperazione>';
            $lines[] = "    <cfCittadino>{$cf}</cfCittadino>";
            $lines[] = '    <pagamentoTracciato>SI</pagamentoTracciato>';
            $lines[] = '    <tipoDocumento>F</tipoDocumento>';
            $lines[] = '    <voceSpesa>';
            $lines[] = '      <tipoSpesa>SR</tipoSpesa>';
            $lines[] = "      <importo>{$amount}</importo>";
            $lines[] = '      <naturaIVA>N4</naturaIVA>';
            $lines[] = '    </voceSpesa>';
            $lines[] = '  </documentoSpesa>';
        }

        $lines[] = '</precompilata>';

        if ($exportedIds !== []) {
            Payment::query()->whereIn('id', $exportedIds)->update(['sts_status' => 'exported']);
        }

        AuditLog::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $request->user()?->id,
            'action' => 'sts_730_xml_exported',
            'metadata' => ['documents_count' => count($exportedIds)],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $filename = 'sistema_ts_730_'.$clinic->slug.'_'.now()->format('Ymd').'.xml';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
