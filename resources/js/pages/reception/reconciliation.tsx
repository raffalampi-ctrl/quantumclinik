import { Head, router, useForm } from '@inertiajs/react';
import {
    Building2,
    CheckCircle2,
    CreditCard,
    Landmark,
    Link2,
    RefreshCw,
    Sparkles,
    Upload,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type BankTransactionItem = {
    id: number;
    provider: string;
    booking_date: string;
    amount_cents: number;
    fee_cents: number;
    channel: string;
    channel_label: string;
    counterparty_name: string | null;
    description: string | null;
    status: string;
    linked_payments: {
        id: number;
        patient_name: string;
        amount_cents: number;
        receipt_reference: string | null;
    }[];
};

type UnreconciledPaymentItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    amount_cents: number;
    method: string;
    method_label: string;
    is_traceable: boolean;
    sts_status: string;
    paid_at: string;
    receipt_reference: string | null;
};

type ReconciliationProps = {
    bankingSettings: {
        clinic_name: string;
        iban: string | null;
        stripe_connect_account_id: string | null;
        stripe_connect_enabled: boolean;
        bank_feed_provider: string;
    };
    stats: {
        total_collected_cents: number;
        traceable_cents: number;
        reconciled_cents: number;
        unreconciled_count: number;
        unmatched_transactions_count: number;
        total_fees_cents: number;
    };
    transactions: BankTransactionItem[];
    unreconciledPayments: UnreconciledPaymentItem[];
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export default function ReceptionReconciliation({
    bankingSettings,
    stats,
    transactions,
    unreconciledPayments,
}: ReconciliationProps) {
    const [selectedTxId, setSelectedTxId] = useState<number | null>(null);
    const [selectedPaymentIds, setSelectedPaymentIds] = useState<number[]>([]);

    const settingsForm = useForm({
        iban: bankingSettings.iban ?? '',
        bank_feed_provider: bankingSettings.bank_feed_provider,
        stripe_connect_enabled: bankingSettings.stripe_connect_enabled,
    });

    const csvForm = useForm<{ csv_file: File | null }>({
        csv_file: null,
    });

    const saveSettings = (event: FormEvent) => {
        event.preventDefault();
        settingsForm.post('/reconciliation/banking-settings', {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(
                    'Configurazione bancaria e Stripe Connect salvata',
                ),
        });
    };

    const uploadCsv = (event: FormEvent) => {
        event.preventDefault();
        csvForm.post('/reconciliation/import-csv', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                csvForm.reset();
                toast.success(
                    'Estratto conto CSV importato e riconciliazione eseguita',
                );
            },
        });
    };

    const simulateFeed = () => {
        router.post(
            '/reconciliation/simulate-feed',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Movimenti bancari simulati (Bonifico SEPA + Lotto POS)',
                    ),
            },
        );
    };

    const runAutoMatch = () => {
        router.post(
            '/reconciliation/auto-match',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Riconciliazione automatica (1-a-1 e Lotto POS) completata',
                    ),
            },
        );
    };

    const togglePayment = (id: number) => {
        setSelectedPaymentIds((prev) =>
            prev.includes(id) ? prev.filter((p) => p !== id) : [...prev, id],
        );
    };

    const runManualMatch = () => {
        if (selectedTxId === null || selectedPaymentIds.length === 0) {
            return;
        }

        router.post(
            '/reconciliation/manual-match',
            {
                bank_transaction_id: selectedTxId,
                payment_ids: selectedPaymentIds,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedTxId(null);
                    setSelectedPaymentIds([]);
                    toast.success('Movimento riconciliato manualmente');
                },
            },
        );
    };

    return (
        <>
            <Head title="Riconciliazione Bancaria & Stripe Connect" />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                    <div>
                        <h1 className="flex items-center gap-2.5 text-3xl font-medium tracking-tight md:text-4xl">
                            <Landmark className="size-7 text-primary" />
                            Riconciliazione &amp; Banca
                        </h1>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Abbina estratti conto ai pagamenti dei pazienti
                            (1-a-1 e Lotti POS giornalieri) con tracciabilità
                            detrazione 730 / STS.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={simulateFeed}
                        >
                            <Sparkles className="mr-1.5 size-4 text-teal-600" />
                            Simula Estratto Conto
                        </Button>
                        <Button
                            type="button"
                            className="bg-teal-600 text-white hover:bg-teal-700"
                            onClick={runAutoMatch}
                        >
                            <RefreshCw className="mr-1.5 size-4" />
                            Auto-Riconcilia (1-a-1 + POS)
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Totale Incassato</CardDescription>
                            <CardTitle className="text-2xl">
                                {formatEur(stats.total_collected_cents)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Tracciabile 730: {formatEur(stats.traceable_cents)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Riconciliato in Banca
                            </CardDescription>
                            <CardTitle className="text-2xl text-emerald-600">
                                {formatEur(stats.reconciled_cents)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Da riconciliare: {stats.unreconciled_count} incassi
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Movimenti Bancari Aperti
                            </CardDescription>
                            <CardTitle className="text-2xl text-amber-600">
                                {stats.unmatched_transactions_count}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Bonifici / Lotti POS da abbinare
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Commissioni POS / Stripe
                            </CardDescription>
                            <CardTitle className="text-2xl">
                                {formatEur(stats.total_fees_cents)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Calcolate automaticamente sugli accrediti
                        </CardContent>
                    </Card>
                </div>

                {/* Banking Settings + CSV Import */}
                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Building2 className="size-4 text-teal-600" />
                                Conto Clinica, Open Banking PSD2 &amp; Stripe
                                Connect
                            </CardTitle>
                            <CardDescription className="text-xs">
                                I pagamenti online dei pazienti transitano
                                direttamente sul conto Stripe Connect della
                                clinica (conforme PSD2).
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={saveSettings}
                                className="space-y-3 text-xs"
                            >
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            IBAN Studio (per bonifici pazienti)
                                        </Label>
                                        <Input
                                            placeholder="IT60X0542811101000000123456"
                                            value={settingsForm.data.iban}
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'iban',
                                                    e.target.value.toUpperCase(),
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Connettore Estratto Conto
                                        </Label>
                                        <select
                                            className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                                            value={
                                                settingsForm.data
                                                    .bank_feed_provider
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'bank_feed_provider',
                                                    e.target.value,
                                                )
                                            }
                                        >
                                            <option value="csv_manual">
                                                Import CSV / CBI Manuale
                                            </option>
                                            <option value="fabrick">
                                                Fabrick Open Banking (PSD2
                                                Italia)
                                            </option>
                                            <option value="tink">
                                                Tink / Visa Open Banking (PSD2)
                                            </option>
                                        </select>
                                    </div>
                                </div>

                                <label className="flex cursor-pointer items-center justify-between rounded-lg border border-border p-3">
                                    <div>
                                        <p className="font-semibold">
                                            Abilita Pagamenti Online Stripe
                                            Connect nel Portale Paziente
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            {bankingSettings.stripe_connect_account_id
                                                ? `Account Connect collegato: ${bankingSettings.stripe_connect_account_id}`
                                                : 'Genera account Stripe Connect sandbox locale'}
                                        </p>
                                    </div>
                                    <input
                                        type="checkbox"
                                        checked={
                                            settingsForm.data
                                                .stripe_connect_enabled
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'stripe_connect_enabled',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                </label>

                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={settingsForm.processing}
                                >
                                    Salva Configurazione Bancaria
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Upload className="size-4 text-sky-600" />
                                Importa Estratto Conto CSV
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Colonne supportate:{' '}
                                <code>
                                    data;importo;ordinante;causale
                                </code> (es.{' '}
                                <code>
                                    18/12/2026;140,00;Moretti Alessandro;Saldo
                                    RIC-2026-002
                                </code>
                                ).
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={uploadCsv} className="space-y-3">
                                <Input
                                    type="file"
                                    accept=".csv,.txt,text/csv"
                                    onChange={(e) =>
                                        csvForm.setData(
                                            'csv_file',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                    required
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant="outline"
                                    disabled={
                                        csvForm.processing ||
                                        csvForm.data.csv_file === null
                                    }
                                >
                                    <Upload className="mr-1.5 size-3.5" />
                                    Importa e Riconcilia Automaticamente
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                {/* Reconciliation Board in Dark Petrol Stage */}
                <div className="quantum-stage-dark grid gap-6 rounded-[28px] p-4 md:p-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Movimenti Bancari ({transactions.length})
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Seleziona un movimento aperto per abbinarlo
                                manualmente a uno o più incassi (anche Lotto
                                POS).
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2.5">
                            {transactions.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Nessun movimento bancario ancora importato.
                                    Usa &ldquo;Simula Estratto Conto&rdquo; o
                                    carica un file CSV.
                                </p>
                            ) : (
                                transactions.map((tx) => {
                                    const isSelected = selectedTxId === tx.id;
                                    return (
                                        <div
                                            key={tx.id}
                                            onClick={() =>
                                                tx.status === 'unmatched' &&
                                                setSelectedTxId(
                                                    isSelected ? null : tx.id,
                                                )
                                            }
                                            className={`rounded-xl border p-3 text-xs transition ${
                                                tx.status === 'unmatched'
                                                    ? 'cursor-pointer hover:border-teal-500'
                                                    : ''
                                            } ${
                                                isSelected
                                                    ? 'border-teal-600 bg-teal-50/70 ring-1 ring-teal-600 dark:bg-teal-950/30'
                                                    : 'border-border'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-2 font-semibold">
                                                    <span>
                                                        {formatEur(
                                                            tx.amount_cents,
                                                        )}
                                                    </span>
                                                    <Badge
                                                        variant="outline"
                                                        className="text-[10px]"
                                                    >
                                                        {tx.channel_label}
                                                    </Badge>
                                                    {tx.fee_cents > 0 && (
                                                        <span className="text-[10px] font-normal text-muted-foreground">
                                                            (comm.{' '}
                                                            {formatEur(
                                                                tx.fee_cents,
                                                            )}
                                                            )
                                                        </span>
                                                    )}
                                                </div>
                                                <Badge
                                                    variant={
                                                        tx.status ===
                                                        'reconciled'
                                                            ? 'secondary'
                                                            : 'destructive'
                                                    }
                                                    className="text-[10px]"
                                                >
                                                    {tx.status === 'reconciled'
                                                        ? 'Riconciliato'
                                                        : 'Da abbinare'}
                                                </Badge>
                                            </div>
                                            <p className="mt-1 font-medium">
                                                {tx.counterparty_name ??
                                                    'Movimento bancario'}{' '}
                                                · {tx.booking_date}
                                            </p>
                                            {tx.description && (
                                                <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                    {tx.description}
                                                </p>
                                            )}
                                            {tx.linked_payments.length > 0 && (
                                                <div className="mt-2 flex flex-wrap gap-1">
                                                    {tx.linked_payments.map(
                                                        (lp) => (
                                                            <span
                                                                key={lp.id}
                                                                className="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200"
                                                            >
                                                                <CheckCircle2 className="size-3" />
                                                                {
                                                                    lp.patient_name
                                                                }{' '}
                                                                (
                                                                {formatEur(
                                                                    lp.amount_cents,
                                                                )}
                                                                )
                                                            </span>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <CreditCard className="size-4 text-amber-600" />
                                    Incassi Tracciabili da Riconciliare (
                                    {unreconciledPayments.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Spunta uno o più incassi e clicca
                                    &ldquo;Abbina&rdquo;.
                                </CardDescription>
                            </div>
                            {selectedTxId !== null &&
                                selectedPaymentIds.length > 0 && (
                                    <Button
                                        size="sm"
                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                        onClick={runManualMatch}
                                    >
                                        <Link2 className="mr-1.5 size-3.5" />
                                        Abbina ({selectedPaymentIds.length})
                                    </Button>
                                )}
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {unreconciledPayments.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Tutti gli incassi tracciabili risultano già
                                    riconciliati!
                                </p>
                            ) : (
                                unreconciledPayments.map((payment) => (
                                    <label
                                        key={payment.id}
                                        className="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-border p-3 text-xs hover:bg-muted/40"
                                    >
                                        <div className="flex items-center gap-2.5">
                                            <input
                                                type="checkbox"
                                                checked={selectedPaymentIds.includes(
                                                    payment.id,
                                                )}
                                                onChange={() =>
                                                    togglePayment(payment.id)
                                                }
                                            />
                                            <div>
                                                <p className="font-semibold">
                                                    {payment.patient_name} ·{' '}
                                                    {formatEur(
                                                        payment.amount_cents,
                                                    )}
                                                </p>
                                                <p className="text-[11px] text-muted-foreground">
                                                    {payment.method_label} ·{' '}
                                                    {payment.paid_at}
                                                    {payment.receipt_reference
                                                        ? ` · ${payment.receipt_reference}`
                                                        : ''}
                                                </p>
                                            </div>
                                        </div>
                                        <Badge
                                            variant="outline"
                                            className="text-[10px]"
                                        >
                                            STS: {payment.sts_status}
                                        </Badge>
                                    </label>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

ReceptionReconciliation.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Riconciliazione Bancaria', href: '/reconciliation' },
    ],
};
