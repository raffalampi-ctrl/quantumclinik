import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Building2,
    CheckCircle2,
    CreditCard,
    Landmark,
    Megaphone,
    ShieldCheck,
    Sparkles,
    Upload,
} from 'lucide-react';
import type { FormEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type TierInfo = {
    key: string;
    name: string;
    price_eur: number;
    description: string;
};

type PlatformBillingInfo = {
    company_legal_name: string;
    vat_number: string | null;
    billing_email: string;
    bank_account_holder: string;
    iban: string | null;
    bic_swift: string | null;
    bank_name: string | null;
    stripe_platform_enabled: boolean;
    stripe_account_label: string;
    invoice_prefix: string;
};

type SubmittedCampaignSummary = {
    id: number;
    company_name: string;
    title: string;
    placement_tier: string;
    monthly_fee_eur: number;
    status: string;
    payment_method: string;
    payment_status: string;
    payment_reference: string | null;
};

type PartnerSubmitProps = {
    categories: Record<string, string>;
    audiences: Record<string, string>;
    platformBilling: PlatformBillingInfo;
    tiers: TierInfo[];
    submittedCampaign: SubmittedCampaignSummary | null;
};

export default function PartnerSubmit({
    categories,
    audiences,
    platformBilling,
    tiers,
    submittedCampaign,
}: PartnerSubmitProps) {
    const form = useForm<{
        company_name: string;
        contact_name: string;
        contact_email: string;
        contact_phone: string;
        vat_number: string;
        title: string;
        tagline: string;
        description: string;
        category: string;
        target_audience: string;
        placement_tier: string;
        payment_method: string;
        badge_label: string;
        promo_code: string;
        cta_label: string;
        cta_url: string;
        product_sku: string;
        indicative_price_eur: string;
        accent_color: string;
        starts_at: string;
        ends_at: string;
        banner: File | null;
    }>({
        company_name: '',
        contact_name: '',
        contact_email: '',
        contact_phone: '',
        vat_number: '',
        title: '',
        tagline: '',
        description: '',
        category: 'conservativa',
        target_audience: 'all',
        placement_tier: 'featured',
        payment_method: platformBilling.stripe_platform_enabled
            ? 'stripe'
            : 'bank_transfer',
        badge_label: 'Novità 2026',
        promo_code: '',
        cta_label: 'Richiedi Campione / Demo',
        cta_url: '',
        product_sku: '',
        indicative_price_eur: '',
        accent_color: 'teal',
        starts_at: '',
        ends_at: '',
        banner: null,
    });

    const selectedTier =
        tiers.find((tier) => tier.key === form.data.placement_tier) ?? tiers[0];

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/partner/pubblica', {
            forceFormData: true,
        });
    };

    return (
        <div className="min-h-svh bg-slate-950 text-slate-100">
            <Head title="Pubblica Novità Aziendale · Partner B2B QuantumClinik" />

            {/* Top bar */}
            <header className="border-b border-slate-800/80 bg-slate-950/90 backdrop-blur">
                <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
                    <Link
                        href="/"
                        className="flex items-center gap-2.5 text-sm font-semibold text-white"
                    >
                        <span className="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-teal-500 to-cyan-700 text-xs font-bold text-white">
                            QC
                        </span>
                        QuantumClinik Partner Hub
                    </Link>

                    <div className="flex items-center gap-2">
                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            className="text-slate-300 hover:bg-slate-800 hover:text-white"
                        >
                            <Link href="/">
                                <ArrowLeft className="mr-1.5 size-4" />
                                Torna al Sito
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="sm"
                            variant="outline"
                            className="border-slate-700 bg-slate-900 text-slate-100 hover:bg-slate-800"
                        >
                            <Link href="/novita">Area Iscritti (/novita)</Link>
                        </Button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-5xl space-y-6 px-4 py-8">
                {/* Hero intro */}
                <div className="space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge className="bg-teal-600 text-white hover:bg-teal-600">
                            <Megaphone className="mr-1 size-3" />
                            Spazi B2B Studi &amp; Istituti Odontotecnici
                        </Badge>
                        <Badge
                            variant="outline"
                            className="border-slate-700 text-xs text-slate-300"
                        >
                            <ShieldCheck className="mr-1 size-3 text-teal-400" />
                            Visibile solo ad Operatori Sanitari &amp; Laboratori
                            iscritti
                        </Badge>
                    </div>
                    <h1 className="text-2xl font-bold tracking-tight text-white md:text-3xl">
                        Promuovi le novità della tua azienda a tutti gli studi e
                        istituti odontotecnici
                    </h1>
                    <p className="max-w-3xl text-sm text-slate-400">
                        Scegli il formato, paga direttamente a{' '}
                        <strong className="text-slate-200">
                            {platformBilling.company_legal_name}
                        </strong>{' '}
                        con <strong>Stripe</strong> o{' '}
                        <strong>Bonifico Bancario (IBAN)</strong> e raggiungi
                        tutti gli studi multi-dottore e laboratori odontotecnici
                        della rete QuantumClinik.
                    </p>
                </div>

                {/* Submission confirmation banner */}
                {submittedCampaign && (
                    <Card className="border-emerald-500/50 bg-emerald-950/30 text-emerald-100">
                        <CardContent className="space-y-3 p-5">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-start gap-3">
                                    <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-emerald-400" />
                                    <div className="space-y-1 text-sm">
                                        <div className="font-semibold">
                                            Campagna #{submittedCampaign.id}{' '}
                                            registrata —{' '}
                                            {submittedCampaign.payment_status ===
                                            'paid'
                                                ? 'Pagata via Stripe ✓'
                                                : 'In attesa di bonifico bancario'}
                                        </div>
                                        <p className="text-xs text-emerald-200/85">
                                            <strong>
                                                {submittedCampaign.company_name}
                                            </strong>{' '}
                                            — &ldquo;{submittedCampaign.title}
                                            &rdquo; (€
                                            {submittedCampaign.monthly_fee_eur}
                                            /mese · Rif.{' '}
                                            <span className="font-mono font-semibold">
                                                {
                                                    submittedCampaign.payment_reference
                                                }
                                            </span>
                                            ).
                                        </p>
                                    </div>
                                </div>
                                <Button
                                    asChild
                                    size="sm"
                                    className="shrink-0 bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    <Link href="/admin">
                                        Gestisci in Super-Admin
                                    </Link>
                                </Button>
                            </div>

                            {submittedCampaign.payment_status ===
                                'awaiting_bank_transfer' &&
                                platformBilling.iban && (
                                    <div className="rounded-lg border border-emerald-500/40 bg-slate-950/70 p-3.5 text-xs">
                                        <div className="font-semibold text-emerald-300">
                                            Coordinate Bonifico Bancario (SEPA)
                                            a favore di{' '}
                                            {
                                                platformBilling.bank_account_holder
                                            }
                                        </div>
                                        <div className="mt-2 grid gap-1.5 sm:grid-cols-2">
                                            <div>
                                                <span className="text-slate-400">
                                                    IBAN:{' '}
                                                </span>
                                                <span className="font-mono font-semibold text-white">
                                                    {platformBilling.iban}
                                                </span>
                                            </div>
                                            <div>
                                                <span className="text-slate-400">
                                                    Causale obbligatoria:{' '}
                                                </span>
                                                <span className="font-mono font-semibold text-amber-300">
                                                    {
                                                        submittedCampaign.payment_reference
                                                    }
                                                </span>
                                            </div>
                                            {platformBilling.bic_swift && (
                                                <div>
                                                    <span className="text-slate-400">
                                                        BIC / SWIFT:{' '}
                                                    </span>
                                                    <span className="font-mono text-white">
                                                        {
                                                            platformBilling.bic_swift
                                                        }
                                                    </span>
                                                </div>
                                            )}
                                            <div>
                                                <span className="text-slate-400">
                                                    Importo:{' '}
                                                </span>
                                                <span className="font-semibold text-white">
                                                    €
                                                    {
                                                        submittedCampaign.monthly_fee_eur
                                                    }
                                                    ,00 + IVA
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                )}
                        </CardContent>
                    </Card>
                )}

                {/* Sponsorship Tier Cards */}
                <div className="grid gap-4 md:grid-cols-3">
                    {tiers.map((tier) => {
                        const selected = form.data.placement_tier === tier.key;
                        return (
                            <button
                                key={tier.key}
                                type="button"
                                onClick={() =>
                                    form.setData('placement_tier', tier.key)
                                }
                                className={`flex flex-col justify-between rounded-xl border p-4 text-left transition ${
                                    selected
                                        ? 'border-teal-500 bg-teal-950/40 ring-1 ring-teal-500'
                                        : 'border-slate-800 bg-slate-900/70 hover:border-slate-700'
                                }`}
                            >
                                <div className="space-y-2">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-sm font-semibold text-white">
                                            {tier.name}
                                        </span>
                                        {tier.key === 'hero' && (
                                            <Sparkles className="size-4 text-amber-400" />
                                        )}
                                    </div>
                                    <p className="text-xs leading-relaxed text-slate-400">
                                        {tier.description}
                                    </p>
                                </div>
                                <div className="mt-4 flex items-baseline justify-between border-t border-slate-800 pt-3">
                                    <span className="text-xl font-bold text-teal-400 tabular-nums">
                                        €{tier.price_eur}
                                        <span className="text-xs font-normal text-slate-400">
                                            /mese
                                        </span>
                                    </span>
                                    <span className="text-[11px] font-medium text-slate-300">
                                        {selected ? 'Selezionato ✓' : 'Scegli'}
                                    </span>
                                </div>
                            </button>
                        );
                    })}
                </div>

                {/* Submission Form */}
                <Card className="border-slate-800 bg-slate-900/80 text-slate-100">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-lg text-white">
                            <Building2 className="size-5 text-teal-400" />
                            Dettagli Azienda, Target &amp; Pagamento Spazio
                        </CardTitle>
                        <CardDescription className="text-xs text-slate-400">
                            Pacchetto selezionato:{' '}
                            <strong className="text-teal-400">
                                {selectedTier.name} (€{selectedTier.price_eur}
                                /mese)
                            </strong>
                            .
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="company_name">
                                        Ragione Sociale / Brand *
                                    </Label>
                                    <Input
                                        id="company_name"
                                        placeholder="Es. Ivoclar Vivadent Italia Srl"
                                        value={form.data.company_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'company_name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError
                                        message={form.errors.company_name}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="vat_number">
                                        Partita IVA
                                    </Label>
                                    <Input
                                        id="vat_number"
                                        placeholder="IT01234567890"
                                        value={form.data.vat_number}
                                        onChange={(e) =>
                                            form.setData(
                                                'vat_number',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError
                                        message={form.errors.vat_number}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="contact_name">
                                        Referente Commerciale *
                                    </Label>
                                    <Input
                                        id="contact_name"
                                        placeholder="Es. Laura Conti"
                                        value={form.data.contact_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'contact_name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError
                                        message={form.errors.contact_name}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="contact_email">
                                        Email Aziendale *
                                    </Label>
                                    <Input
                                        id="contact_email"
                                        type="email"
                                        placeholder="marketing@azienda-dentale.it"
                                        value={form.data.contact_email}
                                        onChange={(e) =>
                                            form.setData(
                                                'contact_email',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError
                                        message={form.errors.contact_email}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="contact_phone">
                                        Telefono
                                    </Label>
                                    <Input
                                        id="contact_phone"
                                        placeholder="+39 02 1234567"
                                        value={form.data.contact_phone}
                                        onChange={(e) =>
                                            form.setData(
                                                'contact_phone',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="title">
                                        Titolo Novità / Prodotto *
                                    </Label>
                                    <Input
                                        id="title"
                                        placeholder="Es. Fresatore CAD/CAM 5 Assi"
                                        value={form.data.title}
                                        onChange={(e) =>
                                            form.setData(
                                                'title',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError message={form.errors.title} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="category">
                                        Categoria Clinica *
                                    </Label>
                                    <select
                                        id="category"
                                        value={form.data.category}
                                        onChange={(e) =>
                                            form.setData(
                                                'category',
                                                e.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-slate-700 bg-slate-950 px-3 text-sm text-white"
                                    >
                                        {Object.entries(categories).map(
                                            ([key, label]) => (
                                                <option key={key} value={key}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={form.errors.category}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="target_audience">
                                        Destinatari sulla Piattaforma *
                                    </Label>
                                    <select
                                        id="target_audience"
                                        value={form.data.target_audience}
                                        onChange={(e) =>
                                            form.setData(
                                                'target_audience',
                                                e.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-slate-700 bg-slate-950 px-3 text-sm text-white"
                                    >
                                        {Object.entries(audiences).map(
                                            ([key, label]) => (
                                                <option key={key} value={key}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={form.errors.target_audience}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="tagline">
                                    Sottotitolo / Vantaggio Principale *
                                </Label>
                                <Input
                                    id="tagline"
                                    placeholder="Es. Promo riservata -15% per tutti gli istituti odontotecnici e studi su QuantumClinik"
                                    value={form.data.tagline}
                                    onChange={(e) =>
                                        form.setData('tagline', e.target.value)
                                    }
                                    required
                                    className="border-slate-700 bg-slate-950 text-white"
                                />
                                <InputError message={form.errors.tagline} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="description">
                                    Descrizione Tecnica &amp; Offerta B2B *
                                </Label>
                                <textarea
                                    id="description"
                                    rows={3}
                                    placeholder="Descrivi caratteristiche cliniche/tecniche, certificazioni CE/MDR, vantaggi operativi e condizioni riservate..."
                                    value={form.data.description}
                                    onChange={(e) =>
                                        form.setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                                />
                                <InputError message={form.errors.description} />
                            </div>

                            <div className="grid gap-4 md:grid-cols-4">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="badge_label">
                                        Etichetta Badge
                                    </Label>
                                    <Input
                                        id="badge_label"
                                        placeholder="Novità 2026"
                                        value={form.data.badge_label}
                                        onChange={(e) =>
                                            form.setData(
                                                'badge_label',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="promo_code">
                                        Codice Promo Riservato
                                    </Label>
                                    <Input
                                        id="promo_code"
                                        placeholder="QC-NOVITA20"
                                        value={form.data.promo_code}
                                        onChange={(e) =>
                                            form.setData(
                                                'promo_code',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="product_sku">
                                        SKU Prodotto (Magazzino)
                                    </Label>
                                    <Input
                                        id="product_sku"
                                        placeholder="LAB-ZIRC-26"
                                        value={form.data.product_sku}
                                        onChange={(e) =>
                                            form.setData(
                                                'product_sku',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="indicative_price_eur">
                                        Prezzo Listino B2B (€)
                                    </Label>
                                    <Input
                                        id="indicative_price_eur"
                                        type="number"
                                        step="0.01"
                                        min={0}
                                        placeholder="89.00"
                                        value={form.data.indicative_price_eur}
                                        onChange={(e) =>
                                            form.setData(
                                                'indicative_price_eur',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="cta_url">
                                        Link Scheda Prodotto / Brochure
                                    </Label>
                                    <Input
                                        id="cta_url"
                                        type="url"
                                        placeholder="https://azienda.it/prodotto"
                                        value={form.data.cta_url}
                                        onChange={(e) =>
                                            form.setData(
                                                'cta_url',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                    <InputError message={form.errors.cta_url} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="starts_at">
                                        Inizio Campagna
                                    </Label>
                                    <Input
                                        id="starts_at"
                                        type="date"
                                        value={form.data.starts_at}
                                        onChange={(e) =>
                                            form.setData(
                                                'starts_at',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="ends_at">
                                        Fine Campagna
                                    </Label>
                                    <Input
                                        id="ends_at"
                                        type="date"
                                        value={form.data.ends_at}
                                        onChange={(e) =>
                                            form.setData(
                                                'ends_at',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-700 bg-slate-950 text-white"
                                    />
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="banner"
                                    className="flex items-center gap-1.5"
                                >
                                    <Upload className="size-3.5 text-teal-400" />
                                    Immagine Prodotto / Banner (PNG, JPG, WEBP —
                                    opzionale)
                                </Label>
                                <Input
                                    id="banner"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(e) =>
                                        form.setData(
                                            'banner',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                    className="border-slate-700 bg-slate-950 text-slate-300 file:mr-3 file:rounded-md file:border-0 file:bg-slate-800 file:px-3 file:py-1 file:text-xs file:font-medium file:text-slate-100 hover:file:bg-slate-700"
                                />
                                <InputError message={form.errors.banner} />
                            </div>

                            {/* Payment Method Selection (Direct to QuantumClinik Platform IBAN / Stripe) */}
                            <div className="space-y-3 rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                                <div>
                                    <h3 className="text-sm font-semibold text-white">
                                        Modalità di Pagamento verso{' '}
                                        {platformBilling.company_legal_name}
                                    </h3>
                                    <p className="text-xs text-slate-400">
                                        L&apos;importo pubblicitario viene
                                        accreditato direttamente sul conto
                                        piattaforma QuantumClinik con fattura
                                        elettronica B2B.
                                    </p>
                                </div>

                                <div className="grid gap-3 md:grid-cols-2">
                                    <button
                                        type="button"
                                        disabled={
                                            !platformBilling.stripe_platform_enabled
                                        }
                                        onClick={() =>
                                            form.setData(
                                                'payment_method',
                                                'stripe',
                                            )
                                        }
                                        className={`flex flex-col gap-1.5 rounded-lg border p-3.5 text-left transition ${
                                            form.data.payment_method ===
                                            'stripe'
                                                ? 'border-teal-500 bg-teal-950/40 ring-1 ring-teal-500'
                                                : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="flex items-center gap-1.5 text-sm font-semibold text-white">
                                                <CreditCard className="size-4 text-teal-400" />
                                                Carta / SEPA via Stripe
                                            </span>
                                            <Badge
                                                variant="outline"
                                                className="border-teal-500/40 text-[10px] text-teal-300"
                                            >
                                                Incasso Immediato
                                            </Badge>
                                        </div>
                                        <p className="text-xs text-slate-400">
                                            {
                                                platformBilling.stripe_account_label
                                            }
                                            . Attivazione prioritaria subito
                                            dopo verifica editoriale.
                                        </p>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            form.setData(
                                                'payment_method',
                                                'bank_transfer',
                                            )
                                        }
                                        className={`flex flex-col gap-1.5 rounded-lg border p-3.5 text-left transition ${
                                            form.data.payment_method ===
                                            'bank_transfer'
                                                ? 'border-teal-500 bg-teal-950/40 ring-1 ring-teal-500'
                                                : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="flex items-center gap-1.5 text-sm font-semibold text-white">
                                                <Landmark className="size-4 text-amber-400" />
                                                Bonifico Bancario (IBAN)
                                            </span>
                                            <Badge
                                                variant="outline"
                                                className="border-amber-500/40 text-[10px] text-amber-300"
                                            >
                                                SEPA Aziendale
                                            </Badge>
                                        </div>
                                        <p className="text-xs text-slate-400">
                                            Ricevi subito l&apos;IBAN
                                            QuantumClinik e la causale univoca{' '}
                                            <span className="font-mono">
                                                {platformBilling.invoice_prefix}
                                                -...
                                            </span>
                                            .
                                        </p>
                                    </button>
                                </div>

                                {form.data.payment_method === 'bank_transfer' &&
                                    platformBilling.iban && (
                                        <div className="rounded-lg border border-amber-500/30 bg-amber-950/20 p-3 text-xs text-amber-100">
                                            <div className="font-semibold text-amber-300">
                                                Coordinate Bonifico Piattaforma:
                                            </div>
                                            <div className="mt-1 flex flex-wrap gap-x-6 gap-y-1">
                                                <span>
                                                    Intestatario:{' '}
                                                    <strong>
                                                        {
                                                            platformBilling.bank_account_holder
                                                        }
                                                    </strong>
                                                </span>
                                                <span>
                                                    IBAN:{' '}
                                                    <strong className="font-mono">
                                                        {platformBilling.iban}
                                                    </strong>
                                                </span>
                                                {platformBilling.bic_swift && (
                                                    <span>
                                                        BIC:{' '}
                                                        <strong className="font-mono">
                                                            {
                                                                platformBilling.bic_swift
                                                            }
                                                        </strong>
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    )}
                            </div>

                            <div className="flex flex-col items-start justify-between gap-3 border-t border-slate-800 pt-4 sm:flex-row sm:items-center">
                                <p className="text-xs text-slate-400">
                                    Fatturazione B2B a cura di{' '}
                                    {platformBilling.company_legal_name} (P.IVA{' '}
                                    {platformBilling.vat_number ?? '—'}).
                                </p>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    {form.data.payment_method === 'stripe'
                                        ? `Paga con Stripe (€${selectedTier.price_eur}/mese) e Invia`
                                        : `Prenota con Bonifico IBAN (€${selectedTier.price_eur}/mese)`}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </div>
    );
}
