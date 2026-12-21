import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Camera,
    CheckCircle2,
    ClipboardList,
    Copy,
    CreditCard,
    Download,
    FileCheck2,
    FileText,
    IdCard,
    Plus,
    Send,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    ClinicalVisualStudio,
    type ClinicalMediaRecord,
} from '@/components/clinical-visual-studio';
import type { OdontogramEntryItem } from '@/components/odontogram/odontogram-chart';
import { OdontogramChart } from '@/components/odontogram/odontogram-chart';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type MedicalAlertItem = {
    id: number;
    severity: string;
    category: string;
    label: string;
    details: string | null;
    is_active: boolean;
};

type AnamnesisItem = {
    id: number;
    answers: Record<string, string | boolean | number | null>;
    signature_name: string;
    privacy_accepted: boolean;
    signed_at: string;
    source: string;
};

type ClinicalNoteItem = {
    id: number;
    body: string;
    doctor_name: string;
    handover_task_text: string | null;
    handover_completed_at: string | null;
    created_at: string | null;
};

type TreatmentPlanData = {
    id: number;
    title: string;
    status: string;
    doctor_name: string | null;
    notes: string | null;
    total_cents: number;
    items: {
        id: number;
        tooth_fdi: string | null;
        title: string;
        price_cents: number;
        status: string;
        performer_name: string | null;
        completed_at: string | null;
    }[];
};

type PaymentItem = {
    id: number;
    treatment_plan_id: number | null;
    amount_cents: number;
    method: string;
    paid_at: string;
    receipt_reference: string | null;
    notes: string | null;
};

type AttachmentItem = {
    id: number;
    category: string;
    title: string;
    mime_type: string;
    size_bytes: number;
    uploader_name: string;
    created_at: string | null;
    download_url: string;
};

type PatientChartProps = {
    patient: {
        id: number;
        full_name: string;
        photo_url: string | null;
        id_document_url: string | null;
        id_document_is_pdf: boolean;
        birth_date: string | null;
        fiscal_code: string | null;
        phone: string | null;
        email: string | null;
        preferred_doctor_name: string | null;
        privacy_accepted_at: string | null;
        no_show_count: number;
    };
    checkInUrl: string;
    financialSummary: {
        total_planned_cents: number;
        total_paid_cents: number;
        balance_due_cents: number;
    };
    medicalAlerts: MedicalAlertItem[];
    anamnesisSubmissions: AnamnesisItem[];
    odontogramEntries: OdontogramEntryItem[];
    clinicalNotes: ClinicalNoteItem[];
    treatmentPlans: TreatmentPlanData[];
    payments: PaymentItem[];
    attachments: AttachmentItem[];
    clinicalMediaItems: ClinicalMediaRecord[];
    services: { id: number; name: string; default_price_cents: number }[];
};

type TabKey = 'odontogram' | 'notes' | 'plans' | 'anamnesis' | 'attachments';

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export default function PatientChart({
    patient,
    checkInUrl,
    financialSummary,
    medicalAlerts,
    anamnesisSubmissions,
    odontogramEntries,
    clinicalNotes,
    treatmentPlans,
    payments,
    attachments,
    clinicalMediaItems,
    services,
}: PatientChartProps) {
    const { tenancy } = usePage().props;
    const canEdit = Boolean(
        tenancy.currentMembership?.permissions?.manage_clinical_records,
    );

    const [activeTab, setActiveTab] = useState<TabKey>('odontogram');
    const [showAlertForm, setShowAlertForm] = useState(false);
    const [mediaModalOpen, setMediaModalOpen] = useState(false);

    const mediaForm = useForm<{
        photo: File | null;
        id_document: File | null;
    }>({
        photo: null,
        id_document: null,
    });

    const submitMedia = (e: FormEvent) => {
        e.preventDefault();
        mediaForm.post(`/patients/${patient.id}/media`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                mediaForm.reset();
                toast.success('Foto e documento paziente aggiornati');
            },
        });
    };

    const removeMedia = (type: 'photo' | 'id_document') => {
        router.delete(`/patients/${patient.id}/media/${type}`, {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(
                    type === 'photo'
                        ? 'Foto paziente rimossa'
                        : 'Documento di riconoscimento rimosso',
                ),
        });
    };

    const alertForm = useForm({
        severity: 'critical',
        category: 'allergy',
        label: '',
        details: '',
    });

    const noteForm = useForm({
        body: '',
        handover_task_text: '',
    });

    const planForm = useForm({
        title: '',
        status: 'proposed',
        notes: '',
    });

    const itemForm = useForm({
        treatment_plan_id: treatmentPlans[0]
            ? String(treatmentPlans[0].id)
            : '',
        service_id: services[0] ? String(services[0].id) : '',
        tooth_fdi: '',
        title: services[0]?.name ?? '',
        price_eur: services[0]
            ? String((services[0].default_price_cents / 100).toFixed(2))
            : '100',
    });

    const paymentForm = useForm({
        treatment_plan_id: treatmentPlans[0]
            ? String(treatmentPlans[0].id)
            : '',
        amount_eur: '',
        method: 'card',
        receipt_reference: '',
        notes: '',
    });

    const attachmentForm = useForm<{
        category: string;
        title: string;
        file: File | null;
    }>({
        category: 'intraoral_photo',
        title: '',
        file: null,
    });

    const activeAlerts = medicalAlerts.filter((a) => a.is_active);

    const copyCheckInLink = async () => {
        try {
            await navigator.clipboard.writeText(checkInUrl);
            toast.success('Link Check-in Pre-Visita copiato negli appunti');
        } catch {
            toast.info(checkInUrl);
        }
    };

    const submitAlert = (e: FormEvent) => {
        e.preventDefault();
        alertForm.post(`/patients/${patient.id}/alerts`, {
            preserveScroll: true,
            onSuccess: () => {
                alertForm.reset('label', 'details');
                setShowAlertForm(false);
                toast.success('Alert clinico aggiunto in testata');
            },
        });
    };

    const submitNote = (e: FormEvent) => {
        e.preventDefault();
        noteForm.post(`/patients/${patient.id}/notes`, {
            preserveScroll: true,
            onSuccess: () => {
                noteForm.reset();
                toast.success('Nota salvata nel diario clinico cifrato');
            },
        });
    };

    const submitPlan = (e: FormEvent) => {
        e.preventDefault();
        planForm.post(`/patients/${patient.id}/treatment-plans`, {
            preserveScroll: true,
            onSuccess: () => {
                planForm.reset('title', 'notes');
                toast.success('Piano di cura creato');
            },
        });
    };

    const submitPlanItem = (e: FormEvent) => {
        e.preventDefault();
        if (!itemForm.data.treatment_plan_id) {
            return;
        }
        itemForm.post(
            `/treatment-plans/${itemForm.data.treatment_plan_id}/items`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    itemForm.reset('tooth_fdi');
                    toast.success('Voce aggiunta al piano di cura');
                },
            },
        );
    };

    const submitPayment = (e: FormEvent) => {
        e.preventDefault();
        paymentForm.post(`/patients/${patient.id}/payments`, {
            preserveScroll: true,
            onSuccess: () => {
                paymentForm.reset('amount_eur', 'receipt_reference', 'notes');
                toast.success('Incasso registrato');
            },
        });
    };

    const submitAttachment = (e: FormEvent) => {
        e.preventDefault();
        attachmentForm.post(`/patients/${patient.id}/attachments`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                attachmentForm.reset();
                toast.success('Allegato salvato in storage protetto');
            },
        });
    };

    return (
        <>
            <Head title={`Cartella · ${patient.full_name}`} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                {/* Testata fissa con Alert Critici in rosso */}
                <div className="quantum-glass-card rounded-2xl border border-border bg-card p-5">
                    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                        <div className="flex items-start gap-4">
                            <button
                                type="button"
                                onClick={() => setMediaModalOpen(true)}
                                title="Clicca per gestire foto volto e documento di riconoscimento"
                                className="group relative shrink-0"
                            >
                                {patient.photo_url ? (
                                    <img
                                        src={patient.photo_url}
                                        alt={patient.full_name}
                                        className="size-16 rounded-2xl border-2 border-teal-500/40 object-cover shadow-md transition group-hover:scale-105"
                                    />
                                ) : (
                                    <div className="flex size-16 flex-col items-center justify-center rounded-2xl border border-dashed border-teal-500/40 bg-teal-500/10 text-teal-700 transition group-hover:bg-teal-500/20 dark:text-teal-300">
                                        <Camera className="size-5" />
                                        <span className="mt-0.5 text-[9px] font-semibold">
                                            + Foto
                                        </span>
                                    </div>
                                )}
                            </button>

                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <h1 className="text-2xl font-bold tracking-tight">
                                        {patient.full_name}
                                    </h1>
                                    {patient.id_document_url && (
                                        <Badge
                                            variant="outline"
                                            className="gap-1 border-sky-500/40 text-xs text-sky-700 dark:text-sky-300"
                                        >
                                            <IdCard className="size-3.5" />
                                            Documento ID in archivio
                                        </Badge>
                                    )}
                                </div>
                                <div className="mt-1 flex flex-wrap gap-3 text-xs text-muted-foreground">
                                    {patient.birth_date && (
                                        <span>Nato: {patient.birth_date}</span>
                                    )}
                                    {patient.fiscal_code && (
                                        <span className="font-mono">
                                            CF: {patient.fiscal_code}
                                        </span>
                                    )}
                                    {patient.phone && (
                                        <span>Tel: {patient.phone}</span>
                                    )}
                                    {patient.preferred_doctor_name && (
                                        <span>
                                            Ref: {patient.preferred_doctor_name}
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="rounded-lg border border-border bg-muted/40 px-3 py-1.5 text-xs">
                                Saldo da incassare:{' '}
                                <span className="font-bold">
                                    {formatEur(
                                        financialSummary.balance_due_cents,
                                    )}
                                </span>
                            </div>

                            <Dialog
                                open={mediaModalOpen}
                                onOpenChange={setMediaModalOpen}
                            >
                                <DialogTrigger asChild>
                                    <Button size="sm" variant="outline">
                                        <IdCard className="mr-1.5 size-3.5 text-teal-600" />
                                        Foto &amp; Documento ID
                                    </Button>
                                </DialogTrigger>
                                <DialogContent className="sm:max-w-lg">
                                    <DialogHeader>
                                        <DialogTitle>
                                            Identificazione Paziente ·{' '}
                                            {patient.full_name}
                                        </DialogTitle>
                                        <DialogDescription className="text-xs">
                                            La foto volto è mostrata anche
                                            nell&apos;App Dottore per
                                            riconoscere subito il paziente; il
                                            documento è salvato in archivio
                                            privato con log GDPR.
                                        </DialogDescription>
                                    </DialogHeader>

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-2 rounded-xl border border-border p-3">
                                            <div className="flex items-center justify-between text-xs font-semibold">
                                                <span className="flex items-center gap-1.5">
                                                    <Camera className="size-3.5 text-teal-600" />
                                                    Foto Volto
                                                </span>
                                                {patient.photo_url && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeMedia('photo')
                                                        }
                                                        className="inline-flex items-center gap-0.5 text-[11px] text-rose-600 hover:underline"
                                                    >
                                                        <Trash2 className="size-3" />
                                                        Rimuovi
                                                    </button>
                                                )}
                                            </div>
                                            {patient.photo_url ? (
                                                <img
                                                    src={patient.photo_url}
                                                    alt={patient.full_name}
                                                    className="h-36 w-full rounded-lg object-cover"
                                                />
                                            ) : (
                                                <div className="flex h-36 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                                                    Nessuna foto caricata
                                                </div>
                                            )}
                                        </div>

                                        <div className="space-y-2 rounded-xl border border-border p-3">
                                            <div className="flex items-center justify-between text-xs font-semibold">
                                                <span className="flex items-center gap-1.5">
                                                    <IdCard className="size-3.5 text-sky-600" />
                                                    Documento ID
                                                </span>
                                                {patient.id_document_url && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeMedia(
                                                                'id_document',
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-0.5 text-[11px] text-rose-600 hover:underline"
                                                    >
                                                        <Trash2 className="size-3" />
                                                        Rimuovi
                                                    </button>
                                                )}
                                            </div>
                                            {patient.id_document_url ? (
                                                patient.id_document_is_pdf ? (
                                                    <a
                                                        href={
                                                            patient.id_document_url
                                                        }
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="flex h-36 flex-col items-center justify-center gap-2 rounded-lg border border-border bg-muted/30 text-xs font-medium text-teal-600 hover:underline"
                                                    >
                                                        <FileText className="size-7" />
                                                        Apri Documento PDF
                                                    </a>
                                                ) : (
                                                    <a
                                                        href={
                                                            patient.id_document_url
                                                        }
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <img
                                                            src={
                                                                patient.id_document_url
                                                            }
                                                            alt="Documento di riconoscimento"
                                                            className="h-36 w-full rounded-lg object-cover"
                                                        />
                                                    </a>
                                                )
                                            ) : (
                                                <div className="flex h-36 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                                                    Nessun documento caricato
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    <form
                                        onSubmit={submitMedia}
                                        className="space-y-3 border-t border-border pt-3"
                                    >
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-1">
                                                <Label className="text-xs">
                                                    Carica / Sostituisci Foto
                                                </Label>
                                                <Input
                                                    type="file"
                                                    accept="image/png,image/jpeg,image/webp"
                                                    className="h-9 text-xs"
                                                    onChange={(e) =>
                                                        mediaForm.setData(
                                                            'photo',
                                                            e.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1">
                                                <Label className="text-xs">
                                                    Carica / Sostituisci
                                                    Documento ID
                                                </Label>
                                                <Input
                                                    type="file"
                                                    accept="image/png,image/jpeg,image/webp,application/pdf"
                                                    className="h-9 text-xs"
                                                    onChange={(e) =>
                                                        mediaForm.setData(
                                                            'id_document',
                                                            e.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={
                                                mediaForm.processing ||
                                                (mediaForm.data.photo ===
                                                    null &&
                                                    mediaForm.data
                                                        .id_document === null)
                                            }
                                            className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                        >
                                            Salva Foto / Documento
                                        </Button>
                                    </form>
                                </DialogContent>
                            </Dialog>

                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => void copyCheckInLink()}
                            >
                                <Copy className="mr-1.5 size-3.5" />
                                Link Check-in Paziente
                            </Button>
                            {canEdit && (
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    onClick={() =>
                                        setShowAlertForm(!showAlertForm)
                                    }
                                >
                                    <ShieldAlert className="mr-1.5 size-3.5" />+
                                    Alert Critico
                                </Button>
                            )}
                        </div>
                    </div>

                    {/* Barra Alert Clinici Critici */}
                    <div className="mt-4 flex flex-wrap items-center gap-2">
                        {activeAlerts.length === 0 ? (
                            <span className="text-xs text-muted-foreground">
                                Nessun alert clinico critico segnalato.
                            </span>
                        ) : (
                            activeAlerts.map((alert) => (
                                <div
                                    key={alert.id}
                                    className="inline-flex items-center gap-2 rounded-full border border-rose-300 bg-rose-600 px-3 py-1 text-xs font-semibold text-white"
                                    title={alert.details ?? undefined}
                                >
                                    <AlertTriangle className="size-3.5" />
                                    <span>{alert.label}</span>
                                    {canEdit && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.patch(
                                                    `/alerts/${alert.id}/toggle`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="ml-1 rounded-full bg-white/20 px-1.5 text-[10px] hover:bg-white/30"
                                            title="Archivia alert"
                                        >
                                            ×
                                        </button>
                                    )}
                                </div>
                            ))
                        )}
                    </div>

                    {showAlertForm && (
                        <form
                            onSubmit={submitAlert}
                            className="mt-4 grid gap-3 rounded-xl border border-rose-200 bg-rose-50/50 p-3 sm:grid-cols-4 dark:border-rose-900 dark:bg-rose-950/20"
                        >
                            <select
                                className="h-9 rounded-md border border-input bg-background px-2 text-xs"
                                value={alertForm.data.category}
                                onChange={(e) =>
                                    alertForm.setData(
                                        'category',
                                        e.target.value,
                                    )
                                }
                            >
                                <option value="allergy">Allergia</option>
                                <option value="medication">Farmaco</option>
                                <option value="pathology">Patologia</option>
                                <option value="pregnancy">Gravidanza</option>
                            </select>
                            <Input
                                placeholder="Es. Allergia Lattice *"
                                value={alertForm.data.label}
                                onChange={(e) =>
                                    alertForm.setData('label', e.target.value)
                                }
                                required
                            />
                            <Input
                                placeholder="Dettagli clinici"
                                value={alertForm.data.details}
                                onChange={(e) =>
                                    alertForm.setData('details', e.target.value)
                                }
                            />
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={alertForm.processing}
                            >
                                Salva Alert
                            </Button>
                        </form>
                    )}
                </div>

                {/* Tabs Moduli Cartella */}
                <div className="flex flex-wrap gap-1.5 border-b border-border pb-2">
                    {(
                        [
                            ['odontogram', 'Odontogramma', ClipboardList],
                            ['notes', 'Diario & Consegne', FileText],
                            ['plans', 'Piani di Cura & Incassi', CreditCard],
                            ['anamnesis', 'Anamnesi & Privacy', FileCheck2],
                            ['attachments', 'RX & Foto', Camera],
                        ] as const
                    ).map(([key, label, Icon]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setActiveTab(key)}
                            className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium transition ${
                                activeTab === key
                                    ? 'bg-teal-600 text-white'
                                    : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                            }`}
                        >
                            <Icon className="size-3.5" />
                            {label}
                        </button>
                    ))}
                </div>

                {/* TAB 1: Odontogramma */}
                {activeTab === 'odontogram' && (
                    <OdontogramChart
                        patientId={patient.id}
                        entries={odontogramEntries}
                        canEdit={canEdit}
                    />
                )}

                {/* TAB 2: Diario Clinico & Passaggio Consegne */}
                {activeTab === 'notes' && (
                    <div className="grid gap-5 lg:grid-cols-[360px_1fr]">
                        {canEdit && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Nuova Nota Diario (Cifrata)
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        Puoi inviare subito un passaggio
                                        consegne alla segreteria.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <form
                                        onSubmit={submitNote}
                                        className="space-y-3"
                                    >
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Diario clinico *
                                            </Label>
                                            <textarea
                                                rows={4}
                                                className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                                                placeholder="Prestazione eseguita, anestesia, reazioni, indicazioni..."
                                                value={noteForm.data.body}
                                                onChange={(e) =>
                                                    noteForm.setData(
                                                        'body',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Passaggio consegne segreteria
                                                (opzionale)
                                            </Label>
                                            <Input
                                                placeholder="Es. Rivedere tra 14 gg, 45 min, consegnare preventivo"
                                                value={
                                                    noteForm.data
                                                        .handover_task_text
                                                }
                                                onChange={(e) =>
                                                    noteForm.setData(
                                                        'handover_task_text',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={noteForm.processing}
                                            className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                        >
                                            <Send className="mr-1.5 size-4" />
                                            Salva Nota Clinica
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Storico Diario ({clinicalNotes.length})
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {clinicalNotes.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Nessuna nota clinica presente.
                                    </p>
                                ) : (
                                    clinicalNotes.map((note) => (
                                        <div
                                            key={note.id}
                                            className="rounded-xl border border-border p-3.5 text-sm"
                                        >
                                            <div className="flex items-center justify-between text-xs text-muted-foreground">
                                                <span className="font-semibold text-foreground">
                                                    {note.doctor_name}
                                                </span>
                                                <span>
                                                    {note.created_at
                                                        ? new Date(
                                                              note.created_at,
                                                          ).toLocaleString(
                                                              'it-IT',
                                                          )
                                                        : ''}
                                                </span>
                                            </div>
                                            <p className="mt-2 whitespace-pre-line">
                                                {note.body}
                                            </p>
                                            {note.handover_task_text && (
                                                <div className="mt-3 flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs dark:border-amber-900 dark:bg-amber-950/30">
                                                    <span>
                                                        <strong>
                                                            Consegna Segreteria:
                                                        </strong>{' '}
                                                        {
                                                            note.handover_task_text
                                                        }
                                                    </span>
                                                    {note.handover_completed_at ? (
                                                        <Badge variant="secondary">
                                                            Evaso
                                                        </Badge>
                                                    ) : (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            className="h-6 px-2 text-[11px]"
                                                            onClick={() =>
                                                                router.patch(
                                                                    `/clinical-notes/${note.id}/complete-handover`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <CheckCircle2 className="mr-1 size-3" />
                                                            Segna evaso
                                                        </Button>
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>
                )}

                {/* TAB 3: Piani di Cura & Incassi */}
                {activeTab === 'plans' && (
                    <div className="space-y-5">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription>
                                        Totale Preventivato
                                    </CardDescription>
                                    <CardTitle className="text-xl">
                                        {formatEur(
                                            financialSummary.total_planned_cents,
                                        )}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription>
                                        Totale Incassato
                                    </CardDescription>
                                    <CardTitle className="text-xl text-emerald-600">
                                        {formatEur(
                                            financialSummary.total_paid_cents,
                                        )}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription>
                                        Residuo da Saldare
                                    </CardDescription>
                                    <CardTitle className="text-xl text-amber-600">
                                        {formatEur(
                                            financialSummary.balance_due_cents,
                                        )}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                        </div>

                        <div className="grid gap-5 lg:grid-cols-2">
                            <div className="space-y-4">
                                {treatmentPlans.map((plan) => (
                                    <Card key={plan.id}>
                                        <CardHeader className="pb-2">
                                            <div className="flex items-center justify-between gap-2">
                                                <CardTitle className="text-base">
                                                    {plan.title}
                                                </CardTitle>
                                                <Badge variant="outline">
                                                    {formatEur(
                                                        plan.total_cents,
                                                    )}
                                                </Badge>
                                            </div>
                                            <CardDescription className="text-xs">
                                                Stato: {plan.status}
                                                {plan.doctor_name
                                                    ? ` · ${plan.doctor_name}`
                                                    : ''}
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent className="divide-y divide-border">
                                            {plan.items.map((item) => (
                                                <div
                                                    key={item.id}
                                                    className="flex items-center justify-between gap-2 py-2 text-xs"
                                                >
                                                    <div>
                                                        <p className="font-medium">
                                                            {item.tooth_fdi
                                                                ? `[#${item.tooth_fdi}] `
                                                                : ''}
                                                            {item.title}
                                                        </p>
                                                        <p className="text-muted-foreground">
                                                            {formatEur(
                                                                item.price_cents,
                                                            )}{' '}
                                                            · {item.status}
                                                        </p>
                                                    </div>
                                                    {canEdit &&
                                                        item.status !==
                                                            'completed' && (
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 px-2 text-[11px]"
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/treatment-plan-items/${item.id}/status`,
                                                                        {
                                                                            status: 'completed',
                                                                        },
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Eseguita
                                                            </Button>
                                                        )}
                                                </div>
                                            ))}
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>

                            {canEdit && (
                                <div className="space-y-4">
                                    <Card>
                                        <CardHeader className="pb-2">
                                            <CardTitle className="text-sm">
                                                Nuovo Piano / Preventivo
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <form
                                                onSubmit={submitPlan}
                                                className="flex gap-2"
                                            >
                                                <Input
                                                    placeholder="Es. Riabilitazione Implantare 2026"
                                                    value={planForm.data.title}
                                                    onChange={(e) =>
                                                        planForm.setData(
                                                            'title',
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        planForm.processing
                                                    }
                                                >
                                                    <Plus className="size-4" />
                                                </Button>
                                            </form>
                                        </CardContent>
                                    </Card>

                                    {treatmentPlans.length > 0 && (
                                        <Card>
                                            <CardHeader className="pb-2">
                                                <CardTitle className="text-sm">
                                                    Aggiungi Voce al Piano
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <form
                                                    onSubmit={submitPlanItem}
                                                    className="space-y-2.5"
                                                >
                                                    <select
                                                        className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs"
                                                        value={
                                                            itemForm.data
                                                                .treatment_plan_id
                                                        }
                                                        onChange={(e) =>
                                                            itemForm.setData(
                                                                'treatment_plan_id',
                                                                e.target.value,
                                                            )
                                                        }
                                                    >
                                                        {treatmentPlans.map(
                                                            (p) => (
                                                                <option
                                                                    key={p.id}
                                                                    value={p.id}
                                                                >
                                                                    {p.title}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                    <div className="grid gap-2 sm:grid-cols-3">
                                                        <Input
                                                            className="sm:col-span-2"
                                                            placeholder="Descrizione prestazione"
                                                            value={
                                                                itemForm.data
                                                                    .title
                                                            }
                                                            onChange={(e) =>
                                                                itemForm.setData(
                                                                    'title',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            required
                                                        />
                                                        <Input
                                                            placeholder="Dente (es. 16)"
                                                            value={
                                                                itemForm.data
                                                                    .tooth_fdi
                                                            }
                                                            onChange={(e) =>
                                                                itemForm.setData(
                                                                    'tooth_fdi',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </div>
                                                    <div className="flex gap-2">
                                                        <Input
                                                            type="number"
                                                            step="0.01"
                                                            placeholder="Prezzo €"
                                                            value={
                                                                itemForm.data
                                                                    .price_eur
                                                            }
                                                            onChange={(e) =>
                                                                itemForm.setData(
                                                                    'price_eur',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            required
                                                        />
                                                        <Button
                                                            type="submit"
                                                            disabled={
                                                                itemForm.processing
                                                            }
                                                        >
                                                            Aggiungi
                                                        </Button>
                                                    </div>
                                                </form>
                                            </CardContent>
                                        </Card>
                                    )}

                                    <Card>
                                        <CardHeader className="pb-2">
                                            <CardTitle className="text-sm">
                                                Registra Incasso (
                                                {payments.length})
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent className="space-y-3">
                                            <form
                                                onSubmit={submitPayment}
                                                className="grid gap-2 sm:grid-cols-3"
                                            >
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    placeholder="Importo € *"
                                                    value={
                                                        paymentForm.data
                                                            .amount_eur
                                                    }
                                                    onChange={(e) =>
                                                        paymentForm.setData(
                                                            'amount_eur',
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <select
                                                    className="h-9 rounded-md border border-input bg-background px-2 text-xs"
                                                    value={
                                                        paymentForm.data.method
                                                    }
                                                    onChange={(e) =>
                                                        paymentForm.setData(
                                                            'method',
                                                            e.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="card">
                                                        POS / Carta
                                                    </option>
                                                    <option value="bank_transfer">
                                                        Bonifico
                                                    </option>
                                                    <option value="cash">
                                                        Contanti
                                                    </option>
                                                    <option value="financing">
                                                        Finanziamento
                                                    </option>
                                                </select>
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        paymentForm.processing
                                                    }
                                                >
                                                    Incassa
                                                </Button>
                                            </form>
                                        </CardContent>
                                    </Card>
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* TAB 4: Anamnesi & Privacy */}
                {activeTab === 'anamnesis' && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle className="text-base">
                                    Anamnesi e Consensi Firmati (
                                    {anamnesisSubmissions.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Dati cifrati a riposo sul database (GDPR
                                    Art. 9).
                                </CardDescription>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => void copyCheckInLink()}
                            >
                                <Copy className="mr-1.5 size-3.5" />
                                Copia Link Check-in
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {anamnesisSubmissions.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nessuna anamnesi compilata. Invia al
                                    paziente il link di check-in pre-visita.
                                </p>
                            ) : (
                                anamnesisSubmissions.map((sub) => (
                                    <div
                                        key={sub.id}
                                        className="rounded-xl border border-border p-4 text-xs"
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="font-semibold">
                                                Firmato da: {sub.signature_name}
                                            </span>
                                            <Badge variant="secondary">
                                                {new Date(
                                                    sub.signed_at,
                                                ).toLocaleString('it-IT')}
                                            </Badge>
                                        </div>
                                        <div className="mt-2 grid gap-1.5 sm:grid-cols-2">
                                            {Object.entries(sub.answers).map(
                                                ([k, v]) => (
                                                    <div key={k}>
                                                        <span className="font-medium capitalize">
                                                            {k}:
                                                        </span>{' '}
                                                        <span className="text-muted-foreground">
                                                            {typeof v ===
                                                            'boolean'
                                                                ? v
                                                                    ? 'Sì'
                                                                    : 'No'
                                                                : String(
                                                                      v || '—',
                                                                  )}
                                                        </span>
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                )}

                {/* TAB 5: RX & Foto (Slider Prima/Dopo + Annotazione Radiografie + Allegati) */}
                {activeTab === 'attachments' && (
                    <div className="space-y-6">
                        <ClinicalVisualStudio
                            patientId={patient.id}
                            mediaItems={clinicalMediaItems}
                        />
                        <div className="grid gap-5 lg:grid-cols-[360px_1fr]">
                            {canEdit && (
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="text-base">
                                            Carica RX o Foto Intraorale
                                        </CardTitle>
                                        <CardDescription className="text-xs">
                                            Su mobile apre la fotocamera con
                                            upload diretto cifrato (nessun
                                            salvataggio in galleria).
                                        </CardDescription>
                                    </CardHeader>
                                    <CardContent>
                                        <form
                                            onSubmit={submitAttachment}
                                            className="space-y-3"
                                        >
                                            <select
                                                className="h-9 w-full rounded-md border border-input bg-background px-2.5 text-sm"
                                                value={
                                                    attachmentForm.data.category
                                                }
                                                onChange={(e) =>
                                                    attachmentForm.setData(
                                                        'category',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="intraoral_photo">
                                                    Foto Intraorale
                                                </option>
                                                <option value="rx">
                                                    Radiografia / OPT
                                                </option>
                                                <option value="consent_pdf">
                                                    Consenso PDF
                                                </option>
                                                <option value="other">
                                                    Altro
                                                </option>
                                            </select>
                                            <Input
                                                placeholder="Titolo allegato *"
                                                value={
                                                    attachmentForm.data.title
                                                }
                                                onChange={(e) =>
                                                    attachmentForm.setData(
                                                        'title',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <Input
                                                type="file"
                                                accept="image/*,application/pdf"
                                                capture="environment"
                                                onChange={(e) =>
                                                    attachmentForm.setData(
                                                        'file',
                                                        e.target.files?.[0] ??
                                                            null,
                                                    )
                                                }
                                                required
                                            />
                                            <Button
                                                type="submit"
                                                disabled={
                                                    attachmentForm.processing
                                                }
                                                className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                            >
                                                <Camera className="mr-1.5 size-4" />
                                                Carica in Storage Protetto
                                            </Button>
                                        </form>
                                    </CardContent>
                                </Card>
                            )}

                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Archivio Allegati ({attachments.length})
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        Link firmati con scadenza automatica 15
                                        minuti e audit di ogni download.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="divide-y divide-border">
                                    {attachments.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            Nessun allegato caricato.
                                        </p>
                                    ) : (
                                        attachments.map((att) => (
                                            <div
                                                key={att.id}
                                                className="flex items-center justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0"
                                            >
                                                <div>
                                                    <p className="font-medium">
                                                        {att.title}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {att.category} ·{' '}
                                                        {Math.max(
                                                            1,
                                                            Math.round(
                                                                att.size_bytes /
                                                                    1024,
                                                            ),
                                                        )}{' '}
                                                        KB · {att.uploader_name}
                                                    </p>
                                                </div>
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <a
                                                        href={att.download_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <Download className="mr-1.5 size-3.5" />
                                                        Apri
                                                    </a>
                                                </Button>
                                            </div>
                                        ))
                                    )}
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

PatientChart.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Pazienti & Cartelle', href: '/patients' },
        { title: 'Cartella Clinica', href: '#' },
    ],
};
