import { Head, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Crown,
    FileSignature,
    Plus,
    ShieldCheck,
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
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type QuoteOption = {
    tier: string;
    name: string;
    badge: string;
    description: string;
    warranty_years: number;
    duration_weeks: number;
    total_cents: number;
    items: { title: string; price_cents: number }[];
};

type QuoteRecord = {
    id: number;
    patient_id: number;
    patient_name: string;
    doctor_name: string;
    title: string;
    teeth_fdi: string | null;
    status: string;
    selected_tier: string | null;
    selected_installments: number;
    options: QuoteOption[];
    accepted_at: string | null;
    created_at: string | null;
};

type QuotesProps = {
    clinicName: string;
    quotes: QuoteRecord[];
    patients: { id: number; full_name: string }[];
};

const INSTALLMENT_CHOICES = [1, 3, 6, 10, 12, 18, 24] as const;

function formatEur(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ReceptionQuotes({
    clinicName,
    quotes,
    patients,
}: QuotesProps) {
    const [selectedId, setSelectedId] = useState<number | null>(
        quotes[0]?.id ?? null,
    );
    const [installments, setInstallments] = useState<number>(6);
    const [createOpen, setCreateOpen] = useState(false);
    const [acceptTarget, setAcceptTarget] = useState<{
        quote: QuoteRecord;
        option: QuoteOption;
    } | null>(null);

    const activeQuote =
        quotes.find((q) => q.id === selectedId) ?? quotes[0] ?? null;

    const createForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        title: 'Riabilitazione Elemento 14 — Opzioni Protesiche',
        teeth_fdi: '14',
        base_name: 'Ponte Metallo-Ceramica',
        base_eur: '1150',
        base_desc:
            'Soluzione funzionale affidabile su denti pilastro adiacenti con ceramica stratificata.',
        rec_name: 'Impianto Titanio + Corona Zirconia',
        rec_eur: '1890',
        rec_desc:
            'Impianto osteointegrato senza limare i denti sani vicini, corona in zirconia estetica CAD/CAM.',
        prem_name: 'Impianto Premium SLActive + Zirconia Multilayer',
        prem_eur: '2450',
        prem_desc:
            'Guarigione ossea accelerata, moncone personalizzato CAD/CAM, estetica naturale garantita 10 anni.',
    });

    const acceptForm = useForm({
        tier: 'recommended',
        installments_count: 6,
        signer_name: '',
        signature_data: '',
    });

    const handleCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/quotes', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Preventivo 3 opzioni creato per la poltrona');
                setCreateOpen(false);
            },
        });
    };

    const handleAccept = (event: FormEvent) => {
        event.preventDefault();
        if (!acceptTarget || !acceptForm.data.signature_data) {
            toast.error('Richiedi la firma del paziente prima di confermare');
            return;
        }
        acceptForm.post(`/quotes/${acceptTarget.quote.id}/accept`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Preventivo accettato! Piano di cura, consenso e rate generati automaticamente.',
                );
                setAcceptTarget(null);
                acceptForm.reset('signature_data');
            },
        });
    };

    return (
        <>
            <Head title="Preventivatore Multi-Opzione alla Poltrona" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                                Preventivatore Multi-Opzione
                            </h1>
                            <Badge className="gap-1 bg-primary/15 text-primary">
                                <Sparkles className="size-3" />
                                Modalità Poltrona
                            </Badge>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinicName} · Presenta 3 alternative chiare con
                            simulatore rata in tempo reale e firma digitale
                            immediata sul tablet.
                        </p>
                    </div>

                    <Button
                        onClick={() => setCreateOpen(true)}
                        className="h-10 gap-2 px-5"
                    >
                        <Plus className="size-4" />
                        Nuovo Preventivo 3 Opzioni
                    </Button>
                </div>

                {/* Quote Selector Pill Strip */}
                {quotes.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2">
                        {quotes.map((q) => (
                            <button
                                key={q.id}
                                type="button"
                                onClick={() => setSelectedId(q.id)}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-medium transition',
                                    activeQuote?.id === q.id
                                        ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                                        : 'quantum-circle-btn text-foreground/85',
                                )}
                            >
                                <span>
                                    {q.patient_name} · {q.title}
                                </span>
                                {q.status === 'accepted' && (
                                    <CheckCircle2 className="size-3.5" />
                                )}
                            </button>
                        ))}
                    </div>
                )}

                {activeQuote ? (
                    <section className="quantum-stage-dark rounded-[28px] p-5 text-slate-100 md:p-7">
                        {/* Header & Live Monthly Installment Simulator */}
                        <div className="mb-6 flex flex-col justify-between gap-4 border-b border-white/12 pb-5 lg:flex-row lg:items-center">
                            <div>
                                <p className="text-xs text-teal-200/85">
                                    Paziente:{' '}
                                    <strong>{activeQuote.patient_name}</strong>{' '}
                                    · Denti {activeQuote.teeth_fdi ?? 'N/D'} ·
                                    Dott. {activeQuote.doctor_name}
                                </p>
                                <h2 className="mt-1 text-2xl font-semibold text-white">
                                    {activeQuote.title}
                                </h2>
                                {activeQuote.status === 'accepted' && (
                                    <Badge className="mt-2 gap-1 bg-emerald-500/25 text-emerald-100">
                                        <CheckCircle2 className="size-3.5" />
                                        Accettato il {activeQuote.accepted_at} (
                                        {activeQuote.selected_tier} ·{' '}
                                        {activeQuote.selected_installments}x)
                                    </Badge>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <p className="text-[11px] font-medium text-teal-100/80">
                                    Simulatore Rata Mensile (Tasso 0% Studio):
                                </p>
                                <div className="flex flex-wrap gap-1.5">
                                    {INSTALLMENT_CHOICES.map((n) => (
                                        <button
                                            key={n}
                                            type="button"
                                            onClick={() => setInstallments(n)}
                                            className={cn(
                                                'rounded-full px-3 py-1.5 text-xs font-semibold transition',
                                                installments === n
                                                    ? 'bg-primary text-primary-foreground shadow-sm'
                                                    : 'bg-white/10 text-slate-200 hover:bg-white/20',
                                            )}
                                        >
                                            {n === 1 ? 'Unica' : `${n} rate`}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* 3-Column Bento Comparison Cards */}
                        <div className="grid gap-5 lg:grid-cols-3">
                            {activeQuote.options.map((opt) => {
                                const isRecommended =
                                    opt.tier === 'recommended';
                                const isChosen =
                                    activeQuote.selected_tier === opt.tier;
                                const monthlyCents = Math.round(
                                    opt.total_cents / installments,
                                );

                                return (
                                    <div
                                        key={opt.tier}
                                        className={cn(
                                            'flex flex-col justify-between gap-5 rounded-[24px] p-6 transition',
                                            isRecommended
                                                ? 'border-2 border-teal-300/70 bg-primary text-primary-foreground shadow-xl'
                                                : 'quantum-stage-glass text-white',
                                        )}
                                    >
                                        <div className="space-y-3">
                                            <div className="flex items-center justify-between gap-2">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-semibold',
                                                        isRecommended
                                                            ? 'bg-white text-[#0f1f24]'
                                                            : 'bg-white/15 text-teal-50',
                                                    )}
                                                >
                                                    {opt.tier === 'premium' && (
                                                        <Crown className="size-3" />
                                                    )}
                                                    {opt.badge}
                                                </span>
                                                {isChosen && (
                                                    <Badge className="bg-emerald-500 text-white">
                                                        Scelta
                                                    </Badge>
                                                )}
                                            </div>

                                            <h3 className="text-xl font-semibold">
                                                {opt.name}
                                            </h3>
                                            <p
                                                className={cn(
                                                    'text-xs leading-relaxed',
                                                    isRecommended
                                                        ? 'opacity-90'
                                                        : 'text-teal-50/85',
                                                )}
                                            >
                                                {opt.description}
                                            </p>

                                            <div className="rounded-2xl bg-black/18 p-4">
                                                {installments > 1 ? (
                                                    <>
                                                        <p className="text-[11px] opacity-80">
                                                            Da soli
                                                        </p>
                                                        <p className="text-3xl font-bold tabular-nums">
                                                            €
                                                            {formatEur(
                                                                monthlyCents,
                                                            )}
                                                            <span className="text-sm font-normal opacity-80">
                                                                /mese
                                                            </span>
                                                        </p>
                                                        <p className="mt-1 text-[11px] opacity-80">
                                                            {installments} rate
                                                            · Totale €
                                                            {formatEur(
                                                                opt.total_cents,
                                                            )}
                                                        </p>
                                                    </>
                                                ) : (
                                                    <>
                                                        <p className="text-[11px] opacity-80">
                                                            Soluzione unica
                                                        </p>
                                                        <p className="text-3xl font-bold tabular-nums">
                                                            €
                                                            {formatEur(
                                                                opt.total_cents,
                                                            )}
                                                        </p>
                                                        <p className="mt-1 text-[11px] opacity-80">
                                                            Detraibile 19% su
                                                            730 Precompilato
                                                        </p>
                                                    </>
                                                )}
                                            </div>

                                            <div className="flex items-center justify-between text-xs opacity-90">
                                                <span className="inline-flex items-center gap-1">
                                                    <ShieldCheck className="size-3.5" />
                                                    Garanzia{' '}
                                                    {opt.warranty_years} anni
                                                </span>
                                                <span>
                                                    Durata: ~
                                                    {opt.duration_weeks} sett.
                                                </span>
                                            </div>
                                        </div>

                                        <Button
                                            type="button"
                                            disabled={
                                                activeQuote.status ===
                                                'accepted'
                                            }
                                            onClick={() => {
                                                setAcceptTarget({
                                                    quote: activeQuote,
                                                    option: opt,
                                                });
                                                acceptForm.setData({
                                                    tier: opt.tier,
                                                    installments_count:
                                                        installments,
                                                    signer_name:
                                                        activeQuote.patient_name,
                                                    signature_data: '',
                                                });
                                            }}
                                            className={cn(
                                                'w-full gap-2',
                                                isRecommended
                                                    ? 'bg-[#0f1f24] text-white hover:bg-[#183038]'
                                                    : 'bg-white text-[#0f1f24] hover:bg-teal-50',
                                            )}
                                        >
                                            <FileSignature className="size-4" />
                                            {activeQuote.status === 'accepted'
                                                ? isChosen
                                                    ? 'Opzione Firmata'
                                                    : 'Preventivo Chiuso'
                                                : 'Scegli & Firma sul Tablet'}
                                        </Button>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                ) : (
                    <Card className="p-10 text-center text-sm text-muted-foreground">
                        Crea il primo preventivo multi-opzione per presentarlo
                        al paziente alla poltrona.
                    </Card>
                )}
            </div>

            {/* Modal Crea Preventivo 3 Opzioni */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Nuovo Preventivo 3 Opzioni</DialogTitle>
                        <DialogDescription>
                            Configura Base, Consigliato e Premium da presentare
                            al paziente.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleCreate} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Paziente *</Label>
                                <select
                                    value={createForm.data.patient_id}
                                    onChange={(e) =>
                                        createForm.setData(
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
                                <Label>Denti (FDI)</Label>
                                <Input
                                    value={createForm.data.teeth_fdi}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'teeth_fdi',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>Titolo Caso Clinico *</Label>
                            <Input
                                required
                                value={createForm.data.title}
                                onChange={(e) =>
                                    createForm.setData('title', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2.5 sm:grid-cols-3">
                            <div className="space-y-1.5 rounded-2xl border border-border/70 p-3">
                                <Label className="text-xs font-semibold">
                                    1. Base (€)
                                </Label>
                                <Input
                                    value={createForm.data.base_name}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'base_name',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                                <Input
                                    type="number"
                                    value={createForm.data.base_eur}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'base_eur',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                            <div className="space-y-1.5 rounded-2xl border-2 border-primary/60 p-3">
                                <Label className="text-xs font-semibold text-primary">
                                    2. Consigliato (€)
                                </Label>
                                <Input
                                    value={createForm.data.rec_name}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'rec_name',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                                <Input
                                    type="number"
                                    value={createForm.data.rec_eur}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'rec_eur',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                            <div className="space-y-1.5 rounded-2xl border border-border/70 p-3">
                                <Label className="text-xs font-semibold">
                                    3. Premium (€)
                                </Label>
                                <Input
                                    value={createForm.data.prem_name}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'prem_name',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                                <Input
                                    type="number"
                                    value={createForm.data.prem_eur}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'prem_eur',
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                Salva & Presenta alla Poltrona
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Firma Accettazione Opzione */}
            <Dialog
                open={acceptTarget !== null}
                onOpenChange={(open) => !open && setAcceptTarget(null)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Conferma & Firma · {acceptTarget?.option.name}
                        </DialogTitle>
                        <DialogDescription>
                            Totale €
                            {acceptTarget
                                ? formatEur(acceptTarget.option.total_cents)
                                : '0,00'}{' '}
                            ·{' '}
                            {acceptForm.data.installments_count === 1
                                ? 'Soluzione unica'
                                : `${acceptForm.data.installments_count} rate mensili`}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleAccept} className="space-y-4">
                        <div className="space-y-1">
                            <Label>Nome e Cognome Paziente *</Label>
                            <Input
                                required
                                value={acceptForm.data.signer_name}
                                onChange={(e) =>
                                    acceptForm.setData(
                                        'signer_name',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <SignaturePad
                            onChange={(dataUrl) =>
                                acceptForm.setData('signature_data', dataUrl)
                            }
                        />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setAcceptTarget(null)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={acceptForm.processing}
                            >
                                Accetta Piano & Genera Rate
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ReceptionQuotes.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Preventivatore Multi-Opzione', href: '/quotes' },
    ],
};
