import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowUpRight,
    CheckCircle2,
    Download,
    FileCheck2,
    FileSpreadsheet,
    FlaskConical,
    Plus,
    Printer,
    Search,
    Upload,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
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

type LabOrderItem = {
    id: number;
    order_code: string;
    clinic_name: string;
    lab_name: string;
    lab_clinic_id: number | null;
    patient_id: number;
    patient_name: string;
    doctor_name: string;
    work_type: string;
    teeth_fdi: string | null;
    shade_vita: string | null;
    material: string | null;
    status: string;
    status_label: string;
    try_in_date: string | null;
    due_date: string | null;
    price_cents: number;
    notes: string | null;
    has_attachment: boolean;
    attachment_name: string | null;
    mdr_udi_lot: string | null;
    mdr_conformity_issued_at: string | null;
    quantum_invoice_number: string | null;
    created_at: string | null;
};

type LabOrdersProps = {
    clinic: {
        id: number;
        name: string;
        is_lab: boolean;
    };
    stats: {
        total_orders: number;
        in_production: number;
        mdr_issued: number;
        total_value_cents: number;
    };
    partnerLabs: { id: number; name: string; city: string | null }[];
    patients: { id: number; full_name: string }[];
    orders: LabOrderItem[];
};

const WORKFLOW_STEPS = [
    { key: 'requested', label: 'Prescrizione' },
    { key: 'received', label: 'Ricevuta' },
    { key: 'cad_cam', label: 'CAD/CAM' },
    { key: 'ceramic', label: 'Ceramica' },
    { key: 'quality_check', label: 'Test MDR' },
    { key: 'shipped', label: 'Spedita' },
    { key: 'delivered', label: 'Consegnata' },
] as const;

function formatEur(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ReceptionLabOrders({
    clinic,
    stats,
    partnerLabs,
    patients,
    orders,
}: LabOrdersProps) {
    const [tab, setTab] = useState<'all' | 'active' | 'done'>('all');
    const [search, setSearch] = useState('');
    const [selectedId, setSelectedId] = useState<number | null>(
        orders[0]?.id ?? null,
    );
    const [createOpen, setCreateOpen] = useState(false);

    const form = useForm<{
        patient_id: string;
        lab_clinic_id: string;
        lab_name: string;
        work_type: string;
        teeth_fdi: string;
        shade_vita: string;
        material: string;
        try_in_date: string;
        due_date: string;
        price_eur: string;
        notes: string;
        attachment: File | null;
    }>({
        patient_id: patients[0] ? String(patients[0].id) : '',
        lab_clinic_id: partnerLabs[0] ? String(partnerLabs[0].id) : '',
        lab_name: partnerLabs[0]?.name ?? 'Laboratorio Odontotecnico Partner',
        work_type: 'Corona Zirconia CAD/CAM',
        teeth_fdi: '14',
        shade_vita: 'A2',
        material: 'Zirconia Multilayer 1200 MPa',
        try_in_date: '',
        due_date: '',
        price_eur: '280.00',
        notes: '',
        attachment: null,
    });

    const filteredOrders = useMemo(() => {
        const needle = search.trim().toLowerCase();
        return orders.filter((order) => {
            if (tab === 'active' && order.status === 'delivered') {
                return false;
            }
            if (tab === 'done' && order.status !== 'delivered') {
                return false;
            }
            if (needle !== '') {
                const hay =
                    `${order.order_code} ${order.patient_name} ${order.work_type} ${order.lab_name} ${order.teeth_fdi ?? ''}`.toLowerCase();
                if (!hay.includes(needle)) {
                    return false;
                }
            }
            return true;
        });
    }, [orders, tab, search]);

    const selected =
        filteredOrders.find((o) => o.id === selectedId) ??
        filteredOrders[0] ??
        null;

    const handleCreate = (event: FormEvent) => {
        event.preventDefault();
        form.post('/lab-orders', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Prescrizione protesica creata e inviata al lab');
                setCreateOpen(false);
                form.reset('notes', 'attachment');
            },
        });
    };

    const advanceStatus = (orderId: number, nextStatus: string) => {
        router.patch(
            `/lab-orders/${orderId}/status`,
            { status: nextStatus },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Stato lavorazione aggiornato'),
            },
        );
    };

    const issueMdr = (orderId: number) => {
        router.post(
            `/lab-orders/${orderId}/mdr`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Dichiarazione di Conformità MDR (UE 2017/745) emessa',
                    ),
            },
        );
    };

    const emitB2bInvoice = (orderId: number) => {
        router.post(
            `/lab-orders/${orderId}/invoice`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Fattura B2B (IVA 4%) generata su FatturaQuantum',
                    ),
            },
        );
    };

    return (
        <>
            <Head title="Laboratorio Protesico & MDR" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                            Laboratorio Protesico
                        </h1>
                        <Badge
                            variant="outline"
                            className="border-primary/35 bg-primary/10 text-primary"
                        >
                            {clinic.is_lab
                                ? 'Vista Laboratorio CAD/CAM'
                                : 'Ponte Studio ↔ Laboratorio · MDR 2017/745'}
                        </Badge>
                    </div>

                    <Button
                        onClick={() => setCreateOpen(true)}
                        className="h-10 gap-2 px-5"
                    >
                        <Plus className="size-4" />
                        Nuova Prescrizione Protesica
                    </Button>
                </div>

                {/* Top Bento Summary */}
                <div className="grid gap-4 lg:grid-cols-12">
                    <Card className="justify-between gap-5 p-6 lg:col-span-8">
                        <div className="grid gap-6 sm:grid-cols-3">
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Commesse Totali
                                </p>
                                <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                                    {stats.total_orders}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    {stats.in_production} in produzione attiva
                                </p>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Conformità MDR 2017/745
                                </p>
                                <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                                    {stats.mdr_issued}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Dispositivi su misura certificati
                                </p>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Valore Lavorazioni
                                </p>
                                <p className="mt-1.5 text-2xl font-semibold tabular-nums md:text-[28px]">
                                    <span className="mr-0.5 font-normal text-muted-foreground">
                                        €
                                    </span>
                                    {formatEur(stats.total_value_cents)}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Fatturabili B2B 4% su FatturaQuantum
                                </p>
                            </div>
                        </div>

                        <div className="space-y-2">
                            <div className="grid grid-cols-4 text-[11px] font-medium text-muted-foreground">
                                <span>Prescrizione & STL</span>
                                <span>CAD/CAM & Ceramica</span>
                                <span>Certificato MDR</span>
                                <span className="text-right">
                                    FatturaQuantum B2B
                                </span>
                            </div>
                            <div className="h-2.5 w-full rounded-full bg-muted/80">
                                <div
                                    className="quantum-timeline-hatch h-full rounded-full"
                                    style={{
                                        width: `${Math.max(20, stats.total_orders > 0 ? Math.round((stats.mdr_issued / stats.total_orders) * 100) : 25)}%`,
                                    }}
                                />
                            </div>
                        </div>
                    </Card>

                    <Card className="justify-between gap-4 p-6 lg:col-span-4">
                        <div className="flex items-start justify-between">
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Laboratori Connessi sulla Rete
                                </p>
                                <p className="mt-1 text-xl font-semibold">
                                    {partnerLabs.length} istituti CAD/CAM
                                </p>
                            </div>
                            <span className="quantum-circle-btn inline-flex size-9 items-center justify-center rounded-full text-primary">
                                <FlaskConical className="size-4" />
                            </span>
                        </div>
                        <div className="space-y-1.5">
                            {partnerLabs.map((lab) => (
                                <div
                                    key={lab.id}
                                    className="flex items-center justify-between rounded-2xl border border-border/60 bg-background/70 px-3.5 py-2 text-xs"
                                >
                                    <span className="font-semibold">
                                        {lab.name}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {lab.city ?? 'Italia'}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </Card>
                </div>

                {/* Search bar */}
                <div className="flex flex-wrap items-center justify-between gap-3 px-1">
                    <p className="text-xs text-muted-foreground">
                        Seleziona una commessa per aggiornare lo stato
                        lavorazione, stampare la dichiarazione MDR o emettere
                        fattura B2B.
                    </p>
                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-3.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cerca codice, paziente, dente..."
                            className="h-9 pl-9 text-xs"
                        />
                    </div>
                </div>

                {/* Dark Petrol Master-Detail Stage */}
                <section className="relative mt-2">
                    <div className="relative z-10 -mb-5 flex justify-center">
                        <div className="inline-flex items-center gap-1 rounded-full border border-border/70 bg-white/95 p-1.5 shadow-md dark:bg-card">
                            {(
                                [
                                    ['all', 'Tutte', orders.length],
                                    [
                                        'active',
                                        'In Lavorazione',
                                        orders.filter(
                                            (o) => o.status !== 'delivered',
                                        ).length,
                                    ],
                                    [
                                        'done',
                                        'Consegnate',
                                        orders.filter(
                                            (o) => o.status === 'delivered',
                                        ).length,
                                    ],
                                ] as const
                            ).map(([key, label, count]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setTab(key)}
                                    className={cn(
                                        'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                        tab === key
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-foreground/75 hover:bg-muted',
                                    )}
                                >
                                    <span>{label}</span>
                                    <span
                                        className={cn(
                                            'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                            tab === key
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
                        <div className="grid gap-6 lg:grid-cols-12">
                            <div className="flex flex-col gap-2.5 lg:col-span-5">
                                <h2 className="px-1 text-base font-medium text-white">
                                    Commesse Protesiche ({filteredOrders.length}
                                    )
                                </h2>

                                {filteredOrders.length === 0 ? (
                                    <div className="rounded-3xl border border-dashed border-white/15 bg-white/[0.03] p-8 text-center text-xs text-slate-300">
                                        Nessuna prescrizione protesica in questa
                                        vista.
                                    </div>
                                ) : (
                                    <div className="flex max-h-[460px] flex-col gap-2 overflow-y-auto pr-1">
                                        {filteredOrders.map((order) => {
                                            const active =
                                                selected?.id === order.id;
                                            return (
                                                <button
                                                    key={order.id}
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedId(order.id)
                                                    }
                                                    className={cn(
                                                        'flex w-full items-center justify-between gap-3 rounded-full border px-4 py-2.5 text-left transition',
                                                        active
                                                            ? 'border-teal-300/50 bg-[#568992]/85 text-white shadow-md'
                                                            : 'border-white/10 bg-white/[0.04] text-slate-200 hover:bg-white/[0.08]',
                                                    )}
                                                >
                                                    <div className="min-w-0">
                                                        <p className="truncate text-sm font-semibold">
                                                            {order.order_code} ·{' '}
                                                            {order.work_type}
                                                        </p>
                                                        <p
                                                            className={cn(
                                                                'truncate text-[11px]',
                                                                active
                                                                    ? 'text-teal-50/90'
                                                                    : 'text-slate-400',
                                                            )}
                                                        >
                                                            {order.patient_name}{' '}
                                                            · Denti{' '}
                                                            {order.teeth_fdi ??
                                                                'N/D'}{' '}
                                                            ·{' '}
                                                            {order.shade_vita ??
                                                                'Vita'}
                                                        </p>
                                                    </div>
                                                    <div className="flex shrink-0 items-center gap-2">
                                                        <span
                                                            className={cn(
                                                                'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                                                active
                                                                    ? 'bg-white text-[#122228]'
                                                                    : 'bg-white/10 text-teal-100',
                                                            )}
                                                        >
                                                            {order.status_label}
                                                        </span>
                                                    </div>
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>

                            <div className="lg:col-span-7">
                                <div className="quantum-stage-glass flex h-full flex-col justify-between gap-5 rounded-[24px] p-5 md:p-6">
                                    {selected ? (
                                        <>
                                            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-white/15 pb-4">
                                                <div>
                                                    <p className="text-[11px] text-teal-100/80">
                                                        {selected.clinic_name} →{' '}
                                                        {selected.lab_name}
                                                    </p>
                                                    <h3 className="mt-1 text-xl font-semibold text-white">
                                                        {selected.order_code} ·{' '}
                                                        {selected.work_type}
                                                    </h3>
                                                    <p className="text-xs text-teal-50/85">
                                                        Paziente:{' '}
                                                        <strong>
                                                            {
                                                                selected.patient_name
                                                            }
                                                        </strong>{' '}
                                                        · Dott.{' '}
                                                        {selected.doctor_name}
                                                    </p>
                                                </div>

                                                <div className="text-right">
                                                    <p className="text-lg font-semibold text-white tabular-nums">
                                                        €
                                                        {formatEur(
                                                            selected.price_cents,
                                                        )}
                                                    </p>
                                                    <p className="text-[11px] text-teal-100/80">
                                                        Consegna:{' '}
                                                        {selected.due_date ??
                                                            'Da concordare'}
                                                    </p>
                                                </div>
                                            </div>

                                            {/* 4 Bento Detail Sub-Cards */}
                                            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                                <div className="rounded-2xl border border-white/20 bg-white/12 p-3.5">
                                                    <div className="flex items-center justify-between text-[11px] text-teal-100/80">
                                                        <span>Denti FDI</span>
                                                        <ArrowUpRight className="size-3.5" />
                                                    </div>
                                                    <p className="mt-3 text-base font-semibold text-white">
                                                        {selected.teeth_fdi ??
                                                            '—'}
                                                    </p>
                                                    <p className="text-[11px] text-teal-100/75">
                                                        Colore Vita:{' '}
                                                        {selected.shade_vita ??
                                                            '—'}
                                                    </p>
                                                </div>

                                                <div className="rounded-2xl border border-white/20 bg-white/12 p-3.5">
                                                    <div className="flex items-center justify-between text-[11px] text-teal-100/80">
                                                        <span>Materiale</span>
                                                        <ArrowUpRight className="size-3.5" />
                                                    </div>
                                                    <p className="mt-3 text-xs font-semibold text-white">
                                                        {selected.material ??
                                                            'Zirconia CAD/CAM'}
                                                    </p>
                                                    <p className="mt-1 text-[11px] text-teal-100/75">
                                                        Prova:{' '}
                                                        {selected.try_in_date ??
                                                            'Diretta'}
                                                    </p>
                                                </div>

                                                <div className="rounded-2xl border border-white/20 bg-white/12 p-3.5">
                                                    <div className="flex items-center justify-between text-[11px] text-teal-100/80">
                                                        <span>
                                                            Conformità MDR
                                                        </span>
                                                        <FileCheck2 className="size-3.5" />
                                                    </div>
                                                    <p className="mt-3 font-mono text-xs font-semibold text-white">
                                                        {selected.mdr_udi_lot ??
                                                            'Non emessa'}
                                                    </p>
                                                    <p className="mt-1 text-[11px] text-teal-100/75">
                                                        {selected.mdr_conformity_issued_at
                                                            ? 'Certificata UE 2017/745'
                                                            : 'In attesa emissione'}
                                                    </p>
                                                </div>

                                                <div className="rounded-2xl border border-white/20 bg-white/12 p-3.5">
                                                    <div className="flex items-center justify-between text-[11px] text-teal-100/80">
                                                        <span>
                                                            FatturaQuantum
                                                        </span>
                                                        <FileSpreadsheet className="size-3.5" />
                                                    </div>
                                                    <p className="mt-3 text-xs font-semibold text-white">
                                                        {selected.quantum_invoice_number ??
                                                            'Da fatturare'}
                                                    </p>
                                                    <p className="mt-1 text-[11px] text-teal-100/75">
                                                        B2B TD01 · IVA 4%
                                                    </p>
                                                </div>
                                            </div>

                                            {/* Interactive Workflow Stepper */}
                                            <div className="space-y-2">
                                                <p className="text-[11px] font-medium text-teal-100/80">
                                                    Avanzamento Lavorazione
                                                    (clicca uno step per
                                                    aggiornare):
                                                </p>
                                                <div className="flex flex-wrap gap-1.5">
                                                    {WORKFLOW_STEPS.map(
                                                        (step) => {
                                                            const isCurrent =
                                                                selected.status ===
                                                                step.key;
                                                            return (
                                                                <button
                                                                    key={
                                                                        step.key
                                                                    }
                                                                    type="button"
                                                                    onClick={() =>
                                                                        advanceStatus(
                                                                            selected.id,
                                                                            step.key,
                                                                        )
                                                                    }
                                                                    className={cn(
                                                                        'rounded-full px-3 py-1 text-[11px] font-medium transition',
                                                                        isCurrent
                                                                            ? 'bg-primary text-primary-foreground shadow-sm'
                                                                            : 'bg-white/10 text-teal-50 hover:bg-white/20',
                                                                    )}
                                                                >
                                                                    {step.label}
                                                                </button>
                                                            );
                                                        },
                                                    )}
                                                </div>
                                            </div>

                                            {selected.notes && (
                                                <p className="rounded-2xl bg-black/15 px-3.5 py-2.5 text-xs text-teal-50/90">
                                                    Note cliniche:{' '}
                                                    {selected.notes}
                                                </p>
                                            )}

                                            {/* Action Bar */}
                                            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-white/15 pt-4">
                                                <div className="flex flex-wrap gap-2">
                                                    {selected.has_attachment && (
                                                        <a
                                                            href={`/lab-orders/${selected.id}/attachment`}
                                                            className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-2 text-xs font-medium text-white hover:bg-white/25"
                                                        >
                                                            <Download className="size-3.5" />
                                                            STL / Allegato
                                                        </a>
                                                    )}
                                                    {selected.mdr_conformity_issued_at ? (
                                                        <a
                                                            href={`/lab-orders/${selected.id}/mdr-certificate`}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#122228] hover:bg-teal-50"
                                                        >
                                                            <Printer className="size-3.5" />
                                                            Stampa Certificato
                                                            MDR
                                                        </a>
                                                    ) : (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="secondary"
                                                            onClick={() =>
                                                                issueMdr(
                                                                    selected.id,
                                                                )
                                                            }
                                                            className="gap-1.5"
                                                        >
                                                            <FileCheck2 className="size-3.5" />
                                                            Emetti Conformità
                                                            MDR
                                                        </Button>
                                                    )}
                                                </div>

                                                {selected.quantum_invoice_number ? (
                                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-4 py-2 text-xs font-semibold text-emerald-100">
                                                        <CheckCircle2 className="size-3.5" />
                                                        Fatturata:{' '}
                                                        {
                                                            selected.quantum_invoice_number
                                                        }
                                                    </span>
                                                ) : (
                                                    <Button
                                                        type="button"
                                                        onClick={() =>
                                                            emitB2bInvoice(
                                                                selected.id,
                                                            )
                                                        }
                                                        className="gap-1.5"
                                                    >
                                                        <FileSpreadsheet className="size-3.5" />
                                                        Fattura B2B su
                                                        FatturaQuantum
                                                    </Button>
                                                )}
                                            </div>
                                        </>
                                    ) : (
                                        <p className="py-12 text-center text-sm text-teal-100/80">
                                            Seleziona o crea una prescrizione
                                            protesica per gestire il flusso con
                                            il laboratorio.
                                        </p>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {/* Modal Nuova Prescrizione Protesica */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent className="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            Nuova Prescrizione Protesica Digitale
                        </DialogTitle>
                        <DialogDescription>
                            Invia specifiche denti, colore scala Vita, materiale
                            e file STL/foto al laboratorio odontotecnico.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleCreate} className="space-y-3.5">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Paziente *</Label>
                                <select
                                    required
                                    value={form.data.patient_id}
                                    onChange={(e) =>
                                        form.setData(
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
                                <Label>Laboratorio Destinatario</Label>
                                <select
                                    value={form.data.lab_clinic_id}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        const found = partnerLabs.find(
                                            (l) => String(l.id) === val,
                                        );
                                        form.setData({
                                            ...form.data,
                                            lab_clinic_id: val,
                                            lab_name:
                                                found?.name ??
                                                form.data.lab_name,
                                        });
                                    }}
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    <option value="">
                                        Laboratorio Esterno (manuale)
                                    </option>
                                    {partnerLabs.map((l) => (
                                        <option key={l.id} value={l.id}>
                                            {l.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Tipologia Lavorazione *</Label>
                                <Input
                                    required
                                    value={form.data.work_type}
                                    onChange={(e) =>
                                        form.setData(
                                            'work_type',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Corona Zirconia, Ponte, Bite..."
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Materiale</Label>
                                <Input
                                    value={form.data.material}
                                    onChange={(e) =>
                                        form.setData('material', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="space-y-1">
                                <Label>Denti (FDI)</Label>
                                <Input
                                    value={form.data.teeth_fdi}
                                    onChange={(e) =>
                                        form.setData(
                                            'teeth_fdi',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="14, 15"
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Colore Scala Vita</Label>
                                <Input
                                    value={form.data.shade_vita}
                                    onChange={(e) =>
                                        form.setData(
                                            'shade_vita',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="A2"
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Compenso Lab (€) *</Label>
                                <Input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    value={form.data.price_eur}
                                    onChange={(e) =>
                                        form.setData(
                                            'price_eur',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Data Prova</Label>
                                <Input
                                    type="date"
                                    value={form.data.try_in_date}
                                    onChange={(e) =>
                                        form.setData(
                                            'try_in_date',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Data Consegna Richiesta</Label>
                                <Input
                                    type="date"
                                    value={form.data.due_date}
                                    onChange={(e) =>
                                        form.setData('due_date', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label>
                                Allegato Scansione STL / Foto Colore (opzionale)
                            </Label>
                            <label className="flex cursor-pointer items-center gap-2 rounded-full border border-dashed border-input px-4 py-2 text-xs text-muted-foreground hover:border-primary">
                                <Upload className="size-3.5 text-primary" />
                                <span className="truncate">
                                    {form.data.attachment
                                        ? form.data.attachment.name
                                        : 'Carica file .stl, .jpg, .png o .pdf'}
                                </span>
                                <input
                                    type="file"
                                    className="hidden"
                                    onChange={(e) =>
                                        form.setData(
                                            'attachment',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </label>
                        </div>

                        <div className="space-y-1">
                            <Label>Note per l&apos;odontotecnico</Label>
                            <Input
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                placeholder="Es. chiusura marginale a spalla, caratterizzazione occlusale leggera"
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Invia Prescrizione al Lab
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ReceptionLabOrders.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Laboratorio Protesico', href: '/lab-orders' },
    ],
};
