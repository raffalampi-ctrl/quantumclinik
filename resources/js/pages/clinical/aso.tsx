import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardCheck,
    FileSignature,
    Minus,
    Package,
    Sparkles,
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
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type AsoAppointment = {
    id: number;
    patient_id: number;
    patient_name: string;
    patient_photo_url: string | null;
    doctor_name: string;
    chair_name: string;
    service_name: string;
    starts_at: string;
    status: string;
    medical_alerts: string[];
    pending_consents: { id: number; title: string; body_text: string }[];
    checklist: {
        chair_disinfected: boolean;
        sterile_kit_verified: boolean;
        consent_verified: boolean;
        radiograph_ready: boolean;
        sterilization_barcode: string;
    };
};

type AsoProps = {
    clinicName: string;
    appointments: AsoAppointment[];
    sterilizationBarcodes: { id: number; label: string; barcode: string }[];
    inventoryItems: {
        id: number;
        sku: string;
        name: string;
        unit: string;
        quantity_on_hand: number;
        is_low: boolean;
    }[];
    recentConsumptions: {
        id: number;
        item_name: string;
        unit: string;
        quantity: number;
        patient_name: string;
        created_at: string | null;
    }[];
};

export default function ClinicalAsoWorkspace({
    clinicName,
    appointments,
    sterilizationBarcodes,
    inventoryItems,
    recentConsumptions,
}: AsoProps) {
    const [selectedApptId, setSelectedApptId] = useState<number | null>(
        appointments[0]?.id ?? null,
    );
    const [signConsent, setSignConsent] = useState<{
        id: number;
        title: string;
        body_text: string;
        patientName: string;
    } | null>(null);

    const signForm = useForm({
        signer_name: '',
        signature_data: '',
    });

    const selected =
        appointments.find((a) => a.id === selectedApptId) ??
        appointments[0] ??
        null;

    const updateChecklist = (
        appt: AsoAppointment,
        patch: Partial<AsoAppointment['checklist']>,
    ) => {
        router.post(
            `/aso/checklists/${appt.id}`,
            { ...appt.checklist, ...patch },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Checklist poltrona salvata'),
            },
        );
    };

    const consumeItem = (itemId: number, itemName: string) => {
        router.post(
            '/aso/consume-stock',
            {
                inventory_item_id: itemId,
                patient_id: selected?.patient_id ?? null,
                quantity: 1,
                reason: selected
                    ? `Seduta ${selected.service_name} · ${selected.patient_name}`
                    : 'Uso poltrona ASO',
            },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        `Scaricato 1 pz di ${itemName} dal magazzino`,
                    ),
            },
        );
    };

    const submitTabletSign = (event: FormEvent) => {
        event.preventDefault();
        if (!signConsent || !signForm.data.signature_data) {
            toast.error('Richiedi la firma sul tablet prima di confermare');
            return;
        }
        signForm.post(`/compliance/consents/${signConsent.id}/sign`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Consenso firmato su tablet!');
                setSignConsent(null);
                signForm.reset();
            },
        });
    };

    const readyCount = appointments.filter(
        (a) =>
            a.checklist.chair_disinfected &&
            a.checklist.sterile_kit_verified &&
            a.checklist.consent_verified &&
            a.checklist.radiograph_ready,
    ).length;

    return (
        <>
            <Head title="Modalità Assistente alla Poltrona (ASO)" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                            Poltrona & Sala ASO
                        </h1>
                        <Badge className="gap-1 bg-primary/15 text-primary">
                            <Sparkles className="size-3" />
                            {clinicName}
                        </Badge>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/compliance">
                            Apri Registro Autoclave & Consensi
                        </Link>
                    </Button>
                </div>

                {/* Top Bento Summary */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Pazienti in Coda (Prossimi 3 gg)
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {appointments.length}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            {readyCount} sale già preparate al 100%
                        </p>
                    </Card>

                    <Card className="bg-primary p-5 text-primary-foreground">
                        <p className="text-xs font-medium opacity-85">
                            Scarico Rapido Magazzino
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {recentConsumptions.length}
                        </p>
                        <p className="mt-1 text-[11px] opacity-85">
                            Materiali scaricati in 1 tap alla poltrona
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Articoli Sotto Scorta
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {inventoryItems.filter((i) => i.is_low).length}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Sincronizzati live con /inventory
                        </p>
                    </Card>
                </div>

                {/* Dark Petrol Master-Detail Stage: Sala Prep + 1-Tap Magazzino */}
                <section className="quantum-stage-dark rounded-[28px] p-5 text-slate-100 md:p-7">
                    <div className="grid gap-6 lg:grid-cols-12">
                        {/* Left: Next Chair Appointments */}
                        <div className="space-y-3 lg:col-span-5">
                            <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                <ClipboardCheck className="size-4 text-teal-300" />
                                Coda Poltrone da Preparare
                            </h2>
                            {appointments.length === 0 ? (
                                <p className="rounded-3xl border border-dashed border-white/15 p-8 text-center text-xs text-slate-400">
                                    Nessun appuntamento imminente nei prossimi 3
                                    giorni.
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    {appointments.map((appt) => {
                                        const active = selected?.id === appt.id;
                                        const doneSteps = [
                                            appt.checklist.chair_disinfected,
                                            appt.checklist.sterile_kit_verified,
                                            appt.checklist.consent_verified,
                                            appt.checklist.radiograph_ready,
                                        ].filter(Boolean).length;

                                        return (
                                            <button
                                                key={appt.id}
                                                type="button"
                                                onClick={() =>
                                                    setSelectedApptId(appt.id)
                                                }
                                                className={cn(
                                                    'flex w-full items-center justify-between gap-3 rounded-full border px-4 py-2.5 text-left transition',
                                                    active
                                                        ? 'border-teal-300/50 bg-[#568992]/85 text-white'
                                                        : 'border-white/10 bg-white/[0.04] text-slate-200 hover:bg-white/[0.08]',
                                                )}
                                            >
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-semibold">
                                                        {appt.starts_at} ·{' '}
                                                        {appt.patient_name}
                                                    </p>
                                                    <p className="truncate text-[11px] opacity-80">
                                                        {appt.chair_name} ·{' '}
                                                        {appt.service_name}
                                                    </p>
                                                </div>
                                                <span
                                                    className={cn(
                                                        'shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                                        doneSteps === 4
                                                            ? 'bg-emerald-400 text-[#0c1a1e]'
                                                            : active
                                                              ? 'bg-white text-[#122228]'
                                                              : 'bg-white/10 text-teal-100',
                                                    )}
                                                >
                                                    {doneSteps}/4
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        {/* Right: Frosted Glass Checklist & 1-Tap Stock Deduction */}
                        <div className="space-y-4 lg:col-span-7">
                            {selected && (
                                <div className="quantum-stage-glass space-y-4 rounded-[24px] p-5">
                                    <div className="flex flex-wrap items-start justify-between gap-2 border-b border-white/15 pb-3">
                                        <div>
                                            <p className="text-[11px] text-teal-100/80">
                                                {selected.chair_name} · Dott.{' '}
                                                {selected.doctor_name}
                                            </p>
                                            <h3 className="text-lg font-semibold text-white">
                                                {selected.patient_name} —{' '}
                                                {selected.service_name}
                                            </h3>
                                            {selected.medical_alerts.length >
                                                0 && (
                                                <div className="mt-1.5 flex flex-wrap gap-1.5">
                                                    {selected.medical_alerts.map(
                                                        (a, idx) => (
                                                            <Badge
                                                                key={idx}
                                                                className="gap-1 bg-rose-500/35 text-rose-100"
                                                            >
                                                                <AlertTriangle className="size-3" />
                                                                {a}
                                                            </Badge>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </div>

                                        <Link
                                            href={`/patients/${selected.patient_id}`}
                                            className="rounded-full bg-white/15 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-white/25"
                                        >
                                            Apri Cartella
                                        </Link>
                                    </div>

                                    {/* 4 Interactive Chairside Checklist Tiles */}
                                    <div className="grid gap-2.5 sm:grid-cols-2">
                                        {(
                                            [
                                                [
                                                    'chair_disinfected',
                                                    'Riunito & Superfici Disinfettate',
                                                ],
                                                [
                                                    'sterile_kit_verified',
                                                    'Kit Strumenti Sterili Verificato',
                                                ],
                                                [
                                                    'consent_verified',
                                                    'Consenso Informato Firmato',
                                                ],
                                                [
                                                    'radiograph_ready',
                                                    'Radiografie & Piano Caricati',
                                                ],
                                            ] as const
                                        ).map(([field, label]) => {
                                            const checked =
                                                selected.checklist[field];
                                            return (
                                                <button
                                                    key={field}
                                                    type="button"
                                                    onClick={() =>
                                                        updateChecklist(
                                                            selected,
                                                            {
                                                                [field]:
                                                                    !checked,
                                                            },
                                                        )
                                                    }
                                                    className={cn(
                                                        'flex items-center gap-2.5 rounded-2xl border p-3 text-left text-xs font-medium transition',
                                                        checked
                                                            ? 'border-emerald-300/60 bg-emerald-500/20 text-white'
                                                            : 'border-white/20 bg-white/10 text-teal-50 hover:bg-white/15',
                                                    )}
                                                >
                                                    <CheckCircle2
                                                        className={cn(
                                                            'size-4 shrink-0',
                                                            checked
                                                                ? 'text-emerald-300'
                                                                : 'text-white/40',
                                                        )}
                                                    />
                                                    <span>{label}</span>
                                                </button>
                                            );
                                        })}
                                    </div>

                                    {/* Sterilization Barcode Link + Pending Consents Tablet Button */}
                                    <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                        <select
                                            aria-label="Associa busta sterile autoclave"
                                            value={
                                                selected.checklist
                                                    .sterilization_barcode
                                            }
                                            onChange={(e) =>
                                                updateChecklist(selected, {
                                                    sterilization_barcode:
                                                        e.target.value,
                                                })
                                            }
                                            className="h-8 rounded-full border border-white/25 bg-black/20 px-3 text-xs text-white outline-none"
                                        >
                                            <option value="">
                                                Associa barcode busta
                                                autoclave...
                                            </option>
                                            {sterilizationBarcodes.map((b) => (
                                                <option
                                                    key={b.id}
                                                    value={b.barcode}
                                                >
                                                    {b.label}
                                                </option>
                                            ))}
                                        </select>

                                        {selected.pending_consents.map((c) => (
                                            <Button
                                                key={c.id}
                                                size="sm"
                                                onClick={() => {
                                                    setSignConsent({
                                                        ...c,
                                                        patientName:
                                                            selected.patient_name,
                                                    });
                                                    signForm.setData({
                                                        signer_name:
                                                            selected.patient_name,
                                                        signature_data: '',
                                                    });
                                                }}
                                                className="h-8 gap-1.5 text-xs"
                                            >
                                                <FileSignature className="size-3.5" />
                                                Firma Tablet: {c.title}
                                            </Button>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* 1-Tap Chairside Stock Deduction */}
                            <div className="rounded-[24px] border border-white/12 bg-white/[0.04] p-5">
                                <div className="mb-3 flex items-center justify-between">
                                    <h3 className="flex items-center gap-2 text-sm font-medium text-white">
                                        <Package className="size-4 text-teal-300" />
                                        Scarico Rapido Magazzino alla Poltrona
                                        (1 tap = -1 pz)
                                    </h3>
                                </div>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {inventoryItems.slice(0, 8).map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() =>
                                                consumeItem(item.id, item.name)
                                            }
                                            className="flex items-center justify-between gap-2 rounded-full border border-white/12 bg-white/[0.05] px-3.5 py-2 text-left text-xs transition hover:border-teal-300/50 hover:bg-teal-500/20"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate font-semibold text-white">
                                                    {item.name}
                                                </p>
                                                <p className="text-[10px] text-slate-400">
                                                    Scorta:{' '}
                                                    <strong
                                                        className={
                                                            item.is_low
                                                                ? 'text-amber-300'
                                                                : 'text-teal-200'
                                                        }
                                                    >
                                                        {item.quantity_on_hand}{' '}
                                                        {item.unit}
                                                    </strong>
                                                </p>
                                            </div>
                                            <span className="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                                <Minus className="size-3.5" />
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {/* Tablet Consent Signature Modal */}
            <Dialog
                open={signConsent !== null}
                onOpenChange={(open) => !open && setSignConsent(null)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{signConsent?.title}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitTabletSign} className="space-y-4">
                        <div className="max-h-36 overflow-y-auto rounded-2xl border border-border/60 bg-muted/40 p-3 text-xs leading-relaxed">
                            {signConsent?.body_text}
                        </div>
                        <div className="space-y-1">
                            <Label>Firmatario</Label>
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
                                onClick={() => setSignConsent(null)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={signForm.processing}
                            >
                                Conferma Firma Tablet
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ClinicalAsoWorkspace.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Poltrona & Sala ASO', href: '/aso' },
    ],
};
