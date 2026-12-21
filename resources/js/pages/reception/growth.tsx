import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    BellRing,
    CheckCircle2,
    CreditCard,
    ExternalLink,
    Plus,
    RefreshCw,
    Send,
    Star,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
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

type RecallItem = {
    id: number;
    patient_name: string;
    patient_phone: string | null;
    reason: string;
    reason_label: string;
    channel: string;
    status: string;
    message_preview: string;
    sent_at: string | null;
};

type InstallmentPlanItem = {
    id: number;
    patient_name: string;
    title: string;
    total_cents: number;
    deposit_cents: number;
    installments_count: number;
    provider: string;
    status: string;
    paid_cents: number;
    installments: {
        id: number;
        number: number;
        amount_cents: number;
        due_date: string;
        status: string;
        paid_at: string | null;
    }[];
};

type ReviewItem = {
    id: number;
    patient_name: string;
    status: string;
    rating: number | null;
    feedback_comment: string | null;
    redirected_to_google: boolean;
    sent_at: string | null;
    responded_at: string | null;
};

type GrowthProps = {
    clinic: { id: number; name: string; google_review_url: string };
    stats: {
        pending_recalls: number;
        sent_recalls: number;
        active_installment_plans: number;
        installments_remaining_cents: number;
        avg_rating: number;
        private_alerts_count: number;
    };
    recalls: RecallItem[];
    installmentPlans: InstallmentPlanItem[];
    reviews: ReviewItem[];
    patients: { id: number; full_name: string }[];
    treatmentPlans: {
        id: number;
        patient_id: number;
        title: string;
        total_cents: number;
        label: string;
    }[];
};

function formatEur(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ReceptionGrowth({
    clinic,
    stats,
    recalls,
    installmentPlans,
    reviews,
    patients,
    treatmentPlans,
}: GrowthProps) {
    const [tab, setTab] = useState<'recalls' | 'installments' | 'reviews'>(
        'recalls',
    );
    const [planOpen, setPlanOpen] = useState(false);
    const [reviewOpen, setReviewOpen] = useState(false);

    const planForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        treatment_plan_id: '',
        title: 'Riabilitazione Implantologica Rateale',
        total_eur: '2400.00',
        deposit_eur: '400.00',
        installments_count: '6',
        provider: 'studio_internal',
    });

    const reviewSendForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
    });

    const googleForm = useForm({
        google_review_url: clinic.google_review_url,
    });

    const handleScanRecalls = () => {
        router.post(
            '/growth/recalls/scan',
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Scansione richiami completata'),
            },
        );
    };

    const handleSendRecall = (id: number) => {
        router.post(
            `/growth/recalls/${id}/send`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Richiamo inviato al paziente con link /portale',
                    ),
            },
        );
    };

    const submitPlan = (event: FormEvent) => {
        event.preventDefault();
        planForm.post('/growth/installments', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Piano rateale creato e visibile sul Portale');
                setPlanOpen(false);
            },
        });
    };

    const payInstallment = (id: number) => {
        router.post(
            `/growth/installments/${id}/pay`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success('Rata incassata e registrata nei pagamenti'),
            },
        );
    };

    const submitReviewSend = (event: FormEvent) => {
        event.preventDefault();
        reviewSendForm.post('/growth/reviews', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Richiesta recensione inviata');
                setReviewOpen(false);
            },
        });
    };

    const simulateFeedback = (id: number, rating: number) => {
        router.post(
            `/growth/reviews/${id}/feedback`,
            {
                rating,
                feedback_comment:
                    rating >= 4
                        ? 'Esperienza impeccabile, staff gentilissimo e zero dolore!'
                        : 'Attesa leggermente lunga rispetto all’orario prenotato.',
            },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        rating >= 4
                            ? 'Paziente indirizzato su Google Maps!'
                            : 'Alert privato registrato per il Titolare',
                    ),
            },
        );
    };

    return (
        <>
            <Head title="Recall, Rateizzazioni & Recensioni Google" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                            Fidelizzazione & Fatturato
                        </h1>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinic.name} · Motore richiami 6 mesi & preventivi,
                            piani rateali pazienti e recensioni Google
                            automatiche.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={handleScanRecalls}
                            className="gap-1.5"
                        >
                            <RefreshCw className="size-4 text-primary" />
                            Scansiona Richiami
                        </Button>
                        <Button
                            onClick={() => setPlanOpen(true)}
                            className="gap-1.5"
                        >
                            <Plus className="size-4" />
                            Nuova Rateizzazione
                        </Button>
                    </div>
                </div>

                {/* Top Bento KPIs */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Richiami 6 Mesi & Preventivi
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {stats.pending_recalls}
                            <span className="ml-2 text-xs font-normal text-muted-foreground">
                                pronti · {stats.sent_recalls} inviati
                            </span>
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Link diretto prenotazione /portale
                        </p>
                    </Card>

                    <Card className="bg-primary p-5 text-primary-foreground">
                        <p className="text-xs font-medium opacity-85">
                            Rateizzazioni Attive (
                            {stats.active_installment_plans})
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            €{formatEur(stats.installments_remaining_cents)}
                        </p>
                        <p className="mt-1 text-[11px] opacity-85">
                            Residuo da incassare su piani rateali
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Reputazione Google Post-Visita
                        </p>
                        <p className="mt-1.5 flex items-center gap-2 text-3xl font-semibold tabular-nums">
                            {stats.avg_rating.toFixed(1)}
                            <Star className="size-6 fill-amber-400 text-amber-400" />
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            {stats.private_alerts_count} alert privati da
                            gestire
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
                                        'recalls',
                                        'Richiami Automatici',
                                        recalls.length,
                                    ],
                                    [
                                        'installments',
                                        'Rateizzazioni',
                                        installmentPlans.length,
                                    ],
                                    [
                                        'reviews',
                                        'Recensioni Google',
                                        reviews.length,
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
                        {tab === 'recalls' && (
                            <div className="space-y-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                        <BellRing className="size-4 text-teal-300" />
                                        Lista Richiami Igiene 6 Mesi &
                                        Preventivi
                                    </h2>
                                    <Button
                                        size="sm"
                                        onClick={handleScanRecalls}
                                        className="gap-1.5"
                                    >
                                        <RefreshCw className="size-3.5" />
                                        Aggiorna Lista Automatica
                                    </Button>
                                </div>
                                {recalls.map((r) => (
                                    <div
                                        key={r.id}
                                        className="quantum-stage-glass flex flex-col justify-between gap-3 rounded-3xl p-4 sm:flex-row sm:items-center"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-semibold text-white">
                                                    {r.patient_name}
                                                </p>
                                                <Badge className="bg-white/15 text-white">
                                                    {r.reason_label}
                                                </Badge>
                                                <Badge className="bg-primary/25 text-teal-100 uppercase">
                                                    {r.channel}
                                                </Badge>
                                            </div>
                                            <p className="text-xs text-teal-50/85">
                                                {r.message_preview}
                                            </p>
                                        </div>
                                        <div className="shrink-0">
                                            {r.status === 'sent' ? (
                                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 px-3.5 py-1.5 text-xs font-semibold text-emerald-100">
                                                    <CheckCircle2 className="size-3.5" />
                                                    Inviato ({r.sent_at})
                                                </span>
                                            ) : (
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        handleSendRecall(r.id)
                                                    }
                                                    className="gap-1.5"
                                                >
                                                    <Send className="size-3.5" />
                                                    Invia Ora
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {tab === 'installments' && (
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                        <CreditCard className="size-4 text-teal-300" />
                                        Piani di Rateizzazione Pazienti
                                    </h2>
                                    <Button
                                        size="sm"
                                        onClick={() => setPlanOpen(true)}
                                        className="gap-1.5"
                                    >
                                        <Plus className="size-3.5" />
                                        Crea Piano Rateale
                                    </Button>
                                </div>

                                <div className="grid gap-4 lg:grid-cols-2">
                                    {installmentPlans.map((plan) => (
                                        <div
                                            key={plan.id}
                                            className="quantum-stage-glass space-y-3 rounded-3xl p-5"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-sm font-semibold text-white">
                                                        {plan.title}
                                                    </p>
                                                    <p className="text-xs text-teal-100/80">
                                                        {plan.patient_name} ·{' '}
                                                        {
                                                            plan.installments_count
                                                        }{' '}
                                                        rate ({plan.provider})
                                                    </p>
                                                </div>
                                                <div className="text-right">
                                                    <p className="text-base font-semibold text-white tabular-nums">
                                                        €
                                                        {formatEur(
                                                            plan.total_cents,
                                                        )}
                                                    </p>
                                                    <p className="text-[11px] text-teal-100/80">
                                                        Incassato: €
                                                        {formatEur(
                                                            plan.paid_cents +
                                                                plan.deposit_cents,
                                                        )}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="space-y-1.5">
                                                {plan.installments.map(
                                                    (inst) => (
                                                        <div
                                                            key={inst.id}
                                                            className="flex items-center justify-between rounded-full border border-white/12 bg-black/15 px-3.5 py-2 text-xs"
                                                        >
                                                            <span>
                                                                Rata #
                                                                {inst.number} ·
                                                                Scad.{' '}
                                                                {inst.due_date}
                                                            </span>
                                                            <div className="flex items-center gap-2">
                                                                <span className="font-semibold tabular-nums">
                                                                    €
                                                                    {formatEur(
                                                                        inst.amount_cents,
                                                                    )}
                                                                </span>
                                                                {inst.status ===
                                                                'paid' ? (
                                                                    <Badge className="bg-emerald-500/25 text-emerald-100">
                                                                        Saldata
                                                                    </Badge>
                                                                ) : (
                                                                    <Button
                                                                        size="sm"
                                                                        onClick={() =>
                                                                            payInstallment(
                                                                                inst.id,
                                                                            )
                                                                        }
                                                                        className="h-7 px-3 text-[11px]"
                                                                    >
                                                                        Incassa
                                                                    </Button>
                                                                )}
                                                            </div>
                                                        </div>
                                                    ),
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {tab === 'reviews' && (
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            googleForm.post(
                                                '/growth/google-url',
                                                {
                                                    preserveScroll: true,
                                                    onSuccess: () =>
                                                        toast.success(
                                                            'Link Google Maps aggiornato',
                                                        ),
                                                },
                                            );
                                        }}
                                        className="flex flex-1 flex-wrap items-center gap-2"
                                    >
                                        <Input
                                            value={
                                                googleForm.data
                                                    .google_review_url
                                            }
                                            onChange={(e) =>
                                                googleForm.setData(
                                                    'google_review_url',
                                                    e.target.value,
                                                )
                                            }
                                            className="max-w-md bg-white/10 text-xs text-white placeholder:text-slate-400"
                                            placeholder="https://g.page/r/.../review"
                                        />
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="secondary"
                                        >
                                            Salva Link Google Maps
                                        </Button>
                                    </form>
                                    <Button
                                        size="sm"
                                        onClick={() => setReviewOpen(true)}
                                        className="gap-1.5"
                                    >
                                        <Send className="size-3.5" />
                                        Invia Richiesta Recensione
                                    </Button>
                                </div>

                                <div className="space-y-2.5">
                                    {reviews.map((rv) => (
                                        <div
                                            key={rv.id}
                                            className="quantum-stage-glass flex flex-wrap items-center justify-between gap-3 rounded-3xl p-4"
                                        >
                                            <div className="space-y-1">
                                                <div className="flex items-center gap-2">
                                                    <p className="text-sm font-semibold text-white">
                                                        {rv.patient_name}
                                                    </p>
                                                    {rv.status ===
                                                        'rated_private_alert' && (
                                                        <Badge className="gap-1 bg-rose-500/30 text-rose-100">
                                                            <AlertTriangle className="size-3" />
                                                            Alert Privato
                                                            Titolare
                                                        </Badge>
                                                    )}
                                                    {rv.redirected_to_google && (
                                                        <Badge className="gap-1 bg-emerald-500/25 text-emerald-100">
                                                            <ExternalLink className="size-3" />
                                                            Indirizzato a Google
                                                            Maps
                                                        </Badge>
                                                    )}
                                                </div>
                                                {rv.feedback_comment && (
                                                    <p className="text-xs text-teal-50/85">
                                                        &ldquo;
                                                        {rv.feedback_comment}
                                                        &rdquo;
                                                    </p>
                                                )}
                                            </div>

                                            <div className="flex items-center gap-2">
                                                {rv.rating ? (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-xs font-bold text-[#122228]">
                                                        {rv.rating}{' '}
                                                        <Star className="size-3.5 fill-amber-400 text-amber-400" />
                                                    </span>
                                                ) : (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            variant="secondary"
                                                            onClick={() =>
                                                                simulateFeedback(
                                                                    rv.id,
                                                                    5,
                                                                )
                                                            }
                                                            className="h-7 text-[11px]"
                                                        >
                                                            Simula 5★ Google
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                simulateFeedback(
                                                                    rv.id,
                                                                    2,
                                                                )
                                                            }
                                                            className="h-7 border-white/25 bg-white/10 text-[11px] text-white hover:bg-white/20"
                                                        >
                                                            Simula 2★ Alert
                                                        </Button>
                                                    </>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </section>
            </div>

            {/* Modal Nuova Rateizzazione */}
            <Dialog open={planOpen} onOpenChange={setPlanOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Crea Piano di Rateizzazione</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitPlan} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Paziente *</Label>
                                <select
                                    value={planForm.data.patient_id}
                                    onChange={(e) =>
                                        planForm.setData(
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
                                <Label>Modalità Rate</Label>
                                <select
                                    value={planForm.data.provider}
                                    onChange={(e) =>
                                        planForm.setData(
                                            'provider',
                                            e.target.value,
                                        )
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    <option value="studio_internal">
                                        Rate Interne Studio (Tasso 0%)
                                    </option>
                                    <option value="pagodil">
                                        PagoDIL / Cofidis
                                    </option>
                                    <option value="klarna">
                                        Klarna / Finanziaria
                                    </option>
                                </select>
                            </div>
                        </div>

                        {treatmentPlans.length > 0 && (
                            <div className="space-y-1">
                                <Label>Collega Piano di Cura (opzionale)</Label>
                                <select
                                    value={planForm.data.treatment_plan_id}
                                    onChange={(e) => {
                                        const found = treatmentPlans.find(
                                            (tp) =>
                                                String(tp.id) ===
                                                e.target.value,
                                        );
                                        planForm.setData({
                                            ...planForm.data,
                                            treatment_plan_id: e.target.value,
                                            title:
                                                found?.title ??
                                                planForm.data.title,
                                            total_eur: found
                                                ? (
                                                      found.total_cents / 100
                                                  ).toFixed(2)
                                                : planForm.data.total_eur,
                                        });
                                    }}
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-3 text-xs dark:bg-card/60"
                                >
                                    <option value="">Piano libero</option>
                                    {treatmentPlans.map((tp) => (
                                        <option key={tp.id} value={tp.id}>
                                            {tp.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div className="space-y-1">
                            <Label>Titolo Piano *</Label>
                            <Input
                                required
                                value={planForm.data.title}
                                onChange={(e) =>
                                    planForm.setData('title', e.target.value)
                                }
                            />
                        </div>

                        <div className="grid grid-cols-3 gap-2">
                            <div className="space-y-1">
                                <Label>Totale (€)</Label>
                                <Input
                                    type="number"
                                    step="0.01"
                                    value={planForm.data.total_eur}
                                    onChange={(e) =>
                                        planForm.setData(
                                            'total_eur',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>Acconto (€)</Label>
                                <Input
                                    type="number"
                                    step="0.01"
                                    value={planForm.data.deposit_eur}
                                    onChange={(e) =>
                                        planForm.setData(
                                            'deposit_eur',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>N° Rate</Label>
                                <Input
                                    type="number"
                                    min="2"
                                    max="36"
                                    value={planForm.data.installments_count}
                                    onChange={(e) =>
                                        planForm.setData(
                                            'installments_count',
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
                                onClick={() => setPlanOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={planForm.processing}
                            >
                                Genera Scadenzario Rate
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Invia Richiesta Recensione */}
            <Dialog open={reviewOpen} onOpenChange={setReviewOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            Invia Richiesta Recensione Google
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitReviewSend} className="space-y-3">
                        <div className="space-y-1">
                            <Label>Paziente *</Label>
                            <select
                                value={reviewSendForm.data.patient_id}
                                onChange={(e) =>
                                    reviewSendForm.setData(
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
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setReviewOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button
                                type="submit"
                                disabled={reviewSendForm.processing}
                            >
                                Invia Richiesta Post-Visita
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ReceptionGrowth.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Fidelizzazione & Fatturato', href: '/growth' },
    ],
};
