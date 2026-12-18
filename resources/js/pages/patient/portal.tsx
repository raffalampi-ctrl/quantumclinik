import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    CreditCard,
    FileText,
    Lock,
    LogOut,
    Printer,
    ShieldCheck,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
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

type PortalProps = {
    clinic: {
        name: string;
        city: string | null;
        phone_landline: string | null;
        iban: string | null;
        logo_url: string | null;
        stripe_connect_enabled: boolean;
    };
    patient: {
        id: number;
        first_name: string;
        full_name: string;
        fiscal_code: string | null;
        email: string | null;
        sts_opposition: boolean;
        privacy_accepted: boolean;
    };
    summary: {
        total_planned_cents: number;
        total_paid_cents: number;
        balance_due_cents: number;
        deductible_730_cents: number;
    };
    appointments: {
        id: number;
        starts_at: string;
        service_name: string;
        doctor_name: string;
        status: string;
        status_label: string;
    }[];
    treatmentPlans: {
        id: number;
        title: string;
        status: string;
        doctor_name: string | null;
        total_cents: number;
        items: {
            id: number;
            tooth_fdi: string | null;
            title: string;
            price_cents: number;
            status: string;
        }[];
    }[];
    payments: {
        id: number;
        amount_cents: number;
        method: string;
        method_label: string;
        is_traceable: boolean;
        sts_status: string;
        reconciliation_status: string;
        paid_at: string;
        receipt_reference: string | null;
        notes: string | null;
    }[];
    checkInUrl: string;
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export default function PatientPortal({
    clinic,
    patient,
    summary,
    appointments,
    treatmentPlans,
    payments,
    checkInUrl,
}: PortalProps) {
    const [payOpen, setPayOpen] = useState(false);

    const payForm = useForm({
        amount_eur:
            summary.balance_due_cents > 0
                ? (summary.balance_due_cents / 100).toFixed(2)
                : '50.00',
        treatment_plan_id: treatmentPlans[0]
            ? String(treatmentPlans[0].id)
            : '',
        card_last4: '4242',
    });

    const submitPayment = (event: FormEvent) => {
        event.preventDefault();
        payForm.post('/portale/pay', {
            preserveScroll: true,
            onSuccess: () => {
                setPayOpen(false);
                toast.success(
                    'Pagamento Stripe Connect completato e ricevuta emessa!',
                );
            },
        });
    };

    const toggleSts = () => {
        router.post(
            '/portale/sts-opposition',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Preferenza Sistema Tessera Sanitaria salvata',
                    ),
            },
        );
    };

    return (
        <div className="min-h-svh bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={`Area Paziente · ${clinic.name}`} />

            <header className="sticky top-0 z-30 border-b border-border bg-white/90 backdrop-blur dark:bg-slate-950/90">
                <div className="mx-auto flex h-16 max-w-4xl items-center justify-between gap-3 px-4">
                    <div className="flex items-center gap-3">
                        {clinic.logo_url ? (
                            <img
                                src={clinic.logo_url}
                                alt={clinic.name}
                                className="h-9 max-w-[120px] rounded-lg border border-border bg-white object-contain p-0.5"
                            />
                        ) : (
                            <div className="flex size-9 items-center justify-center rounded-xl bg-teal-600 text-xs font-bold text-white">
                                QC
                            </div>
                        )}
                        <div className="leading-tight">
                            <p className="text-sm font-bold">{clinic.name}</p>
                            <p className="text-[11px] text-muted-foreground">
                                Area Paziente · {patient.full_name}
                            </p>
                        </div>
                    </div>

                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => router.post('/portale/logout')}
                    >
                        <LogOut className="mr-1.5 size-4" />
                        Esci
                    </Button>
                </div>
            </header>

            <main className="mx-auto max-w-4xl space-y-6 px-4 py-6">
                {/* Summary Banner */}
                <section className="rounded-2xl bg-gradient-to-br from-teal-700 to-slate-900 p-6 text-white shadow-sm">
                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p className="text-xs text-teal-200">
                                Benvenuto nella tua cartella personale
                            </p>
                            <h1 className="mt-1 text-2xl font-bold">
                                Ciao {patient.first_name}
                            </h1>
                            {patient.fiscal_code && (
                                <p className="mt-0.5 font-mono text-xs text-teal-100">
                                    CF: {patient.fiscal_code}
                                </p>
                            )}
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="secondary">
                                <a href={checkInUrl}>
                                    <FileText className="mr-1.5 size-3.5" />
                                    Aggiorna Anamnesi
                                </a>
                            </Button>

                            {clinic.stripe_connect_enabled && (
                                <Dialog
                                    open={payOpen}
                                    onOpenChange={setPayOpen}
                                >
                                    <DialogTrigger asChild>
                                        <Button
                                            size="sm"
                                            className="bg-emerald-500 text-slate-950 hover:bg-emerald-400"
                                        >
                                            <CreditCard className="mr-1.5 size-4" />
                                            Paga Online (Stripe)
                                        </Button>
                                    </DialogTrigger>
                                    <DialogContent className="sm:max-w-md">
                                        <DialogHeader>
                                            <DialogTitle>
                                                Pagamento Diretto allo Studio
                                            </DialogTitle>
                                            <DialogDescription className="text-xs">
                                                Pagamento tracciabile via{' '}
                                                <strong>Stripe Connect</strong>{' '}
                                                accreditato direttamente sul
                                                conto di {clinic.name}{' '}
                                                (detraibile al 19% nel 730).
                                            </DialogDescription>
                                        </DialogHeader>

                                        <form
                                            onSubmit={submitPayment}
                                            className="space-y-4"
                                        >
                                            <div className="grid gap-1.5">
                                                <Label>Importo (€)</Label>
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    min="1"
                                                    value={
                                                        payForm.data.amount_eur
                                                    }
                                                    onChange={(e) =>
                                                        payForm.setData(
                                                            'amount_eur',
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        payForm.errors
                                                            .amount_eur
                                                    }
                                                />
                                            </div>

                                            {treatmentPlans.length > 0 && (
                                                <div className="grid gap-1.5">
                                                    <Label>Piano di cura</Label>
                                                    <select
                                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                        value={
                                                            payForm.data
                                                                .treatment_plan_id
                                                        }
                                                        onChange={(e) =>
                                                            payForm.setData(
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
                                                </div>
                                            )}

                                            <div className="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
                                                <p className="flex items-center gap-1.5 font-semibold">
                                                    <Lock className="size-3.5" />
                                                    Stripe Connect Sandbox
                                                    Locale · PSD2 SCA
                                                </p>
                                                <p className="mt-1 opacity-85">
                                                    Carta test •••• 4242 ·
                                                    Riconciliazione immediata +
                                                    ricevuta sanitaria PDF
                                                    conforme B2C.
                                                </p>
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={payForm.processing}
                                                className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                            >
                                                Conferma Pagamento di €
                                                {payForm.data.amount_eur}
                                            </Button>
                                        </form>
                                    </DialogContent>
                                </Dialog>
                            )}
                        </div>
                    </div>

                    <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-xl bg-white/10 p-3">
                            <p className="text-[11px] text-teal-100">
                                Totale Piani
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(summary.total_planned_cents)}
                            </p>
                        </div>
                        <div className="rounded-xl bg-emerald-400/20 p-3">
                            <p className="text-[11px] text-emerald-100">
                                Già Pagato
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(summary.total_paid_cents)}
                            </p>
                        </div>
                        <div className="rounded-xl bg-amber-400/20 p-3">
                            <p className="text-[11px] text-amber-100">
                                Residuo da Saldare
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(summary.balance_due_cents)}
                            </p>
                        </div>
                        <div className="rounded-xl bg-white/10 p-3">
                            <p className="text-[11px] text-teal-100">
                                Detraibile 730 (19%)
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(summary.deductible_730_cents)}
                            </p>
                        </div>
                    </div>
                </section>

                {/* Payments Statement + Receipts */}
                <Card>
                    <CardHeader className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <CreditCard className="size-4 text-teal-600" />
                                Prospetto Pagamenti &amp; Ricevute Sanitarie (
                                {payments.length})
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Tutti i pagamenti POS, Bonifico e Stripe Connect
                                sono tracciabili per il 730 precompilato.
                            </CardDescription>
                        </div>
                        {clinic.iban && (
                            <span className="rounded-lg bg-muted px-2.5 py-1 font-mono text-[11px] text-muted-foreground">
                                IBAN Studio: {clinic.iban}
                            </span>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {payments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nessun pagamento ancora registrato.
                            </p>
                        ) : (
                            payments.map((payment) => (
                                <div
                                    key={payment.id}
                                    className="flex flex-col justify-between gap-3 rounded-xl border border-border p-3.5 text-xs sm:flex-row sm:items-center"
                                >
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-sm font-bold">
                                                {formatEur(
                                                    payment.amount_cents,
                                                )}
                                            </span>
                                            <Badge variant="outline">
                                                {payment.method_label}
                                            </Badge>
                                            {payment.is_traceable && (
                                                <Badge className="bg-emerald-600 text-[10px] text-white">
                                                    Tracciato · Detraibile 730
                                                </Badge>
                                            )}
                                            {payment.reconciliation_status ===
                                                'reconciled' && (
                                                <span className="inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-400">
                                                    <CheckCircle2 className="size-3.5" />
                                                    Contabilizzato
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-muted-foreground">
                                            {new Date(
                                                payment.paid_at,
                                            ).toLocaleString('it-IT')}
                                            {payment.receipt_reference
                                                ? ` · Rif. ${payment.receipt_reference}`
                                                : ''}
                                        </p>
                                    </div>

                                    <Button asChild size="sm" variant="outline">
                                        <Link
                                            href={`/portale/receipts/${payment.id}`}
                                        >
                                            <Printer className="mr-1.5 size-3.5" />
                                            Ricevuta PDF
                                        </Link>
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Treatment Plans & Appointments */}
                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ClipboardList className="size-4 text-teal-600" />
                                I miei Piani di Cura ({treatmentPlans.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {treatmentPlans.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Nessun piano di cura attivo.
                                </p>
                            ) : (
                                treatmentPlans.map((plan) => (
                                    <div
                                        key={plan.id}
                                        className="rounded-xl border border-border p-3 text-xs"
                                    >
                                        <div className="flex items-center justify-between font-semibold">
                                            <span>{plan.title}</span>
                                            <span>
                                                {formatEur(plan.total_cents)}
                                            </span>
                                        </div>
                                        <ul className="mt-2 space-y-1 text-muted-foreground">
                                            {plan.items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="flex justify-between"
                                                >
                                                    <span>
                                                        {item.tooth_fdi
                                                            ? `[#${item.tooth_fdi}] `
                                                            : ''}
                                                        {item.title}
                                                    </span>
                                                    <span>
                                                        {formatEur(
                                                            item.price_cents,
                                                        )}{' '}
                                                        ({item.status})
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <CalendarDays className="size-4 text-sky-600" />
                                I miei Appuntamenti ({appointments.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5">
                            {appointments.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Nessun appuntamento presente.
                                </p>
                            ) : (
                                appointments.map((appt) => (
                                    <div
                                        key={appt.id}
                                        className="flex items-center justify-between rounded-xl border border-border p-3 text-xs"
                                    >
                                        <div>
                                            <p className="font-semibold">
                                                {appt.service_name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {new Date(
                                                    appt.starts_at,
                                                ).toLocaleString('it-IT')}{' '}
                                                · {appt.doctor_name}
                                            </p>
                                        </div>
                                        <Badge variant="secondary">
                                            {appt.status_label}
                                        </Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* Italian STS Opt-out control */}
                <Card>
                    <CardContent className="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                        <div className="space-y-0.5 text-xs">
                            <p className="flex items-center gap-1.5 font-semibold">
                                <ShieldCheck className="size-4 text-emerald-600" />
                                Trasmissione Sistema Tessera Sanitaria (730
                                Precompilato)
                            </p>
                            <p className="text-muted-foreground">
                                {patient.sts_opposition
                                    ? 'Hai esercitato l’opposizione: le nuove spese non verranno trasmesse al Sistema TS.'
                                    : 'Invio attivo: le spese sanitarie tracciate verranno trasmesse entro il 31 gennaio per la detrazione 730.'}
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={toggleSts}
                        >
                            {patient.sts_opposition
                                ? 'Riattiva invio Sistema TS'
                                : 'Esercita opposizione STS'}
                        </Button>
                    </CardContent>
                </Card>
            </main>
        </div>
    );
}
