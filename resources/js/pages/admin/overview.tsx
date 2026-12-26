import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Activity,
    Building2,
    CheckCircle2,
    CreditCard,
    Landmark,
    Megaphone,
    PauseCircle,
    PhoneCall,
    ShieldCheck,
    SlidersHorizontal,
    XCircle,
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

type PartnerCampaignAdminRow = {
    id: number;
    company_name: string;
    contact_name: string;
    contact_email: string;
    title: string;
    category_label: string;
    target_audience: string;
    target_audience_label: string;
    placement_tier: string;
    status: string;
    monthly_fee_eur: number;
    payment_method: string;
    payment_status: string;
    paid_amount_cents: number;
    payment_reference: string | null;
    paid_at: string | null;
    promo_code: string | null;
    impressions_count: number;
    clicks_count: number;
    leads_count: number;
    starts_at: string | null;
    ends_at: string | null;
    rejection_reason: string | null;
};

type PartnerLeadAdminRow = {
    id: number;
    company_name: string;
    campaign_title: string;
    doctor_or_clinic_name: string;
    contact_email: string;
    request_type: string;
    created_at: string | null;
};

type PlatformSettingsData = {
    company_legal_name: string;
    vat_number: string;
    billing_email: string;
    bank_account_holder: string;
    iban: string;
    bic_swift: string;
    bank_name: string;
    stripe_platform_enabled: boolean;
    stripe_publishable_key_hint: string;
    stripe_account_label: string;
    invoice_prefix: string;
};

type ClinicModuleRow = {
    id: number;
    name: string;
    city: string | null;
    organization_name: string;
    facility_type: string;
    facility_type_label: string;
    enabled_modules: Record<string, boolean>;
};

type ModuleCatalogItem = {
    key: string;
    label: string;
    description: string;
};

type SuperAdminProps = {
    period: string;
    kpis: {
        organizations_count: number;
        clinics_count: number;
        patients_count: number;
        appointments_count: number;
        voice_calls_count: number;
        monthly_voice_minutes: number;
        estimated_mrr_eur: number;
        sponsor_mrr_eur: number;
        collected_sponsor_eur: number;
        pending_partner_campaigns: number;
        total_partner_leads: number;
    };
    platformSettings: PlatformSettingsData;
    facilityTypes: Record<string, string>;
    moduleCatalog: ModuleCatalogItem[];
    clinics: ClinicModuleRow[];
    organizations: {
        id: number;
        name: string;
        billing_email: string | null;
        plan_tier: string;
        plan_name: string;
        monthly_price_eur: number;
        clinics_count: number;
        voice_minutes_used: number;
        voice_minutes_included: number;
        trial_ends_at: string | null;
    }[];
    partnerCampaigns: PartnerCampaignAdminRow[];
    recentPartnerLeads: PartnerLeadAdminRow[];
};

const statusBadge = (status: string) => {
    switch (status) {
        case 'approved':
            return (
                <Badge className="bg-emerald-600 text-white hover:bg-emerald-600">
                    Attiva
                </Badge>
            );
        case 'pending_review':
            return (
                <Badge className="bg-amber-600 text-white hover:bg-amber-600">
                    In Revisione
                </Badge>
            );
        case 'paused':
            return <Badge variant="secondary">In Pausa</Badge>;
        case 'rejected':
            return <Badge variant="destructive">Rifiutata</Badge>;
        default:
            return <Badge variant="outline">{status}</Badge>;
    }
};

const paymentBadge = (status: string, method: string) => {
    if (status === 'paid') {
        return (
            <Badge
                variant="outline"
                className="border-emerald-500/40 text-[11px] text-emerald-500"
            >
                {method === 'stripe' ? 'Pagato · Stripe' : 'Pagato · Bonifico'}
            </Badge>
        );
    }

    if (status === 'awaiting_bank_transfer') {
        return (
            <Badge
                variant="outline"
                className="border-amber-500/40 text-[11px] text-amber-500"
            >
                Attesa Bonifico IBAN
            </Badge>
        );
    }

    return (
        <Badge variant="outline" className="text-[11px] text-muted-foreground">
            Non pagato
        </Badge>
    );
};

export default function SuperAdminOverview({
    period,
    kpis,
    platformSettings,
    facilityTypes,
    moduleCatalog,
    clinics,
    organizations,
    partnerCampaigns,
    recentPartnerLeads,
}: SuperAdminProps) {
    const settingsForm = useForm<PlatformSettingsData>({
        ...platformSettings,
    });

    const [clinicDrafts, setClinicDrafts] = useState<
        Record<
            number,
            { facility_type: string; enabled_modules: Record<string, boolean> }
        >
    >(() =>
        Object.fromEntries(
            clinics.map((c) => [
                c.id,
                {
                    facility_type: c.facility_type,
                    enabled_modules: { ...c.enabled_modules },
                },
            ]),
        ),
    );

    const submitPlatformSettings = (e: FormEvent) => {
        e.preventDefault();
        settingsForm.post('/admin/platform-settings', {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(
                    'IBAN e Stripe Piattaforma salvati con successo!',
                ),
        });
    };

    const updateCampaignStatus = (
        campaignId: number,
        status: 'approved' | 'paused' | 'rejected',
    ) => {
        router.patch(
            `/admin/partner-campaigns/${campaignId}/review`,
            {
                status,
                rejection_reason:
                    status === 'rejected'
                        ? 'Contenuto non conforme alle linee guida B2B QuantumClinik.'
                        : null,
            },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        status === 'approved'
                            ? 'Campagna partner approvata e pubblicata su /novita!'
                            : status === 'paused'
                              ? 'Campagna messa in pausa'
                              : 'Campagna rifiutata',
                    ),
            },
        );
    };

    const confirmCampaignPayment = (campaignId: number) => {
        router.patch(
            `/admin/partner-campaigns/${campaignId}/confirm-payment`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Bonifico confermato sul conto piattaforma QuantumClinik!',
                    ),
            },
        );
    };

    const toggleClinicModule = (clinicId: number, moduleKey: string) => {
        setClinicDrafts((prev) => {
            const current = prev[clinicId];
            if (!current) {
                return prev;
            }
            return {
                ...prev,
                [clinicId]: {
                    ...current,
                    enabled_modules: {
                        ...current.enabled_modules,
                        [moduleKey]: !current.enabled_modules[moduleKey],
                    },
                },
            };
        });
    };

    const setClinicFacilityType = (clinicId: number, facilityType: string) => {
        setClinicDrafts((prev) => {
            const current = prev[clinicId];
            if (!current) {
                return prev;
            }
            const labPreset =
                facilityType === 'dental_lab'
                    ? {
                          agenda: true,
                          chairs: false,
                          patients: false,
                          doctor_app: false,
                          voice_ai: false,
                          inventory: true,
                          reconciliation: true,
                          partner_news: true,
                          patient_portal: false,
                      }
                    : current.enabled_modules;

            return {
                ...prev,
                [clinicId]: {
                    facility_type: facilityType,
                    enabled_modules: labPreset,
                },
            };
        });
    };

    const saveClinicModules = (clinicId: number, clinicName: string) => {
        const draft = clinicDrafts[clinicId];
        if (!draft) {
            return;
        }

        router.patch(`/admin/clinics/${clinicId}/modules`, draft, {
            preserveScroll: true,
            onSuccess: () => toast.success(`Moduli salvati per ${clinicName}`),
        });
    };

    return (
        <>
            <Head title="Super-Admin QuantumClinik" />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2.5 text-3xl font-medium tracking-tight md:text-4xl">
                            <ShieldCheck className="size-7 text-primary" />
                            Super-Admin SaaS
                        </h1>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Gestione globale studi, istituti odontotecnici,
                            moduli attivi e incassi pubblicità su IBAN/Stripe
                            piattaforma ({period}).
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button asChild size="sm" variant="outline">
                            <Link href="/partner/pubblica">
                                <Megaphone className="mr-1.5 size-4 text-teal-600" />
                                Modulo Aziende Partner
                            </Link>
                        </Button>
                        <Badge variant="outline" className="gap-1.5">
                            <Activity className="size-3.5 text-emerald-600" />
                            Piattaforma Operativa (UE)
                        </Badge>
                    </div>
                </div>

                {/* KPI Row */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                MRR Abbonamenti SaaS
                            </CardDescription>
                            <CardTitle className="text-xl text-emerald-600 tabular-nums xl:text-2xl">
                                €{kpis.estimated_mrr_eur}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="flex items-center gap-1 text-xs">
                                <Megaphone className="size-3.5 text-amber-500" />
                                MRR Sponsor / Incassati
                            </CardDescription>
                            <CardTitle className="text-xl text-amber-500 tabular-nums xl:text-2xl">
                                €{kpis.sponsor_mrr_eur} · €
                                {kpis.collected_sponsor_eur}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="flex items-center gap-1 text-xs">
                                <Building2 className="size-3.5" />
                                Organizzazioni / Sedi
                            </CardDescription>
                            <CardTitle className="text-xl tabular-nums xl:text-2xl">
                                {kpis.organizations_count} /{' '}
                                {kpis.clinics_count}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                Pazienti / Appuntamenti
                            </CardDescription>
                            <CardTitle className="text-xl tabular-nums xl:text-2xl">
                                {kpis.patients_count} /{' '}
                                {kpis.appointments_count}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="flex items-center gap-1 text-xs">
                                <PhoneCall className="size-3.5 text-teal-600" />
                                Voice AI ({period})
                            </CardDescription>
                            <CardTitle className="text-xl tabular-nums xl:text-2xl">
                                {kpis.monthly_voice_minutes} min
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                {/* Nostro IBAN + Stripe Piattaforma per Incassi Pubblicità */}
                <Card className="border-teal-500/30">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Landmark className="size-5 text-teal-600" />
                            Incassi Pubblicità Piattaforma — Nostro IBAN &amp;
                            Stripe
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Coordinate mostrate automaticamente alle aziende su{' '}
                            <Link
                                href="/partner/pubblica"
                                className="underline hover:text-foreground"
                            >
                                /partner/pubblica
                            </Link>{' '}
                            per pagare gli spazi pubblicitari direttamente sul
                            conto QuantumClinik.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitPlatformSettings}
                            className="space-y-4"
                        >
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        Ragione Sociale Piattaforma
                                    </Label>
                                    <Input
                                        value={
                                            settingsForm.data.company_legal_name
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'company_legal_name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        P.IVA Piattaforma
                                    </Label>
                                    <Input
                                        value={settingsForm.data.vat_number}
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'vat_number',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        Intestatario Conto Corrente
                                    </Label>
                                    <Input
                                        value={
                                            settingsForm.data
                                                .bank_account_holder
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'bank_account_holder',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        Email Amministrazione
                                    </Label>
                                    <Input
                                        type="email"
                                        value={settingsForm.data.billing_email}
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'billing_email',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid gap-3 md:grid-cols-4">
                                <div className="grid gap-1 md:col-span-2">
                                    <Label className="text-xs">
                                        Nostro IBAN Aziendale (Bonifici Sponsor)
                                    </Label>
                                    <Input
                                        className="font-mono text-xs"
                                        value={settingsForm.data.iban}
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'iban',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        BIC / SWIFT
                                    </Label>
                                    <Input
                                        className="font-mono text-xs"
                                        value={settingsForm.data.bic_swift}
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'bic_swift',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Label className="text-xs">
                                        Prefisso Causale
                                    </Label>
                                    <Input
                                        className="font-mono text-xs"
                                        value={settingsForm.data.invoice_prefix}
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'invoice_prefix',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col justify-between gap-3 rounded-lg border border-border bg-muted/20 p-3 sm:flex-row sm:items-center">
                                <label className="flex cursor-pointer items-center gap-2.5 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={
                                            settingsForm.data
                                                .stripe_platform_enabled
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'stripe_platform_enabled',
                                                e.target.checked,
                                            )
                                        }
                                        className="size-4 accent-teal-600"
                                    />
                                    <CreditCard className="size-4 text-teal-600" />
                                    <span>
                                        <strong>
                                            Stripe Piattaforma Attivo
                                        </strong>{' '}
                                        — Consenti alle aziende di pagare subito
                                        con Carta/SEPA su{' '}
                                        {settingsForm.data.stripe_account_label}
                                    </span>
                                </label>
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={settingsForm.processing}
                                    className="bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Salva IBAN &amp; Stripe Piattaforma
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {/* Partner Campaigns Moderation + Payment Confirmation */}
                <Card>
                    <CardHeader className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <Megaphone className="size-5 text-teal-600" />
                                Inserzioni Aziende Partner (
                                {partnerCampaigns.length})
                            </CardTitle>
                            <CardDescription>
                                Verifica pagamenti (Stripe / Bonifico IBAN) e
                                approva le inserzioni per studi e istituti
                                odontotecnici.
                            </CardDescription>
                        </div>
                        <div className="flex items-center gap-2">
                            {kpis.pending_partner_campaigns > 0 && (
                                <Badge className="bg-amber-600 text-white hover:bg-amber-600">
                                    {kpis.pending_partner_campaigns} in attesa
                                    approvazione
                                </Badge>
                            )}
                            <Badge variant="outline">
                                {kpis.total_partner_leads} lead generati
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {partnerCampaigns.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Nessuna campagna partner ancora inviata.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-b border-border text-xs text-muted-foreground">
                                            <th className="py-2 pr-4 font-medium">
                                                Azienda &amp; Novità
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Pacchetto &amp; Incasso
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Stato
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Performance
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Azioni
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {partnerCampaigns.map((campaign) => (
                                            <tr key={campaign.id}>
                                                <td className="py-3 pr-4">
                                                    <div className="font-medium">
                                                        {campaign.title}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {campaign.company_name}{' '}
                                                        ·{' '}
                                                        {
                                                            campaign.category_label
                                                        }
                                                    </div>
                                                    <div className="text-[11px] text-teal-600 dark:text-teal-400">
                                                        Target:{' '}
                                                        {
                                                            campaign.target_audience_label
                                                        }
                                                    </div>
                                                </td>
                                                <td className="py-3 pr-4">
                                                    <div className="text-xs font-semibold uppercase">
                                                        {
                                                            campaign.placement_tier
                                                        }{' '}
                                                        · €
                                                        {
                                                            campaign.monthly_fee_eur
                                                        }
                                                        /m
                                                    </div>
                                                    <div className="mt-1">
                                                        {paymentBadge(
                                                            campaign.payment_status,
                                                            campaign.payment_method,
                                                        )}
                                                    </div>
                                                    {campaign.payment_reference && (
                                                        <div className="mt-0.5 font-mono text-[10px] text-muted-foreground">
                                                            {
                                                                campaign.payment_reference
                                                            }
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {statusBadge(
                                                        campaign.status,
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4 text-xs tabular-nums">
                                                    <div>
                                                        {
                                                            campaign.impressions_count
                                                        }{' '}
                                                        views ·{' '}
                                                        {campaign.clicks_count}{' '}
                                                        click
                                                    </div>
                                                    <div className="font-medium text-teal-600 dark:text-teal-400">
                                                        {campaign.leads_count}{' '}
                                                        lead B2B
                                                    </div>
                                                </td>
                                                <td className="py-3 text-right">
                                                    <div className="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                        {campaign.payment_status !==
                                                            'paid' && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 border-amber-500/40 px-2 text-xs text-amber-500"
                                                                onClick={() =>
                                                                    confirmCampaignPayment(
                                                                        campaign.id,
                                                                    )
                                                                }
                                                            >
                                                                <Landmark className="mr-1 size-3" />
                                                                Conferma
                                                                Bonifico
                                                            </Button>
                                                        )}
                                                        {campaign.status !==
                                                            'approved' && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                className="h-7 bg-emerald-600 px-2.5 text-xs text-white hover:bg-emerald-700"
                                                                onClick={() =>
                                                                    updateCampaignStatus(
                                                                        campaign.id,
                                                                        'approved',
                                                                    )
                                                                }
                                                            >
                                                                <CheckCircle2 className="mr-1 size-3.5" />
                                                                Approva
                                                            </Button>
                                                        )}
                                                        {campaign.status ===
                                                            'approved' && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 px-2.5 text-xs"
                                                                onClick={() =>
                                                                    updateCampaignStatus(
                                                                        campaign.id,
                                                                        'paused',
                                                                    )
                                                                }
                                                            >
                                                                <PauseCircle className="mr-1 size-3.5" />
                                                                Pausa
                                                            </Button>
                                                        )}
                                                        {campaign.status !==
                                                            'rejected' && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                className="h-7 px-2 text-xs text-rose-500 hover:text-rose-600"
                                                                onClick={() =>
                                                                    updateCampaignStatus(
                                                                        campaign.id,
                                                                        'rejected',
                                                                    )
                                                                }
                                                            >
                                                                <XCircle className="size-3.5" />
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Gestione Moduli per ogni Studio / Istituto Odontotecnico */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <SlidersHorizontal className="size-5 text-teal-600" />
                            Istituti &amp; Studi Iscritti — Moduli Attivabili (
                            {clinics.length})
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Attiva o disattiva Poltrone, App Dottore, Cartelle
                            Pazienti, Voice AI o Magazzino per ogni singolo
                            studio o istituto odontotecnico.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {clinics.map((clinic) => {
                            const draft = clinicDrafts[clinic.id] ?? {
                                facility_type: clinic.facility_type,
                                enabled_modules: clinic.enabled_modules,
                            };

                            return (
                                <div
                                    key={clinic.id}
                                    className="space-y-3 rounded-xl border border-border p-4"
                                >
                                    <div className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                        <div>
                                            <div className="font-semibold">
                                                {clinic.name}
                                                {clinic.city
                                                    ? ` · ${clinic.city}`
                                                    : ''}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {clinic.organization_name}
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <select
                                                value={draft.facility_type}
                                                onChange={(e) =>
                                                    setClinicFacilityType(
                                                        clinic.id,
                                                        e.target.value,
                                                    )
                                                }
                                                className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                                            >
                                                {Object.entries(
                                                    facilityTypes,
                                                ).map(([key, label]) => (
                                                    <option
                                                        key={key}
                                                        value={key}
                                                    >
                                                        {label}
                                                    </option>
                                                ))}
                                            </select>
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="h-8 bg-teal-600 text-xs text-white hover:bg-teal-700"
                                                onClick={() =>
                                                    saveClinicModules(
                                                        clinic.id,
                                                        clinic.name,
                                                    )
                                                }
                                            >
                                                Salva Moduli
                                            </Button>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap gap-2">
                                        {moduleCatalog.map((mod) => {
                                            const active = Boolean(
                                                draft.enabled_modules[mod.key],
                                            );
                                            return (
                                                <button
                                                    key={mod.key}
                                                    type="button"
                                                    onClick={() =>
                                                        toggleClinicModule(
                                                            clinic.id,
                                                            mod.key,
                                                        )
                                                    }
                                                    className={`rounded-full border px-2.5 py-1 text-xs font-medium transition ${
                                                        active
                                                            ? 'border-teal-500/60 bg-teal-500/15 text-teal-600 dark:text-teal-300'
                                                            : 'border-border bg-muted/30 text-muted-foreground line-through'
                                                    }`}
                                                >
                                                    {mod.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>

                {/* Recent B2B Partner Leads */}
                {recentPartnerLeads.length > 0 && (
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Ultimi Lead Generati per le Aziende Partner
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="divide-y divide-border">
                            {recentPartnerLeads.map((lead) => (
                                <div
                                    key={lead.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-xs first:pt-0 last:pb-0"
                                >
                                    <div>
                                        <span className="font-semibold">
                                            {lead.doctor_or_clinic_name}
                                        </span>{' '}
                                        →{' '}
                                        <span className="text-teal-600 dark:text-teal-400">
                                            {lead.company_name}
                                        </span>{' '}
                                        <span className="text-muted-foreground">
                                            ({lead.campaign_title})
                                        </span>
                                    </div>
                                    <div className="flex items-center gap-2 text-muted-foreground">
                                        <Badge
                                            variant="secondary"
                                            className="text-[11px]"
                                        >
                                            {lead.request_type}
                                        </Badge>
                                        <span>{lead.created_at}</span>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Organizzazioni Clienti</CardTitle>
                        <CardDescription>
                            Stato abbonamento e utilizzo minuti Voice AI per
                            ciascun cliente SaaS.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b border-border text-xs text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Organizzazione
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Piano
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Sedi
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Voice AI ({period})
                                        </th>
                                        <th className="py-2 font-medium">
                                            Canone
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {organizations.map((org) => (
                                        <tr key={org.id}>
                                            <td className="py-3 pr-4">
                                                <div className="font-medium">
                                                    {org.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {org.billing_email ?? '—'}
                                                </div>
                                            </td>
                                            <td className="py-3 pr-4">
                                                <Badge variant="secondary">
                                                    {org.plan_name}
                                                </Badge>
                                            </td>
                                            <td className="py-3 pr-4">
                                                {org.clinics_count}
                                            </td>
                                            <td className="py-3 pr-4 text-xs">
                                                {org.voice_minutes_used} /{' '}
                                                {org.voice_minutes_included} min
                                            </td>
                                            <td className="py-3 font-semibold">
                                                €{org.monthly_price_eur}/m
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

SuperAdminOverview.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Super-Admin SaaS', href: '/admin' },
    ],
};
