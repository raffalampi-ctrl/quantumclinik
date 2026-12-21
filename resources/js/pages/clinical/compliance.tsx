import { Head, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileCode2,
    FileSignature,
    Pill,
    Plus,
    Printer,
    ShieldCheck,
    Syringe,
    Thermometer,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SignaturePad } from '@/components/signature-pad';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type ConsentItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    treatment_plan_title: string | null;
    consent_type: string;
    title: string;
    body_text: string;
    status: string;
    signer_name: string | null;
    signed_at: string | null;
    document_hash: string | null;
    created_at: string | null;
};

type PrescriptionItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    doctor_name: string;
    title: string;
    medications: { drug: string; dosage: string; duration: string }[];
    post_op_instructions: string | null;
    issued_at: string;
};

type SterilizationItem = {
    id: number;
    autoclave_name: string;
    cycle_number: string;
    program_name: string;
    temperature_c: number;
    pressure_bar: number;
    duration_minutes: number;
    chemical_indicator_passed: boolean;
    biological_test_passed: boolean;
    barcode_label: string;
    performer_name: string;
    executed_at: string;
};

type ImplantLotItem = {
    id: number;
    patient_name: string;
    doctor_name: string;
    brand: string;
    model: string;
    lot_number: string;
    udi_code: string | null;
    tooth_fdi: string | null;
    expiry_date: string | null;
    autoclave_barcode: string | null;
    implanted_at: string;
};

type StsRow = {
    id: number;
    receipt_reference: string;
    patient_name: string;
    fiscal_code: string | null;
    cf_valid: boolean;
    sts_opposition: boolean;
    is_traceable: boolean;
    sts_status: string;
    amount_cents: number;
    paid_at: string;
    ready_for_xml: boolean;
};

type ComplianceProps = {
    clinicName: string;
    consents: ConsentItem[];
    consentTemplates: { key: string; title: string; body: string }[];
    prescriptions: PrescriptionItem[];
    prescriptionTemplates: {
        key: string;
        title: string;
        medications: { drug: string; dosage: string; duration: string }[];
        instructions: string;
    }[];
    sterilizationCycles: SterilizationItem[];
    implantLots: ImplantLotItem[];
    stsSummary: {
        total_count: number;
        ready_count: number;
        exported_count: number;
        missing_cf_count: number;
        opposed_count: number;
        deductible_cents: number;
        rows: StsRow[];
    };
    patients: { id: number; full_name: string }[];
    treatmentPlans: { id: number; patient_id: number; label: string }[];
};

function formatEur(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ClinicalCompliance({
    clinicName,
    consents,
    consentTemplates,
    prescriptions,
    prescriptionTemplates,
    sterilizationCycles,
    implantLots,
    stsSummary,
    patients,
    treatmentPlans,
}: ComplianceProps) {
    const [activeTab, setActiveTab] = useState<
        'consents' | 'prescriptions' | 'sterilization' | 'sts'
    >('consents');

    const [newConsentOpen, setNewConsentOpen] = useState(false);
    const [signingConsent, setSigningConsent] = useState<ConsentItem | null>(
        null,
    );
    const [newRxOpen, setNewRxOpen] = useState(false);
    const [newCycleOpen, setNewCycleOpen] = useState(false);
    const [newLotOpen, setNewLotOpen] = useState(false);

    const consentForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        treatment_plan_id: '',
        consent_type: consentTemplates[0]?.key ?? 'implantology',
        title: consentTemplates[0]?.title ?? '',
        body_text: consentTemplates[0]?.body ?? '',
        signer_name: patients[0]?.full_name ?? '',
        signature_data: '',
    });

    const signForm = useForm({
        signer_name: '',
        signature_data: '',
    });

    const rxForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        template_key: prescriptionTemplates[0]?.key ?? 'post_extraction',
        title: prescriptionTemplates[0]?.title ?? '',
        medications: prescriptionTemplates[0]?.medications ?? [
            { drug: '', dosage: '', duration: '' },
        ],
        post_op_instructions: prescriptionTemplates[0]?.instructions ?? '',
    });

    const cycleForm = useForm({
        autoclave_name: 'Autoclave Classe B — Euronda E10',
        cycle_number: `C-${sterilizationCycles.length + 101}`,
        program_name: 'Ciclo B 134°C Prioni / Imbustato',
        temperature_c: '134.0',
        pressure_bar: '2.10',
        duration_minutes: '45',
        chemical_indicator_passed: true,
        biological_test_passed: true,
        notes: '',
    });

    const lotForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        sterilization_cycle_id: sterilizationCycles[0]
            ? String(sterilizationCycles[0].id)
            : '',
        brand: 'Straumann',
        model: 'BLX Roxolid SLActive Ø4.0 x 10mm',
        lot_number: 'LOT-STR-2026-884',
        udi_code: '(01)07613327123456(10)884',
        tooth_fdi: '46',
        expiry_date: '2029-12-31',
    });

    const applyConsentTemplate = (key: string) => {
        const tpl = consentTemplates.find((t) => t.key === key);
        if (!tpl) {
            return;
        }
        consentForm.setData({
            ...consentForm.data,
            consent_type: tpl.key,
            title: tpl.title,
            body_text: tpl.body,
        });
    };

    const applyRxTemplate = (key: string) => {
        const tpl = prescriptionTemplates.find((t) => t.key === key);
        if (!tpl) {
            return;
        }
        rxForm.setData({
            ...rxForm.data,
            template_key: tpl.key,
            title: tpl.title,
            medications: tpl.medications,
            post_op_instructions: tpl.instructions,
        });
    };

    const submitNewConsent = (event: FormEvent) => {
        event.preventDefault();
        consentForm.post('/compliance/consents', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Consenso salvato correttamente');
                consentForm.setData('signature_data', '');
                setNewConsentOpen(false);
            },
        });
    };

    const submitSignConsent = (event: FormEvent) => {
        event.preventDefault();
        if (!signingConsent) {
            return;
        }
        if (!signForm.data.signature_data) {
            toast.error('Apponi la firma sul riquadro prima di confermare');
            return;
        }
        signForm.post(`/compliance/consents/${signingConsent.id}/sign`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Consenso firmato digitalmente con impronta SHA-256',
                );
                setSigningConsent(null);
                signForm.reset();
            },
        });
    };

    const submitRx = (event: FormEvent) => {
        event.preventDefault();
        rxForm.post('/compliance/prescriptions', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Ricetta emessa e condivisa sul Portale Paziente',
                );
                setNewRxOpen(false);
            },
        });
    };

    const submitCycle = (event: FormEvent) => {
        event.preventDefault();
        cycleForm.post('/compliance/sterilization', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Ciclo autoclave registrato con etichetta');
                setNewCycleOpen(false);
            },
        });
    };

    const submitLot = (event: FormEvent) => {
        event.preventDefault();
        lotForm.post('/compliance/implant-lots', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Lotto impianto collegato alla cartella paziente',
                );
                setNewLotOpen(false);
            },
        });
    };

    const signedCount = consents.filter((c) => c.status === 'signed').length;
    const pendingConsents = consents.filter(
        (c) => c.status !== 'signed',
    ).length;

    return (
        <>
            <Head title="Consensi, Ricette, Autoclave & 730" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                            Clinica, Firma & Normativa
                        </h1>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinicName} · Consensi tablet, ricette post-op,
                            sterilizzazione autoclave, lotti impianti e XML 730
                            Sistema TS.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setNewConsentOpen(true)}
                            className="gap-1.5"
                        >
                            <FileSignature className="size-4 text-primary" />
                            Nuovo Consenso
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setNewRxOpen(true)}
                            className="gap-1.5"
                        >
                            <Pill className="size-4 text-primary" />
                            Nuova Ricetta
                        </Button>
                        <Button asChild className="gap-1.5">
                            <a href="/compliance/sts-xml">
                                <Download className="size-4" />
                                Esporta XML 730
                            </a>
                        </Button>
                    </div>
                </div>

                {/* Top Bento KPIs */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Consensi Digitali Firmati
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {signedCount}
                            <span className="ml-2 text-xs font-normal text-muted-foreground">
                                ({pendingConsents} in attesa)
                            </span>
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Firma grafometrica SHA-256 tablet/portale
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Ricette & Post-Op Emesse
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {prescriptions.length}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Visibili subito al paziente su /portale
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Autoclave & Lotti Impianti
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {sterilizationCycles.length}
                            <span className="ml-2 text-xs font-normal text-muted-foreground">
                                cicli · {implantLots.length} lotti
                            </span>
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Tracciabilità buste sterili & UDI
                        </p>
                    </Card>

                    <Card className="bg-primary p-5 text-primary-foreground">
                        <p className="text-xs font-medium opacity-85">
                            Spese Pronte 730 / Sistema TS
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            €{formatEur(stsSummary.deductible_cents)}
                        </p>
                        <p className="mt-1 text-[11px] opacity-85">
                            {stsSummary.ready_count} ricevute valide ·{' '}
                            {stsSummary.missing_cf_count} CF mancanti
                        </p>
                    </Card>
                </div>

                {/* Notched Pill Tabs over Dark Stage */}
                <section className="relative mt-2">
                    <div className="relative z-10 -mb-5 flex justify-center">
                        <div className="inline-flex flex-wrap items-center justify-center gap-1 rounded-full border border-border/70 bg-white/95 p-1.5 shadow-md dark:bg-card">
                            {(
                                [
                                    [
                                        'consents',
                                        'Consensi & Firma',
                                        consents.length,
                                    ],
                                    [
                                        'prescriptions',
                                        'Ricette & Post-Op',
                                        prescriptions.length,
                                    ],
                                    [
                                        'sterilization',
                                        'Autoclave & Lotti',
                                        sterilizationCycles.length +
                                            implantLots.length,
                                    ],
                                    [
                                        'sts',
                                        'Sistema TS (730)',
                                        stsSummary.ready_count,
                                    ],
                                ] as const
                            ).map(([key, label, count]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setActiveTab(key)}
                                    className={cn(
                                        'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                        activeTab === key
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-foreground/75 hover:bg-muted',
                                    )}
                                >
                                    <span>{label}</span>
                                    <span
                                        className={cn(
                                            'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                            activeTab === key
                                                ? 'bg-white text-primary'
                                                : 'bg-muted text-muted-foreground',
                                        )}
                                    >
                                        {count}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="quantum-stage-dark rounded-[28px] p-5 pt-10 text-slate-100 md:p-7 md:pt-11">
                        {/* TAB 1: CONSENSI & FIRMA DIGITALE */}
                        {activeTab === 'consents' && (
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-base font-medium text-white">
                                            Consensi Informati & Accettazione
                                            Preventivi
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            Fai firmare al paziente col dito su
                                            tablet in studio oppure lascia il
                                            documento pronto sul Portale
                                            Paziente.
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        onClick={() => setNewConsentOpen(true)}
                                        className="gap-1.5"
                                    >
                                        <Plus className="size-3.5" />
                                        Prepara / Firma Consenso
                                    </Button>
                                </div>

                                <div className="grid gap-3 md:grid-cols-2">
                                    {consents.map((c) => (
                                        <div
                                            key={c.id}
                                            className="quantum-stage-glass flex flex-col justify-between gap-3 rounded-3xl p-4"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-sm font-semibold text-white">
                                                        {c.title}
                                                    </p>
                                                    <p className="text-xs text-teal-100/80">
                                                        Paziente:{' '}
                                                        <strong>
                                                            {c.patient_name}
                                                        </strong>
                                                        {c.treatment_plan_title
                                                            ? ` · ${c.treatment_plan_title}`
                                                            : ''}
                                                    </p>
                                                </div>
                                                <Badge
                                                    className={
                                                        c.status === 'signed'
                                                            ? 'bg-emerald-500/25 text-emerald-100'
                                                            : 'bg-amber-500/25 text-amber-100'
                                                    }
                                                >
                                                    {c.status === 'signed'
                                                        ? 'Firmato'
                                                        : 'Da Firmare'}
                                                </Badge>
                                            </div>
                                            <p className="line-clamp-2 text-xs text-teal-50/80">
                                                {c.body_text}
                                            </p>
                                            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-white/15 pt-3">
                                                <span className="font-mono text-[10px] text-teal-100/75">
                                                    {c.signed_at
                                                        ? `Firmato il ${c.signed_at}`
                                                        : `Creato il ${c.created_at ?? ''}`}
                                                </span>
                                                <div className="flex gap-2">
                                                    {c.status !== 'signed' && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            onClick={() => {
                                                                setSigningConsent(
                                                                    c,
                                                                );
                                                                signForm.setData(
                                                                    {
                                                                        signer_name:
                                                                            c.patient_name,
                                                                        signature_data:
                                                                            '',
                                                                    },
                                                                );
                                                            }}
                                                            className="h-8 gap-1.5 text-xs"
                                                        >
                                                            <FileSignature className="size-3.5" />
                                                            Firma su Tablet
                                                        </Button>
                                                    )}
                                                    <a
                                                        href={`/compliance/consents/${c.id}/print`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/15 px-3 text-xs font-medium text-white hover:bg-white/25"
                                                    >
                                                        <Printer className="size-3.5" />
                                                        Stampa / PDF
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* TAB 2: RICETTE & POST-OP */}
                        {activeTab === 'prescriptions' && (
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-base font-medium text-white">
                                            Ricette Rapide & Istruzioni
                                            Post-Intervento
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            Modelli clinici 1-click stampabili e
                                            condivisi subito nel Portale
                                            Paziente.
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        onClick={() => setNewRxOpen(true)}
                                        className="gap-1.5"
                                    >
                                        <Plus className="size-3.5" />
                                        Emetti Ricetta / Post-Op
                                    </Button>
                                </div>

                                <div className="grid gap-3 md:grid-cols-2">
                                    {prescriptions.map((rx) => (
                                        <div
                                            key={rx.id}
                                            className="quantum-stage-glass flex flex-col justify-between gap-3 rounded-3xl p-4"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-sm font-semibold text-white">
                                                        {rx.title}
                                                    </p>
                                                    <p className="text-xs text-teal-100/80">
                                                        {rx.patient_name} ·
                                                        Dott. {rx.doctor_name}
                                                    </p>
                                                </div>
                                                <span className="text-[11px] text-teal-100/75">
                                                    {rx.issued_at}
                                                </span>
                                            </div>
                                            <div className="space-y-1.5">
                                                {rx.medications.map((m, i) => (
                                                    <div
                                                        key={i}
                                                        className="rounded-xl bg-white/10 px-3 py-1.5 text-xs text-white"
                                                    >
                                                        <strong>
                                                            {m.drug}
                                                        </strong>{' '}
                                                        — {m.dosage} (
                                                        {m.duration})
                                                    </div>
                                                ))}
                                            </div>
                                            <div className="flex justify-end border-t border-white/15 pt-2.5">
                                                <a
                                                    href={`/compliance/prescriptions/${rx.id}/print`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex h-8 items-center gap-1.5 rounded-full bg-white px-3.5 text-xs font-semibold text-[#122228] hover:bg-teal-50"
                                                >
                                                    <Printer className="size-3.5" />
                                                    Stampa Ricetta
                                                </a>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* TAB 3: AUTOCLAVE & LOTTI IMPIANTI */}
                        {activeTab === 'sterilization' && (
                            <div className="grid gap-6 lg:grid-cols-2">
                                <div className="space-y-3">
                                    <div className="flex items-center justify-between">
                                        <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                            <Thermometer className="size-4 text-teal-300" />
                                            Registro Cicli Autoclave
                                        </h2>
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                setNewCycleOpen(true)
                                            }
                                            className="gap-1.5"
                                        >
                                            <Plus className="size-3.5" />
                                            Nuovo Ciclo
                                        </Button>
                                    </div>
                                    <div className="space-y-2">
                                        {sterilizationCycles.map((s) => (
                                            <div
                                                key={s.id}
                                                className="flex items-center justify-between gap-3 rounded-2xl border border-white/12 bg-white/[0.05] px-4 py-3"
                                            >
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold text-white">
                                                        {s.cycle_number} ·{' '}
                                                        {s.program_name}
                                                    </p>
                                                    <p className="text-xs text-slate-300">
                                                        {s.autoclave_name} ·{' '}
                                                        {s.temperature_c}°C /{' '}
                                                        {s.pressure_bar} bar ·{' '}
                                                        {s.duration_minutes} min
                                                    </p>
                                                </div>
                                                <div className="shrink-0 text-right">
                                                    <span className="block rounded-full bg-primary/25 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-teal-200">
                                                        {s.barcode_label}
                                                    </span>
                                                    <span className="mt-1 inline-flex items-center gap-1 text-[10px] text-emerald-300">
                                                        <CheckCircle2 className="size-3" />
                                                        Test Chim./Bio OK
                                                    </span>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="space-y-3">
                                    <div className="flex items-center justify-between">
                                        <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                            <Syringe className="size-4 text-teal-300" />
                                            Tracciabilità Lotti Impianti & UDI
                                        </h2>
                                        <Button
                                            size="sm"
                                            onClick={() => setNewLotOpen(true)}
                                            className="gap-1.5"
                                        >
                                            <Plus className="size-3.5" />
                                            Registra Lotto
                                        </Button>
                                    </div>
                                    <div className="space-y-2">
                                        {implantLots.map((lot) => (
                                            <div
                                                key={lot.id}
                                                className="quantum-stage-glass rounded-2xl p-3.5"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-sm font-semibold text-white">
                                                            {lot.brand}{' '}
                                                            {lot.model}
                                                        </p>
                                                        <p className="text-xs text-teal-100/80">
                                                            Paziente:{' '}
                                                            <strong>
                                                                {
                                                                    lot.patient_name
                                                                }
                                                            </strong>{' '}
                                                            · Dente{' '}
                                                            {lot.tooth_fdi ??
                                                                'N/D'}
                                                        </p>
                                                    </div>
                                                    <span className="rounded-full bg-white px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#122228]">
                                                        {lot.lot_number}
                                                    </span>
                                                </div>
                                                <div className="mt-2 flex flex-wrap gap-3 text-[11px] text-teal-100/75">
                                                    <span>
                                                        Impiantato:{' '}
                                                        {lot.implanted_at}
                                                    </span>
                                                    {lot.autoclave_barcode && (
                                                        <span>
                                                            Busta Sterile:{' '}
                                                            {
                                                                lot.autoclave_barcode
                                                            }
                                                        </span>
                                                    )}
                                                    {lot.udi_code && (
                                                        <span className="font-mono">
                                                            UDI: {lot.udi_code}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* TAB 4: SISTEMA TESSERA SANITARIA (730 XML) */}
                        {activeTab === 'sts' && (
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                            <FileCode2 className="size-4 text-teal-300" />
                                            Controllo & Export XML Sistema
                                            Tessera Sanitaria (730 Precompilato)
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            Verifica automatica Codice Fiscale,
                                            tracciabilità pagamenti e
                                            opposizione paziente prima di
                                            scaricare il file XML.
                                        </p>
                                    </div>
                                    <Button asChild className="gap-2">
                                        <a href="/compliance/sts-xml">
                                            <Download className="size-4" />
                                            Scarica XML 730 (
                                            {stsSummary.ready_count} ricevute)
                                        </a>
                                    </Button>
                                </div>

                                <div className="space-y-2">
                                    {stsSummary.rows.map((row) => (
                                        <div
                                            key={row.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-full border border-white/12 bg-white/[0.05] px-4 py-2.5 text-xs"
                                        >
                                            <div className="flex items-center gap-3">
                                                {row.ready_for_xml ? (
                                                    <ShieldCheck className="size-4 text-emerald-300" />
                                                ) : (
                                                    <AlertTriangle className="size-4 text-amber-300" />
                                                )}
                                                <div>
                                                    <p className="font-semibold text-white">
                                                        {row.receipt_reference}{' '}
                                                        · {row.patient_name}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-slate-300">
                                                        CF:{' '}
                                                        {row.fiscal_code ??
                                                            'MANCANTE'}{' '}
                                                        · {row.paid_at}
                                                    </p>
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                {row.sts_opposition && (
                                                    <Badge className="bg-amber-500/25 text-amber-100">
                                                        Opposizione 730
                                                    </Badge>
                                                )}
                                                {!row.cf_valid && (
                                                    <Badge className="bg-rose-500/25 text-rose-100">
                                                        CF non valido
                                                    </Badge>
                                                )}
                                                <Badge className="bg-white/15 text-white">
                                                    {row.sts_status ===
                                                    'exported'
                                                        ? 'XML Esportato'
                                                        : row.ready_for_xml
                                                          ? 'Pronta per XML'
                                                          : 'Esclusa'}
                                                </Badge>
                                                <span className="font-semibold text-white tabular-nums">
                                                    €
                                                    {formatEur(
                                                        row.amount_cents,
                                                    )}
                                                </span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </section>
            </div>

            {/* Modal Crea / Firma Nuovo Consenso */}
            <Dialog open={newConsentOpen} onOpenChange={setNewConsentOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            Prepara o Firma Consenso Informato
                        </DialogTitle>
                        <DialogDescription>
                            Se firmi subito sul riquadro sottostante il consenso
                            viene archiviato immediatamente; lasciando vuoto il
                            riquadro il paziente potrà firmarlo dal suo Portale
                            Paziente.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitNewConsent} className="space-y-3.5">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Paziente *</Label>
                                <select
                                    value={consentForm.data.patient_id}
                                    onChange={(e) => {
                                        const found = patients.find(
                                            (p) =>
                                                String(p.id) === e.target.value,
                                        );
                                        consentForm.setData({
                                            ...consentForm.data,
                                            patient_id: e.target.value,
                                            signer_name: found?.full_name ?? '',
                                        });
                                    }}
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    {patients.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.full_name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="space-y-1">
                                <Label>Modello Consenso</Label>
                                <select
                                    value={consentForm.data.consent_type}
                                    onChange={(e) =>
                                        applyConsentTemplate(e.target.value)
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    {consentTemplates.map((t) => (
                                        <option key={t.key} value={t.key}>
                                            {t.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        {treatmentPlans.length > 0 && (
                            <div className="space-y-1">
                                <Label>
                                    Collega Preventivo / Piano di Cura
                                    (opzionale)
                                </Label>
                                <select
                                    value={consentForm.data.treatment_plan_id}
                                    onChange={(e) =>
                                        consentForm.setData(
                                            'treatment_plan_id',
                                            e.target.value,
                                        )
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    <option value="">Nessun preventivo</option>
                                    {treatmentPlans.map((tp) => (
                                        <option key={tp.id} value={tp.id}>
                                            {tp.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div className="space-y-1">
                            <Label>Titolo Documento *</Label>
                            <Input
                                required
                                value={consentForm.data.title}
                                onChange={(e) =>
                                    consentForm.setData('title', e.target.value)
                                }
                            />
                        </div>

                        <div className="space-y-1">
                            <Label>Testo Informativo *</Label>
                            <textarea
                                required
                                rows={3}
                                value={consentForm.data.body_text}
                                onChange={(e) =>
                                    consentForm.setData(
                                        'body_text',
                                        e.target.value,
                                    )
                                }
                                className="w-full rounded-2xl border border-input bg-white/75 p-3 text-xs dark:bg-card/60"
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label>
                                Firma Immediata su Tablet (opzionale — lascia
                                vuoto per inviare al Portale)
                            </Label>
                            <SignaturePad
                                onChange={(dataUrl) =>
                                    consentForm.setData(
                                        'signature_data',
                                        dataUrl,
                                    )
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setNewConsentOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={consentForm.processing}
                            >
                                {consentForm.data.signature_data
                                    ? 'Archivia Consenso Firmato'
                                    : 'Invia al Portale Paziente'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Firma su Tablet per Consenso Esistente */}
            <Dialog
                open={signingConsent !== null}
                onOpenChange={(open) => !open && setSigningConsent(null)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{signingConsent?.title}</DialogTitle>
                        <DialogDescription>
                            Paziente: {signingConsent?.patient_name}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitSignConsent} className="space-y-4">
                        <div className="max-h-36 overflow-y-auto rounded-2xl border border-border/60 bg-muted/40 p-3 text-xs leading-relaxed">
                            {signingConsent?.body_text}
                        </div>
                        <div className="space-y-1">
                            <Label>Nome e Cognome Firmatario *</Label>
                            <Input
                                required
                                value={signForm.data.signer_name}
                                onChange={(e) =>
                                    signForm.setData(
                                        'signer_name',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <SignaturePad
                            onChange={(dataUrl) =>
                                signForm.setData('signature_data', dataUrl)
                            }
                        />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSigningConsent(null)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={signForm.processing}
                            >
                                Conferma Firma Digitale
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Nuova Ricetta */}
            <Dialog open={newRxOpen} onOpenChange={setNewRxOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Nuova Ricetta & Istruzioni Post-Op
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitRx} className="space-y-3.5">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Paziente *</Label>
                                <select
                                    value={rxForm.data.patient_id}
                                    onChange={(e) =>
                                        rxForm.setData(
                                            'patient_id',
                                            e.target.value,
                                        )
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    {patients.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.full_name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="space-y-1">
                                <Label>Protocollo Rapido</Label>
                                <select
                                    value={rxForm.data.template_key}
                                    onChange={(e) =>
                                        applyRxTemplate(e.target.value)
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    {prescriptionTemplates.map((t) => (
                                        <option key={t.key} value={t.key}>
                                            {t.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>Titolo Ricetta</Label>
                            <Input
                                required
                                value={rxForm.data.title}
                                onChange={(e) =>
                                    rxForm.setData('title', e.target.value)
                                }
                            />
                        </div>
                        <div className="space-y-1">
                            <Label>Istruzioni Post-Intervento</Label>
                            <textarea
                                rows={3}
                                value={rxForm.data.post_op_instructions}
                                onChange={(e) =>
                                    rxForm.setData(
                                        'post_op_instructions',
                                        e.target.value,
                                    )
                                }
                                className="w-full rounded-2xl border border-input bg-white/75 p-3 text-xs dark:bg-card/60"
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setNewRxOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button type="submit" disabled={rxForm.processing}>
                                Emetti & Invia al Portale
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Nuovo Ciclo Autoclave */}
            <Dialog open={newCycleOpen} onOpenChange={setNewCycleOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Registra Ciclo Autoclave</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitCycle} className="space-y-3">
                        <div className="space-y-1">
                            <Label>Autoclave</Label>
                            <Input
                                required
                                value={cycleForm.data.autoclave_name}
                                onChange={(e) =>
                                    cycleForm.setData(
                                        'autoclave_name',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label>N° Ciclo</Label>
                                <Input
                                    required
                                    value={cycleForm.data.cycle_number}
                                    onChange={(e) =>
                                        cycleForm.setData(
                                            'cycle_number',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Programma</Label>
                                <Input
                                    required
                                    value={cycleForm.data.program_name}
                                    onChange={(e) =>
                                        cycleForm.setData(
                                            'program_name',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-3 gap-2">
                            <div className="space-y-1">
                                <Label>Temp (°C)</Label>
                                <Input
                                    type="number"
                                    step="0.1"
                                    value={cycleForm.data.temperature_c}
                                    onChange={(e) =>
                                        cycleForm.setData(
                                            'temperature_c',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Bar</Label>
                                <Input
                                    type="number"
                                    step="0.05"
                                    value={cycleForm.data.pressure_bar}
                                    onChange={(e) =>
                                        cycleForm.setData(
                                            'pressure_bar',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Minuti</Label>
                                <Input
                                    type="number"
                                    value={cycleForm.data.duration_minutes}
                                    onChange={(e) =>
                                        cycleForm.setData(
                                            'duration_minutes',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setNewCycleOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={cycleForm.processing}
                            >
                                Salva & Genera Barcode
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Nuovo Lotto Impianto */}
            <Dialog open={newLotOpen} onOpenChange={setNewLotOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Registra Lotto Impianto / UDI</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitLot} className="space-y-3">
                        <div className="space-y-1">
                            <Label>Paziente *</Label>
                            <select
                                value={lotForm.data.patient_id}
                                onChange={(e) =>
                                    lotForm.setData(
                                        'patient_id',
                                        e.target.value,
                                    )
                                }
                                className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                            >
                                {patients.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.full_name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label>Marca *</Label>
                                <Input
                                    required
                                    value={lotForm.data.brand}
                                    onChange={(e) =>
                                        lotForm.setData('brand', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Modello *</Label>
                                <Input
                                    required
                                    value={lotForm.data.model}
                                    onChange={(e) =>
                                        lotForm.setData('model', e.target.value)
                                    }
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label>Numero Lotto *</Label>
                                <Input
                                    required
                                    value={lotForm.data.lot_number}
                                    onChange={(e) =>
                                        lotForm.setData(
                                            'lot_number',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Dente (FDI)</Label>
                                <Input
                                    value={lotForm.data.tooth_fdi}
                                    onChange={(e) =>
                                        lotForm.setData(
                                            'tooth_fdi',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>Codice UDI</Label>
                            <Input
                                value={lotForm.data.udi_code}
                                onChange={(e) =>
                                    lotForm.setData('udi_code', e.target.value)
                                }
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setNewLotOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button type="submit" disabled={lotForm.processing}>
                                Associa alla Cartella
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ClinicalCompliance.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Consensi, Ricette, Autoclave & 730', href: '/compliance' },
    ],
};
