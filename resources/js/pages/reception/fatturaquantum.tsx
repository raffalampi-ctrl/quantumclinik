import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpenCheck,
    Building2,
    CheckCircle2,
    Copy,
    ExternalLink,
    FilePlus2,
    Landmark,
    Plus,
    ReceiptText,
    RefreshCw,
    Search,
    Settings2,
    SlidersHorizontal,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';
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

type QuantumInvoiceItem = {
    id: number;
    direction: string;
    document_type: string;
    external_invoice_id: string | null;
    invoice_number: string;
    counterparty_name: string;
    counterparty_vat: string | null;
    issue_date: string;
    due_date: string | null;
    net_cents: number;
    vat_cents: number;
    gross_cents: number;
    sdi_status: string;
    sdi_status_label: string;
    is_paid: boolean;
    source_type: string;
    synced_at: string | null;
};

type FatturaQuantumProps = {
    clinic: {
        id: number;
        name: string;
        facility_type: string;
        vat_number: string | null;
    };
    balanceSheet: {
        revenues_cents: number;
        traceable_revenues_cents: number;
        cash_revenues_cents: number;
        material_costs_cents: number;
        doctor_commissions_cents: number;
        operating_margin_cents: number;
        synced_active_count: number;
        synced_passive_count: number;
        unsynced_payments_count: number;
        unsynced_orders_count: number;
    };
    invoices: QuantumInvoiceItem[];
    connection: {
        fq_enabled: boolean;
        fq_driver: string;
        fq_web_url: string;
        fq_api_url: string;
        has_api_key: boolean;
        has_webhook_secret: boolean;
        webhook_url: string;
        quick_links: {
            portal: string;
            invoices: string;
            purchases: string;
            accounting: string;
            accountant: string;
        };
    };
};

function formatEurValue(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

function initialsOf(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'QC';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

export default function ReceptionFatturaQuantum({
    clinic,
    balanceSheet,
    invoices,
    connection,
}: FatturaQuantumProps) {
    const [directionFilter, setDirectionFilter] = useState<
        'all' | 'active' | 'passive'
    >('all');
    const [paymentFilter, setPaymentFilter] = useState<'all' | 'paid' | 'open'>(
        'all',
    );
    const [searchQuery, setSearchQuery] = useState('');
    const [selectedInvoiceId, setSelectedInvoiceId] = useState<number | null>(
        invoices[0]?.id ?? null,
    );
    const [syncing, setSyncing] = useState(false);
    const [b2bModalOpen, setB2bModalOpen] = useState(false);
    const [showBridgeSettings, setShowBridgeSettings] = useState(true);

    const b2bForm = useForm({
        counterparty_name: '',
        counterparty_vat: '',
        sdi_code: '0000000',
        description:
            clinic.facility_type === 'dental_lab'
                ? 'Fornitura protesi fissa in zirconia CAD/CAM su misura'
                : 'Convenzione sanitaria odontoiatrica aziendale',
        amount_eur: '450.00',
        vat_rate: '22',
    });

    const settingsForm = useForm({
        fq_enabled: connection.fq_enabled,
        fq_driver: connection.fq_driver,
        fq_web_url: connection.fq_web_url,
        fq_api_url: connection.fq_api_url,
        fq_api_key: '',
        fq_webhook_secret: '',
    });

    useEffect(() => {
        settingsForm.setData({
            fq_enabled: connection.fq_enabled,
            fq_driver: connection.fq_driver,
            fq_web_url: connection.fq_web_url,
            fq_api_url: connection.fq_api_url,
            fq_api_key: '',
            fq_webhook_secret: '',
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [clinic.id]);

    const pendingToSync =
        balanceSheet.unsynced_payments_count +
        balanceSheet.unsynced_orders_count;

    const marginPercent =
        balanceSheet.revenues_cents > 0
            ? Math.round(
                  (balanceSheet.operating_margin_cents /
                      balanceSheet.revenues_cents) *
                      100,
              )
            : 0;

    const traceablePercent =
        balanceSheet.traceable_revenues_cents +
            balanceSheet.cash_revenues_cents >
        0
            ? Math.round(
                  (balanceSheet.traceable_revenues_cents /
                      (balanceSheet.traceable_revenues_cents +
                          balanceSheet.cash_revenues_cents)) *
                      100,
              )
            : 100;

    const activeCount = invoices.filter((i) => i.direction === 'active').length;
    const passiveCount = invoices.filter(
        (i) => i.direction === 'passive',
    ).length;

    const filteredInvoices = useMemo(() => {
        const needle = searchQuery.trim().toLowerCase();
        return invoices.filter((inv) => {
            if (
                directionFilter !== 'all' &&
                inv.direction !== directionFilter
            ) {
                return false;
            }
            if (paymentFilter === 'paid' && !inv.is_paid) {
                return false;
            }
            if (paymentFilter === 'open' && inv.is_paid) {
                return false;
            }
            if (needle !== '') {
                const hay =
                    `${inv.invoice_number} ${inv.counterparty_name} ${inv.counterparty_vat ?? ''} ${inv.external_invoice_id ?? ''}`.toLowerCase();
                if (!hay.includes(needle)) {
                    return false;
                }
            }
            return true;
        });
    }, [invoices, directionFilter, paymentFilter, searchQuery]);

    const selectedInvoice =
        filteredInvoices.find((inv) => inv.id === selectedInvoiceId) ??
        filteredInvoices[0] ??
        null;

    const activeFilterCount =
        (directionFilter !== 'all' ? 1 : 0) +
        (paymentFilter !== 'all' ? 1 : 0) +
        (searchQuery.trim() !== '' ? 1 : 0);

    const handleSync = () => {
        setSyncing(true);
        router.post(
            '/fatturaquantum/sync',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success('Sincronizzazione FatturaQuantum completata'),
                onFinish: () => setSyncing(false),
            },
        );
    };

    const handleCreateB2B = (event: FormEvent) => {
        event.preventDefault();
        b2bForm.post('/fatturaquantum/invoices', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Fattura B2B emessa e sincronizzata con FatturaQuantum',
                );
                b2bForm.reset('counterparty_name', 'counterparty_vat');
                setB2bModalOpen(false);
            },
        });
    };

    const handleSaveSettings = (event: FormEvent) => {
        event.preventDefault();
        settingsForm.post('/fatturaquantum/settings', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Impostazioni FatturaQuantum aggiornate');
                settingsForm.setData({
                    ...settingsForm.data,
                    fq_api_key: '',
                    fq_webhook_secret: '',
                });
            },
        });
    };

    const copyWebhookUrl = async () => {
        try {
            await navigator.clipboard.writeText(connection.webhook_url);
            toast.success('URL Webhook copiato negli appunti');
        } catch {
            toast.error('Copia manuale richiesta');
        }
    };

    const recentAvatars = invoices.slice(0, 6);

    return (
        <>
            <Head title="FatturaQuantum — Bilancio & Fatture" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                {/* Page Header (Reference Style: Big airy title left + circle utility + pill CTA right) */}
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-medium tracking-tight text-foreground md:text-4xl">
                            Fatture & Bilancio
                        </h1>
                        <Badge
                            variant="outline"
                            className={
                                connection.fq_driver === 'http'
                                    ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'border-primary/35 bg-primary/10 text-primary'
                            }
                        >
                            {connection.fq_driver === 'http'
                                ? 'Bridge API Live'
                                : 'Bridge Locale (Mock)'}
                        </Badge>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={() =>
                                setShowBridgeSettings((prev) => !prev)
                            }
                            aria-label="Configurazione bridge"
                            title="Configurazione RL Quantum Bridge"
                            className="quantum-circle-btn inline-flex size-10 items-center justify-center rounded-full text-foreground/80 hover:text-foreground"
                        >
                            <SlidersHorizontal className="size-4" />
                        </button>

                        <Button
                            variant="outline"
                            onClick={handleSync}
                            disabled={syncing}
                            className="h-10 gap-2 px-4"
                        >
                            <RefreshCw
                                className={`size-4 ${syncing ? 'animate-spin' : ''}`}
                            />
                            Sincronizza Ora
                            {pendingToSync > 0 && (
                                <span className="inline-flex size-5 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-primary-foreground">
                                    {pendingToSync}
                                </span>
                            )}
                        </Button>

                        <Button
                            variant="outline"
                            onClick={() => setB2bModalOpen(true)}
                            className="h-10 gap-2 px-5"
                        >
                            <FilePlus2 className="size-4" />
                            Emetti Fattura B2B
                        </Button>
                    </div>
                </div>

                {/* Top Bento Grid (62% / 38% split matching reference layout) */}
                <div className="grid gap-4 lg:grid-cols-12">
                    {/* Left Bento Card: 3 KPIs + Hatched Timeline + Counterparty Avatar Clusters */}
                    <Card className="justify-between gap-6 p-6 lg:col-span-7">
                        <div className="grid gap-6 sm:grid-cols-3">
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Ricavi & Incassi Studio
                                </p>
                                <p className="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums md:text-[28px]">
                                    <span className="mr-0.5 font-normal text-muted-foreground">
                                        €
                                    </span>
                                    {formatEurValue(
                                        balanceSheet.revenues_cents,
                                    )}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Tracciabili 730: {traceablePercent}%
                                </p>
                            </div>

                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Costi Materiali & Fornitori
                                </p>
                                <p className="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums md:text-[28px]">
                                    <span className="mr-0.5 font-normal text-muted-foreground">
                                        €
                                    </span>
                                    {formatEurValue(
                                        balanceSheet.material_costs_cents,
                                    )}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Conto acquisti 4101
                                </p>
                            </div>

                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Provvigioni Dottori
                                </p>
                                <p className="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums md:text-[28px]">
                                    <span className="mr-0.5 font-normal text-muted-foreground">
                                        €
                                    </span>
                                    {formatEurValue(
                                        balanceSheet.doctor_commissions_cents,
                                    )}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Su piani completati
                                </p>
                            </div>
                        </div>

                        {/* Hatched Progress Timeline matching Reference */}
                        <div className="space-y-3 pt-1">
                            <div className="grid grid-cols-4 text-[11px] font-medium text-muted-foreground">
                                <span>Incassi B2C</span>
                                <span>Fatture B2B</span>
                                <span>Fornitori</span>
                                <span className="text-right">Bilancio CEE</span>
                            </div>

                            <div className="relative flex h-2.5 w-full items-center rounded-full bg-muted/80">
                                <div
                                    className="quantum-timeline-hatch h-full rounded-full transition-all"
                                    style={{
                                        width: `${Math.max(18, Math.min(100, traceablePercent))}%`,
                                    }}
                                />
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <div className="flex items-center -space-x-2">
                                    {recentAvatars.length > 0 ? (
                                        recentAvatars.map((inv) => (
                                            <button
                                                key={inv.id}
                                                type="button"
                                                onClick={() =>
                                                    setSelectedInvoiceId(inv.id)
                                                }
                                                title={`${inv.counterparty_name} · ${inv.invoice_number}`}
                                                className="inline-flex size-8 items-center justify-center rounded-full border-2 border-card bg-primary/15 text-[11px] font-semibold text-primary transition hover:z-10 hover:scale-110"
                                            >
                                                {initialsOf(
                                                    inv.counterparty_name,
                                                )}
                                            </button>
                                        ))
                                    ) : (
                                        <span className="text-xs text-muted-foreground">
                                            Clicca &ldquo;Sincronizza Ora&rdquo;
                                            per popolare la timeline contabile.
                                        </span>
                                    )}
                                </div>

                                <span className="text-xs text-muted-foreground">
                                    {balanceSheet.synced_active_count} attive ·{' '}
                                    {balanceSheet.synced_passive_count} passive
                                    sincronizzate · {clinic.name}
                                </span>
                            </div>
                        </div>
                    </Card>

                    {/* Right Bento Card: Margine Operativo + 3 Quick-Launch Mini Bento Cards + Dark Pill CTA */}
                    <Card className="justify-between gap-5 p-6 lg:col-span-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Margine Operativo Netto
                                </p>
                                <div className="mt-1.5 flex flex-wrap items-center gap-2.5">
                                    <p className="text-2xl font-semibold tracking-tight tabular-nums md:text-[30px]">
                                        <span className="mr-0.5 font-normal text-muted-foreground">
                                            €
                                        </span>
                                        {formatEurValue(
                                            balanceSheet.operating_margin_cents,
                                        )}
                                    </p>
                                    <Badge
                                        variant="secondary"
                                        className="bg-primary/12 text-primary"
                                    >
                                        Margine {marginPercent}%
                                    </Badge>
                                </div>
                            </div>

                            <a
                                href={connection.quick_links.portal}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Apri FatturaQuantum"
                                className="quantum-circle-btn inline-flex size-9 shrink-0 items-center justify-center rounded-full text-foreground/80 hover:text-primary"
                            >
                                <ArrowUpRight className="size-4" />
                            </a>
                        </div>

                        {/* 3 Bento Mini-Cards (Center card highlighted in signature QuantumClinik teal!) */}
                        <div className="grid grid-cols-3 gap-2.5">
                            <a
                                href={connection.quick_links.invoices}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="group flex flex-col justify-between rounded-[18px] border border-border/60 bg-background/70 p-3 transition hover:border-primary/45 hover:bg-background"
                            >
                                <div className="flex items-center justify-between">
                                    <ReceiptText className="size-4 text-primary" />
                                    <ArrowUpRight className="size-3.5 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        FatturePA
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Attive & SdI
                                    </p>
                                </div>
                            </a>

                            <a
                                href={connection.quick_links.accounting}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="group flex flex-col justify-between rounded-[18px] bg-primary p-3 text-primary-foreground shadow-sm transition hover:bg-primary/92"
                            >
                                <div className="flex items-center justify-between">
                                    <BookOpenCheck className="size-4" />
                                    <ArrowUpRight className="size-3.5 opacity-85 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        Bilancio CEE
                                    </p>
                                    <p className="text-[11px] opacity-85">
                                        Prima Nota
                                    </p>
                                </div>
                            </a>

                            <a
                                href={connection.quick_links.accountant}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="group flex flex-col justify-between rounded-[18px] border border-border/60 bg-background/70 p-3 transition hover:border-primary/45 hover:bg-background"
                            >
                                <div className="flex items-center justify-between">
                                    <Landmark className="size-4 text-primary" />
                                    <ArrowUpRight className="size-3.5 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        Commercialista
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Export IVA
                                    </p>
                                </div>
                            </a>
                        </div>

                        <div className="flex items-center justify-between gap-2 pt-1">
                            <a
                                href={connection.quick_links.purchases}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition hover:text-primary"
                            >
                                Fatture passive fornitori
                                <ExternalLink className="size-3" />
                            </a>

                            <a
                                href={connection.quick_links.portal}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="quantum-pill-dock inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition hover:opacity-92"
                            >
                                Apri FatturaQuantum
                                <ExternalLink className="size-3.5" />
                            </a>
                        </div>
                    </Card>
                </div>

                {/* Pill Filter Bar (Reference Style) */}
                <div className="flex flex-wrap items-center justify-between gap-3 px-1">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <div className="flex items-center gap-2 pr-1">
                            <span className="text-xs font-semibold text-foreground">
                                Filtri attivi
                            </span>
                            <span className="inline-flex size-5 items-center justify-center rounded-full bg-[#122228] text-[11px] font-semibold text-white dark:bg-primary dark:text-primary-foreground">
                                {activeFilterCount}
                            </span>
                        </div>

                        <select
                            aria-label="Filtra per stato pagamento"
                            value={paymentFilter}
                            onChange={(e) =>
                                setPaymentFilter(
                                    e.target.value as 'all' | 'paid' | 'open',
                                )
                            }
                            className="quantum-circle-btn h-9 rounded-full px-4 py-0 text-xs leading-9 font-medium text-foreground outline-none"
                        >
                            <option value="all">Tutti gli stati incasso</option>
                            <option value="paid">Solo saldate</option>
                            <option value="open">Solo aperte</option>
                        </select>

                        <span className="quantum-circle-btn hidden h-9 items-center rounded-full px-4 text-xs text-muted-foreground sm:inline-flex">
                            {clinic.name}
                        </span>
                    </div>

                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-3.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Cerca numero o cliente..."
                            className="h-9 pl-9 text-xs"
                        />
                    </div>
                </div>

                {/* Signature Deep Petrol-Charcoal Master-Detail Stage + Centered Notched Pill Tabs */}
                <section className="relative mt-4">
                    {/* Floating Centered Pill Tab Bar notched over the top edge of the dark stage */}
                    <div className="relative z-10 -mb-5 flex justify-center">
                        <div className="inline-flex items-center gap-1 rounded-full border border-border/70 bg-white/95 p-1.5 shadow-md backdrop-blur-xl dark:bg-card">
                            <button
                                type="button"
                                onClick={() => setDirectionFilter('all')}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                    directionFilter === 'all'
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-foreground/75 hover:bg-muted',
                                )}
                            >
                                <span>Tutti i documenti</span>
                                <span
                                    className={cn(
                                        'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                        directionFilter === 'all'
                                            ? 'bg-white text-primary'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    {invoices.length}
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setDirectionFilter('active')}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                    directionFilter === 'active'
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-foreground/75 hover:bg-muted',
                                )}
                            >
                                <span>Attive</span>
                                <span
                                    className={cn(
                                        'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                        directionFilter === 'active'
                                            ? 'bg-white text-primary'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    {activeCount}
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setDirectionFilter('passive')}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                    directionFilter === 'passive'
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-foreground/75 hover:bg-muted',
                                )}
                            >
                                <span>Passive</span>
                                <span
                                    className={cn(
                                        'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                        directionFilter === 'passive'
                                            ? 'bg-white text-primary'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    {passiveCount}
                                </span>
                            </button>
                        </div>
                    </div>

                    {/* Dark Master-Detail Container */}
                    <div className="quantum-stage-dark rounded-[28px] p-5 pt-10 text-slate-100 md:p-7 md:pt-11">
                        <div className="grid gap-6 lg:grid-cols-12">
                            {/* Left Master List */}
                            <div className="flex flex-col gap-3 lg:col-span-5">
                                <div className="flex items-center justify-between px-1">
                                    <h2 className="text-base font-medium text-white">
                                        Registro Documenti Sincronizzati
                                    </h2>
                                    <span className="text-xs text-slate-400">
                                        {filteredInvoices.length} voci
                                    </span>
                                </div>

                                {filteredInvoices.length === 0 ? (
                                    <div className="flex flex-col items-center justify-center gap-3 rounded-3xl border border-dashed border-white/15 bg-white/[0.03] px-4 py-12 text-center">
                                        <p className="text-sm font-medium text-slate-200">
                                            Nessun documento sincronizzato
                                        </p>
                                        <p className="max-w-xs text-xs text-slate-400">
                                            Sincronizza incassi e ordini oppure
                                            emetti una nuova fattura B2B.
                                        </p>
                                        <Button
                                            size="sm"
                                            onClick={handleSync}
                                            disabled={syncing}
                                            className="mt-1 gap-2"
                                        >
                                            <RefreshCw
                                                className={`size-3.5 ${syncing ? 'animate-spin' : ''}`}
                                            />
                                            Sincronizza Ora
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex max-h-[430px] flex-col gap-2 overflow-y-auto pr-1">
                                        {filteredInvoices.map((inv) => {
                                            const isSelected =
                                                selectedInvoice?.id === inv.id;
                                            return (
                                                <button
                                                    key={inv.id}
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedInvoiceId(
                                                            inv.id,
                                                        )
                                                    }
                                                    className={cn(
                                                        'flex w-full items-center justify-between gap-3 rounded-full border px-3.5 py-2.5 text-left transition-all',
                                                        isSelected
                                                            ? 'border-teal-300/50 bg-[#568992]/85 text-white shadow-md'
                                                            : 'border-white/10 bg-white/[0.04] text-slate-200 hover:border-white/20 hover:bg-white/[0.08]',
                                                    )}
                                                >
                                                    <div className="flex min-w-0 items-center gap-3">
                                                        <span
                                                            className={cn(
                                                                'flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                                                                isSelected
                                                                    ? 'bg-white text-[#122228]'
                                                                    : 'bg-white/10 text-teal-200',
                                                            )}
                                                        >
                                                            {initialsOf(
                                                                inv.counterparty_name,
                                                            )}
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="truncate text-sm font-semibold">
                                                                {
                                                                    inv.invoice_number
                                                                }
                                                            </p>
                                                            <p
                                                                className={cn(
                                                                    'truncate text-[11px]',
                                                                    isSelected
                                                                        ? 'text-teal-50/90'
                                                                        : 'text-slate-400',
                                                                )}
                                                            >
                                                                {
                                                                    inv.counterparty_name
                                                                }
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div className="flex shrink-0 items-center gap-2.5">
                                                        <span
                                                            className={cn(
                                                                'hidden rounded-full px-2.5 py-0.5 text-[10px] font-semibold sm:inline-flex',
                                                                isSelected
                                                                    ? 'bg-white text-[#122228]'
                                                                    : 'bg-white/10 text-slate-300',
                                                            )}
                                                        >
                                                            {inv.is_paid
                                                                ? 'Saldata'
                                                                : 'Aperta'}
                                                        </span>
                                                        <span className="text-sm font-semibold tabular-nums">
                                                            €
                                                            {formatEurValue(
                                                                inv.gross_cents,
                                                            )}
                                                        </span>
                                                    </div>
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>

                            {/* Right Frosted Slate-Teal Glass Detail Panel */}
                            <div className="flex flex-col justify-between lg:col-span-7">
                                <div className="quantum-stage-glass flex h-full flex-col justify-between gap-6 rounded-[24px] p-5 md:p-6">
                                    {selectedInvoice ? (
                                        <>
                                            {/* 3-Column Header inside Glass Panel */}
                                            <div className="grid gap-4 border-b border-white/15 pb-5 sm:grid-cols-3">
                                                <div>
                                                    <p className="text-[11px] font-medium text-teal-100/80">
                                                        Dettagli documento
                                                    </p>
                                                    <p className="mt-1 text-xl font-semibold tracking-tight text-white">
                                                        {
                                                            selectedInvoice.invoice_number
                                                        }
                                                    </p>
                                                    <span className="mt-1.5 inline-flex rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-medium text-white">
                                                        {
                                                            selectedInvoice.sdi_status_label
                                                        }
                                                    </span>
                                                </div>

                                                <div>
                                                    <p className="text-[11px] font-medium text-teal-100/80">
                                                        Studio Emittente
                                                    </p>
                                                    <div className="mt-1.5 flex items-center gap-2">
                                                        <span className="flex size-7 items-center justify-center rounded-full bg-white/20 text-white">
                                                            <Building2 className="size-3.5" />
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="truncate text-sm font-semibold text-white">
                                                                {clinic.name}
                                                            </p>
                                                            <p className="text-[11px] text-teal-100/75">
                                                                {
                                                                    selectedInvoice.document_type
                                                                }
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div>
                                                    <p className="text-[11px] font-medium text-teal-100/80">
                                                        Controparte
                                                    </p>
                                                    <div className="mt-1.5 flex items-center gap-2.5">
                                                        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-[#122228]">
                                                            {initialsOf(
                                                                selectedInvoice.counterparty_name,
                                                            )}
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="truncate text-sm font-semibold text-white">
                                                                {
                                                                    selectedInvoice.counterparty_name
                                                                }
                                                            </p>
                                                            <p className="truncate font-mono text-[11px] text-teal-100/75">
                                                                {selectedInvoice.counterparty_vat ??
                                                                    selectedInvoice.issue_date}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {/* 4-Column Translucent Bento Sub-Cards + Dashed "+" Quick-Emit Card */}
                                            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                                <div className="flex flex-col justify-between rounded-2xl border border-white/20 bg-white/12 p-4">
                                                    <div className="flex items-center justify-between text-teal-50/80">
                                                        <span className="text-[11px]">
                                                            Imponibile
                                                        </span>
                                                        <ArrowUpRight className="size-3.5" />
                                                    </div>
                                                    <div className="mt-5">
                                                        <p className="text-lg font-semibold text-white tabular-nums">
                                                            €
                                                            {formatEurValue(
                                                                selectedInvoice.net_cents,
                                                            )}
                                                        </p>
                                                        <p className="text-[11px] text-teal-100/75">
                                                            Netto documento
                                                        </p>
                                                    </div>
                                                </div>

                                                <div className="flex flex-col justify-between rounded-2xl border border-white/20 bg-white/12 p-4">
                                                    <div className="flex items-center justify-between text-teal-50/80">
                                                        <span className="text-[11px]">
                                                            Imposta IVA
                                                        </span>
                                                        <ArrowUpRight className="size-3.5" />
                                                    </div>
                                                    <div className="mt-5">
                                                        <p className="text-lg font-semibold text-white tabular-nums">
                                                            €
                                                            {formatEurValue(
                                                                selectedInvoice.vat_cents,
                                                            )}
                                                        </p>
                                                        <p className="text-[11px] text-teal-100/75">
                                                            {selectedInvoice.vat_cents ===
                                                            0
                                                                ? 'Esente Art. 10'
                                                                : 'IVA esposta'}
                                                        </p>
                                                    </div>
                                                </div>

                                                <div className="flex flex-col justify-between rounded-2xl border border-white/20 bg-white/12 p-4">
                                                    <div className="flex items-center justify-between text-teal-50/80">
                                                        <span className="text-[11px]">
                                                            ID Bridge
                                                        </span>
                                                        <ArrowUpRight className="size-3.5" />
                                                    </div>
                                                    <div className="mt-5">
                                                        <p className="truncate font-mono text-xs font-semibold text-white">
                                                            {selectedInvoice.external_invoice_id ??
                                                                'locale'}
                                                        </p>
                                                        <p className="mt-1 text-[11px] text-teal-100/75">
                                                            {selectedInvoice.direction ===
                                                            'active'
                                                                ? 'Ciclo Attivo'
                                                                : 'Ciclo Passivo'}
                                                        </p>
                                                    </div>
                                                </div>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setB2bModalOpen(true)
                                                    }
                                                    className="flex min-h-[112px] flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-white/35 bg-white/[0.06] p-4 text-white/85 transition hover:border-white/65 hover:bg-white/14"
                                                >
                                                    <Plus className="size-6" />
                                                    <span className="text-[11px] font-medium">
                                                        Nuova B2B
                                                    </span>
                                                </button>
                                            </div>

                                            {/* Footer Summary Row + Primary Pill CTA */}
                                            <div className="flex flex-wrap items-end justify-between gap-4 border-t border-white/15 pt-4">
                                                <div className="flex flex-wrap gap-6">
                                                    <div>
                                                        <p className="text-[11px] text-teal-100/75">
                                                            Data emissione
                                                        </p>
                                                        <p className="text-sm font-semibold text-white">
                                                            {
                                                                selectedInvoice.issue_date
                                                            }
                                                        </p>
                                                    </div>
                                                    <div>
                                                        <p className="text-[11px] text-teal-100/75">
                                                            Totale Documento
                                                        </p>
                                                        <p className="text-lg font-semibold text-white tabular-nums">
                                                            €
                                                            {formatEurValue(
                                                                selectedInvoice.gross_cents,
                                                            )}
                                                        </p>
                                                    </div>
                                                    <div>
                                                        <p className="text-[11px] text-teal-100/75">
                                                            Stato Incasso
                                                        </p>
                                                        <p className="inline-flex items-center gap-1 text-sm font-semibold text-white">
                                                            {selectedInvoice.is_paid && (
                                                                <CheckCircle2 className="size-3.5 text-teal-200" />
                                                            )}
                                                            {selectedInvoice.is_paid
                                                                ? 'Saldata'
                                                                : 'Aperta'}
                                                        </p>
                                                    </div>
                                                </div>

                                                <a
                                                    href={
                                                        connection.quick_links
                                                            .invoices
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center gap-2 rounded-full bg-primary px-5 py-2.5 text-xs font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90"
                                                >
                                                    Apri in FatturaQuantum
                                                    <ExternalLink className="size-3.5" />
                                                </a>
                                            </div>
                                        </>
                                    ) : (
                                        <div className="flex flex-1 flex-col items-center justify-center gap-2 py-12 text-center text-white/85">
                                            <ReceiptText className="size-8 opacity-75" />
                                            <p className="text-sm font-medium">
                                                Seleziona un documento dalla
                                                lista a sinistra
                                            </p>
                                            <p className="text-xs text-teal-100/75">
                                                Qui vedrai imponibile, IVA,
                                                stato SdI e il collegamento
                                                diretto a FatturaQuantum.
                                            </p>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Configurazione Connessione RL Quantum Bridge */}
                {showBridgeSettings && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Settings2 className="size-4 text-primary" />
                                Configurazione RL Quantum Bridge (Connessione
                                FatturaQuantum)
                            </CardTitle>
                            <CardDescription>
                                In modalità <strong>Locale (Mock)</strong>{' '}
                                lavori subito in locale senza avviare il server
                                Node di FatturaQuantum. Quando avvii
                                FatturaQuantum (<code>localhost:5174</code> /
                                API <code>localhost:4000</code>), seleziona{' '}
                                <strong>Live HTTP</strong> e inserisci la tua{' '}
                                <code>X-API-Key</code>.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={handleSaveSettings}
                                className="space-y-4"
                            >
                                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="fq_driver">
                                            Modalità Bridge
                                        </Label>
                                        <select
                                            id="fq_driver"
                                            value={settingsForm.data.fq_driver}
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'fq_driver',
                                                    e.target.value,
                                                )
                                            }
                                            className="flex h-9 w-full rounded-full border border-input bg-white/75 px-4 py-1 text-sm shadow-xs dark:bg-card/60"
                                        >
                                            <option value="mock">
                                                Locale Simulata (Mock)
                                            </option>
                                            <option value="http">
                                                Live HTTP (FatturaQuantum API)
                                            </option>
                                        </select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="fq_web_url">
                                            URL Web FatturaQuantum
                                        </Label>
                                        <Input
                                            id="fq_web_url"
                                            value={settingsForm.data.fq_web_url}
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'fq_web_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="http://localhost:5174"
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="fq_api_url">
                                            URL Backend API FatturaQuantum
                                        </Label>
                                        <Input
                                            id="fq_api_url"
                                            value={settingsForm.data.fq_api_url}
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'fq_api_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="http://localhost:4000"
                                        />
                                    </div>

                                    <div className="flex items-end pb-1">
                                        <label className="flex cursor-pointer items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    settingsForm.data.fq_enabled
                                                }
                                                onChange={(e) =>
                                                    settingsForm.setData(
                                                        'fq_enabled',
                                                        e.target.checked,
                                                    )
                                                }
                                                className="size-4 rounded border-input"
                                            />
                                            Sincronizzazione attiva per lo
                                            studio
                                        </label>
                                    </div>
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="fq_api_key">
                                            API Key FatturaQuantum (
                                            <code>X-API-Key</code>)
                                            {connection.has_api_key && (
                                                <Badge
                                                    variant="outline"
                                                    className="ml-2 text-[10px]"
                                                >
                                                    Configurata
                                                </Badge>
                                            )}
                                        </Label>
                                        <Input
                                            id="fq_api_key"
                                            type="password"
                                            value={settingsForm.data.fq_api_key}
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'fq_api_key',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder={
                                                connection.has_api_key
                                                    ? 'Lascia vuoto per mantenere la chiave salvata'
                                                    : 'fq_live_...'
                                            }
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="fq_webhook_secret">
                                            Webhook Secret HMAC-SHA256
                                            {connection.has_webhook_secret && (
                                                <Badge
                                                    variant="outline"
                                                    className="ml-2 text-[10px]"
                                                >
                                                    Configurato
                                                </Badge>
                                            )}
                                        </Label>
                                        <Input
                                            id="fq_webhook_secret"
                                            type="password"
                                            value={
                                                settingsForm.data
                                                    .fq_webhook_secret
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'fq_webhook_secret',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder={
                                                connection.has_webhook_secret
                                                    ? 'Lascia vuoto per mantenere il segreto salvato'
                                                    : 'whsec_...'
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="flex flex-col justify-between gap-3 rounded-2xl border border-border/60 bg-muted/40 p-3.5 sm:flex-row sm:items-center">
                                    <div className="min-w-0">
                                        <div className="text-xs font-medium text-muted-foreground">
                                            Endpoint Webhook da incollare in
                                            FatturaQuantum (aggiorna stati SdI e
                                            incassi in tempo reale)
                                        </div>
                                        <code className="mt-0.5 block truncate text-xs font-semibold">
                                            {connection.webhook_url}
                                        </code>
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={copyWebhookUrl}
                                        className="shrink-0 gap-1.5"
                                    >
                                        <Copy className="size-3.5" />
                                        Copia URL
                                    </Button>
                                </div>

                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        disabled={settingsForm.processing}
                                    >
                                        Salva Configurazione Bridge
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>

            {/* Modale Emissione Fattura B2B */}
            <Dialog open={b2bModalOpen} onOpenChange={setB2bModalOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Emetti Fattura Elettronica B2B (TD01)
                        </DialogTitle>
                        <DialogDescription>
                            Invia la fattura direttamente a FatturaQuantum per
                            generazione XML FatturaPA 1.2.2 e trasmissione SdI.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleCreateB2B} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="b2b_counterparty_name">
                                Ragione Sociale Cliente / Studio Destinatario
                            </Label>
                            <Input
                                id="b2b_counterparty_name"
                                required
                                value={b2bForm.data.counterparty_name}
                                onChange={(e) =>
                                    b2bForm.setData(
                                        'counterparty_name',
                                        e.target.value,
                                    )
                                }
                                placeholder="Es. Studio Dentistico Rossi S.r.l."
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="b2b_counterparty_vat">
                                    Partita IVA
                                </Label>
                                <Input
                                    id="b2b_counterparty_vat"
                                    value={b2bForm.data.counterparty_vat}
                                    onChange={(e) =>
                                        b2bForm.setData(
                                            'counterparty_vat',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="IT01234567890"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="b2b_sdi_code">
                                    Codice Destinatario SdI
                                </Label>
                                <Input
                                    id="b2b_sdi_code"
                                    value={b2bForm.data.sdi_code}
                                    onChange={(e) =>
                                        b2bForm.setData(
                                            'sdi_code',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="0000000"
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="b2b_description">
                                Descrizione Prestazione / Lavorazione
                            </Label>
                            <Input
                                id="b2b_description"
                                required
                                value={b2bForm.data.description}
                                onChange={(e) =>
                                    b2bForm.setData(
                                        'description',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="b2b_amount_eur">
                                    Imponibile (€)
                                </Label>
                                <Input
                                    id="b2b_amount_eur"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    value={b2bForm.data.amount_eur}
                                    onChange={(e) =>
                                        b2bForm.setData(
                                            'amount_eur',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="b2b_vat_rate">
                                    Aliquota IVA (%)
                                </Label>
                                <select
                                    id="b2b_vat_rate"
                                    value={b2bForm.data.vat_rate}
                                    onChange={(e) =>
                                        b2bForm.setData(
                                            'vat_rate',
                                            e.target.value,
                                        )
                                    }
                                    className="flex h-9 w-full rounded-full border border-input bg-white/75 px-4 py-1 text-sm shadow-xs dark:bg-card/60"
                                >
                                    <option value="22">
                                        22% (Ordinaria B2B)
                                    </option>
                                    <option value="10">10% (Ridotta)</option>
                                    <option value="4">
                                        4% (Dispositivi medici/protesi)
                                    </option>
                                    <option value="0">
                                        0% (Esente Art. 10)
                                    </option>
                                </select>
                            </div>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setB2bModalOpen(false)}
                            >
                                Annulla
                            </Button>
                            <Button type="submit" disabled={b2bForm.processing}>
                                Emetti & Invia a FatturaQuantum
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

ReceptionFatturaQuantum.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Fatture & Bilancio', href: '/fatturaquantum' },
    ],
};
