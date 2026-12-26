import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Building2,
    Check,
    Copy,
    ExternalLink,
    Megaphone,
    PackagePlus,
    Search,
    Send,
    ShieldCheck,
    Sparkles,
    Tag,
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type CampaignItem = {
    id: number;
    company_name: string;
    title: string;
    tagline: string;
    description: string;
    category: string;
    category_label: string;
    placement_tier: string;
    badge_label: string | null;
    promo_code: string | null;
    cta_label: string;
    cta_url: string | null;
    product_sku: string | null;
    indicative_price_cents: number | null;
    banner_url: string | null;
    accent_color: string;
    ends_at: string | null;
    impressions_count: number;
    leads_count: number;
};

type RecentLead = {
    id: number;
    campaign_id: number;
    campaign_title: string;
    company_name: string;
    request_type: string;
    status: string;
    created_at: string | null;
};

type PartnerNewsProps = {
    filters: {
        category: string;
        q: string;
    };
    categories: Record<string, string>;
    campaigns: CampaignItem[];
    recentLeads: RecentLead[];
};

const formatEur = (cents: number) => `€${(cents / 100).toFixed(2)}`;

const requestTypeLabel: Record<string, string> = {
    sample: 'Campione gratuito',
    demo: 'Demo in studio / online',
    quote: 'Preventivo riservato',
    promo_code: 'Attivazione codice promo',
};

const accentBorderClass: Record<string, string> = {
    teal: 'border-teal-500/40',
    sky: 'border-sky-500/40',
    amber: 'border-amber-500/40',
    indigo: 'border-indigo-500/40',
    rose: 'border-rose-500/40',
};

export default function PartnerNews({
    filters,
    categories,
    campaigns,
    recentLeads,
}: PartnerNewsProps) {
    const { tenancy } = usePage().props;
    const canManageInventory = Boolean(
        tenancy.currentMembership?.permissions?.manage_inventory,
    );

    const [query, setQuery] = useState(filters.q);
    const [copiedCode, setCopiedCode] = useState<string | null>(null);
    const [leadTarget, setLeadTarget] = useState<CampaignItem | null>(null);

    const leadForm = useForm({
        request_type: 'sample',
        contact_email: '',
        contact_phone: '',
        notes: '',
    });

    const heroCampaigns = campaigns.filter((c) => c.placement_tier === 'hero');
    const gridCampaigns = campaigns.filter((c) => c.placement_tier !== 'hero');

    const applyFilter = (category: string, search = query) => {
        router.get(
            '/novita',
            { category, q: search },
            { preserveScroll: true, preserveState: true },
        );
    };

    const handleSearch = (e: FormEvent) => {
        e.preventDefault();
        applyFilter(filters.category, query);
    };

    const copyPromo = (code: string) => {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            void navigator.clipboard.writeText(code);
        }
        setCopiedCode(code);
        toast.success(`Codice promo ${code} copiato`);
        window.setTimeout(() => setCopiedCode(null), 2000);
    };

    const handleExternalVisit = (campaign: CampaignItem) => {
        router.post(
            `/novita/${campaign.id}/click`,
            {},
            { preserveScroll: true },
        );
        if (campaign.cta_url) {
            window.open(campaign.cta_url, '_blank', 'noopener,noreferrer');
        }
    };

    const openLeadModal = (campaign: CampaignItem) => {
        setLeadTarget(campaign);
        leadForm.reset();
        leadForm.setData('request_type', 'sample');
    };

    const submitLead = (e: FormEvent) => {
        e.preventDefault();
        if (!leadTarget) {
            return;
        }
        leadForm.post(`/novita/${leadTarget.id}/lead`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    `Richiesta inviata a ${leadTarget.company_name}!`,
                );
                setLeadTarget(null);
                leadForm.reset();
            },
        });
    };

    const importToInventory = (campaign: CampaignItem) => {
        router.post(
            `/novita/${campaign.id}/add-to-inventory`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        `"${campaign.title}" aggiunto al Magazzino Studio`,
                    ),
            },
        );
    };

    return (
        <>
            <Head title="Novità & Partner B2B" />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                {/* Header */}
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <div className="flex flex-wrap items-center gap-2.5">
                            <h1 className="flex items-center gap-2.5 text-3xl font-medium tracking-tight md:text-4xl">
                                <Megaphone className="size-7 text-primary" />
                                Novità &amp; Partner B2B
                            </h1>
                            <Badge
                                variant="outline"
                                className="gap-1 border-teal-500/40 text-xs text-teal-600 dark:text-teal-400"
                            >
                                <ShieldCheck className="size-3" />
                                Area Riservata Operatori Sanitari
                            </Badge>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Scopri nuovi materiali, tecnologie CAD/CAM, corsi
                            ECM e convenzioni riservate agli studi
                            QuantumClinik.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <Link href="/partner/pubblica">
                                <Building2 className="mr-1.5 size-4 text-teal-600" />
                                Sei un&apos;azienda? Pubblica una Novità
                            </Link>
                        </Button>
                    </div>
                </div>

                {/* Search & Category Filter */}
                <div className="flex flex-col gap-3 rounded-xl border border-border bg-card p-3.5 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Button
                            size="sm"
                            variant={
                                filters.category === 'all'
                                    ? 'default'
                                    : 'outline'
                            }
                            className="h-8 text-xs"
                            onClick={() => applyFilter('all')}
                        >
                            Tutte ({campaigns.length})
                        </Button>
                        {Object.entries(categories).map(([key, label]) => (
                            <Button
                                key={key}
                                size="sm"
                                variant={
                                    filters.category === key
                                        ? 'default'
                                        : 'outline'
                                }
                                className="h-8 text-xs"
                                onClick={() => applyFilter(key)}
                            >
                                {label}
                            </Button>
                        ))}
                    </div>

                    <form onSubmit={handleSearch} className="relative shrink-0">
                        <Search className="pointer-events-none absolute top-2 left-2.5 size-3.5 text-muted-foreground" />
                        <Input
                            className="h-8 w-full pl-8 text-xs md:w-56"
                            placeholder="Cerca azienda, prodotto, ECM..."
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </form>
                </div>

                {/* Hero Sponsored Banners */}
                {heroCampaigns.map((hero) => (
                    <Card
                        key={hero.id}
                        className="overflow-hidden border-teal-500/40 bg-gradient-to-br from-teal-950/35 via-card to-sky-950/25"
                    >
                        <CardContent className="grid gap-6 p-6 lg:grid-cols-[1fr_280px] lg:items-center">
                            <div className="space-y-3">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge className="bg-teal-600 text-white hover:bg-teal-600">
                                        <Sparkles className="mr-1 size-3" />
                                        {hero.badge_label ??
                                            'In Evidenza Partner'}
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        className="text-xs"
                                    >
                                        Sponsorizzato · {hero.company_name}
                                    </Badge>
                                    <Badge
                                        variant="secondary"
                                        className="text-xs"
                                    >
                                        {hero.category_label}
                                    </Badge>
                                </div>

                                <div>
                                    <h2 className="text-xl font-bold tracking-tight md:text-2xl">
                                        {hero.title}
                                    </h2>
                                    <p className="mt-1 text-sm font-medium text-teal-600 dark:text-teal-400">
                                        {hero.tagline}
                                    </p>
                                </div>

                                <p className="max-w-3xl text-sm leading-relaxed text-muted-foreground">
                                    {hero.description}
                                </p>

                                <div className="flex flex-wrap items-center gap-2.5 pt-1">
                                    <Button
                                        type="button"
                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                        onClick={() => openLeadModal(hero)}
                                    >
                                        <Send className="mr-1.5 size-4" />
                                        {hero.cta_label}
                                    </Button>

                                    {canManageInventory && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                importToInventory(hero)
                                            }
                                        >
                                            <PackagePlus className="mr-1.5 size-4 text-teal-600" />
                                            Aggiungi al Magazzino
                                        </Button>
                                    )}

                                    {hero.cta_url && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                handleExternalVisit(hero)
                                            }
                                        >
                                            Scheda Tecnica
                                            <ExternalLink className="ml-1 size-3.5" />
                                        </Button>
                                    )}
                                </div>
                            </div>

                            <div className="flex flex-col justify-between gap-3 rounded-xl border border-border/80 bg-background/70 p-4">
                                {hero.banner_url ? (
                                    <img
                                        src={hero.banner_url}
                                        alt={hero.title}
                                        className="h-32 w-full rounded-lg object-cover"
                                    />
                                ) : (
                                    <div className="flex h-24 flex-col items-center justify-center rounded-lg border border-dashed border-teal-500/30 bg-teal-500/5 px-3 text-center">
                                        <span className="text-xs font-semibold tracking-wider text-teal-600 uppercase dark:text-teal-400">
                                            Partner Ufficiale
                                        </span>
                                        <span className="mt-0.5 text-base font-bold">
                                            {hero.company_name}
                                        </span>
                                    </div>
                                )}

                                <div className="space-y-2 text-xs">
                                    {hero.indicative_price_cents !== null && (
                                        <div className="flex items-center justify-between">
                                            <span className="text-muted-foreground">
                                                Listino indicativo B2B
                                            </span>
                                            <span className="font-semibold tabular-nums">
                                                {formatEur(
                                                    hero.indicative_price_cents,
                                                )}
                                            </span>
                                        </div>
                                    )}
                                    {hero.promo_code && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                copyPromo(hero.promo_code!)
                                            }
                                            className="flex w-full items-center justify-between rounded-lg border border-dashed border-teal-500/50 bg-teal-500/10 px-3 py-2 text-left transition hover:bg-teal-500/15"
                                        >
                                            <span className="flex items-center gap-1.5 font-mono font-semibold text-teal-600 dark:text-teal-400">
                                                <Tag className="size-3.5" />
                                                {hero.promo_code}
                                            </span>
                                            <span className="inline-flex items-center gap-1 text-[11px] text-muted-foreground">
                                                {copiedCode ===
                                                hero.promo_code ? (
                                                    <>
                                                        <Check className="size-3 text-emerald-500" />
                                                        Copiato
                                                    </>
                                                ) : (
                                                    <>
                                                        <Copy className="size-3" />
                                                        Copia
                                                    </>
                                                )}
                                            </span>
                                        </button>
                                    )}
                                    {hero.ends_at && (
                                        <div className="text-[11px] text-muted-foreground">
                                            Promo valida fino al {hero.ends_at}
                                        </div>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                ))}

                {/* Main Grid of Partner Cards */}
                {campaigns.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center">
                            <p className="text-sm text-muted-foreground">
                                Nessuna novità o promozione trovata per questo
                                filtro.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {gridCampaigns.map((campaign) => (
                            <Card
                                key={campaign.id}
                                className={`flex flex-col justify-between ${
                                    campaign.placement_tier === 'featured'
                                        ? (accentBorderClass[
                                              campaign.accent_color
                                          ] ?? 'border-teal-500/40')
                                        : ''
                                }`}
                            >
                                <CardHeader className="space-y-2.5 pb-3">
                                    {campaign.banner_url && (
                                        <img
                                            src={campaign.banner_url}
                                            alt={campaign.title}
                                            className="h-36 w-full rounded-lg object-cover"
                                        />
                                    )}
                                    <div className="flex flex-wrap items-center justify-between gap-1.5">
                                        <Badge
                                            variant={
                                                campaign.placement_tier ===
                                                'featured'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                            className={
                                                campaign.placement_tier ===
                                                'featured'
                                                    ? 'bg-amber-600 text-white hover:bg-amber-600'
                                                    : ''
                                            }
                                        >
                                            {campaign.badge_label ??
                                                'Novità Partner'}
                                        </Badge>
                                        <span className="text-[11px] text-muted-foreground">
                                            Sponsorizzato ·{' '}
                                            {campaign.company_name}
                                        </span>
                                    </div>
                                    <div>
                                        <CardTitle className="text-base leading-snug">
                                            {campaign.title}
                                        </CardTitle>
                                        <CardDescription className="mt-1 text-xs font-medium text-foreground/80">
                                            {campaign.tagline}
                                        </CardDescription>
                                    </div>
                                </CardHeader>

                                <CardContent className="flex flex-1 flex-col justify-between gap-4 pt-0">
                                    <div className="space-y-3">
                                        <p className="text-xs leading-relaxed text-muted-foreground">
                                            {campaign.description}
                                        </p>

                                        <div className="flex flex-wrap items-center gap-2 text-xs">
                                            <Badge
                                                variant="outline"
                                                className="text-[11px]"
                                            >
                                                {campaign.category_label}
                                            </Badge>
                                            {campaign.indicative_price_cents !==
                                                null && (
                                                <span className="font-semibold tabular-nums">
                                                    {formatEur(
                                                        campaign.indicative_price_cents,
                                                    )}
                                                </span>
                                            )}
                                            {campaign.product_sku && (
                                                <span className="font-mono text-[11px] text-muted-foreground">
                                                    SKU {campaign.product_sku}
                                                </span>
                                            )}
                                        </div>

                                        {campaign.promo_code && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    copyPromo(
                                                        campaign.promo_code!,
                                                    )
                                                }
                                                className="flex w-full items-center justify-between rounded-md border border-dashed border-border bg-muted/40 px-2.5 py-1.5 text-xs transition hover:bg-muted"
                                            >
                                                <span className="flex items-center gap-1.5 font-mono font-semibold text-teal-600 dark:text-teal-400">
                                                    <Tag className="size-3" />
                                                    {campaign.promo_code}
                                                </span>
                                                <span className="text-[11px] text-muted-foreground">
                                                    {copiedCode ===
                                                    campaign.promo_code
                                                        ? 'Copiato!'
                                                        : 'Copia codice'}
                                                </span>
                                            </button>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2 border-t border-border pt-3">
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="flex-1 bg-teal-600 text-xs text-white hover:bg-teal-700"
                                            onClick={() =>
                                                openLeadModal(campaign)
                                            }
                                        >
                                            <Send className="mr-1.5 size-3.5" />
                                            {campaign.cta_label}
                                        </Button>

                                        {canManageInventory && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                className="text-xs"
                                                title="Importa prodotto e fornitore nel Magazzino Studio"
                                                onClick={() =>
                                                    importToInventory(campaign)
                                                }
                                            >
                                                <PackagePlus className="size-3.5 text-teal-600" />
                                            </Button>
                                        )}

                                        {campaign.cta_url && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                className="px-2"
                                                title="Apri scheda esterna"
                                                onClick={() =>
                                                    handleExternalVisit(
                                                        campaign,
                                                    )
                                                }
                                            >
                                                <ExternalLink className="size-3.5" />
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {/* Recent Clinic Requests to Partners */}
                {recentLeads.length > 0 && (
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Le tue richieste inviate ai Partner (
                                {recentLeads.length})
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Storico delle richieste campioni, demo e
                                preventivi inviate dallo studio.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="divide-y divide-border">
                            {recentLeads.map((lead) => (
                                <div
                                    key={lead.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-xs first:pt-0 last:pb-0"
                                >
                                    <div>
                                        <span className="font-semibold">
                                            {lead.campaign_title}
                                        </span>{' '}
                                        <span className="text-muted-foreground">
                                            · {lead.company_name}
                                        </span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge
                                            variant="secondary"
                                            className="text-[11px]"
                                        >
                                            {requestTypeLabel[
                                                lead.request_type
                                            ] ?? lead.request_type}
                                        </Badge>
                                        <span className="text-muted-foreground">
                                            {lead.created_at}
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {/* Lead Request Modal */}
                <Dialog
                    open={leadTarget !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setLeadTarget(null);
                        }
                    }}
                >
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>
                                Contatta {leadTarget?.company_name}
                            </DialogTitle>
                            <DialogDescription>
                                {leadTarget?.title} — invia una richiesta B2B
                                diretta dal tuo studio.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={submitLead} className="space-y-3.5">
                            <div className="grid gap-1.5">
                                <Label htmlFor="lead-type" className="text-xs">
                                    Tipo di richiesta
                                </Label>
                                <select
                                    id="lead-type"
                                    value={leadForm.data.request_type}
                                    onChange={(e) =>
                                        leadForm.setData(
                                            'request_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="sample">
                                        Campione gratuito in studio
                                    </option>
                                    <option value="demo">
                                        Demo prodotto / Webinar dedicato
                                    </option>
                                    <option value="quote">
                                        Preventivo convenzione QuantumClinik
                                    </option>
                                    <option value="promo_code">
                                        Attivazione codice sconto partner
                                    </option>
                                </select>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label
                                        htmlFor="lead-email"
                                        className="text-xs"
                                    >
                                        Email ricontatto (opzionale)
                                    </Label>
                                    <Input
                                        id="lead-email"
                                        type="email"
                                        placeholder="Usa email account"
                                        value={leadForm.data.contact_email}
                                        onChange={(e) =>
                                            leadForm.setData(
                                                'contact_email',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label
                                        htmlFor="lead-phone"
                                        className="text-xs"
                                    >
                                        Telefono (opzionale)
                                    </Label>
                                    <Input
                                        id="lead-phone"
                                        placeholder="Usa telefono studio"
                                        value={leadForm.data.contact_phone}
                                        onChange={(e) =>
                                            leadForm.setData(
                                                'contact_phone',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="lead-notes" className="text-xs">
                                    Note per il referente commerciale
                                </Label>
                                <textarea
                                    id="lead-notes"
                                    rows={3}
                                    placeholder="Es. Siamo interessati a ricevere un kit prova o un listino dedicato per 3 poltrone..."
                                    value={leadForm.data.notes}
                                    onChange={(e) =>
                                        leadForm.setData(
                                            'notes',
                                            e.target.value,
                                        )
                                    }
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                />
                            </div>

                            <Button
                                type="submit"
                                disabled={leadForm.processing}
                                className="w-full bg-teal-600 text-white hover:bg-teal-700"
                            >
                                <Send className="mr-1.5 size-4" />
                                Invia Richiesta all&apos;Azienda Partner
                            </Button>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </>
    );
}

PartnerNews.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Novità & Partner B2B', href: '/novita' },
    ],
};
