import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    CreditCard,
    PhoneCall,
    ShieldCheck,
} from 'lucide-react';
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
import { dashboard } from '@/routes';

type PlanDefinition = {
    key: string;
    name: string;
    description: string;
    monthly_price_eur: number;
    max_clinics: number;
    max_chairs_per_clinic: number;
    max_doctors_per_clinic: number;
    included_voice_minutes: number;
    overage_cents_per_minute: number;
};

type BillingProps = {
    organization: {
        id: number;
        name: string;
        vat_number: string | null;
        billing_email: string | null;
        plan_tier: string;
        trial_ends_at: string | null;
    };
    usage: {
        billing_period: string;
        plan: PlanDefinition;
        clinics_used: number;
        clinics_max: number;
        chairs_used: number;
        chairs_max: number;
        doctors_used: number;
        doctors_max: number;
        voice_minutes_used: number;
        voice_minutes_included: number;
        voice_usage_percent: number;
        overage_minutes: number;
        overage_cost_cents: number;
        threshold_alert: 'warning_80' | 'limit_100' | null;
        stripe_configured: boolean;
    };
    plans: PlanDefinition[];
};

export default function ReceptionBilling({
    organization,
    usage,
    plans,
}: BillingProps) {
    const selectPlan = (planTier: string) => {
        if (planTier === organization.plan_tier) {
            return;
        }

        router.post(
            '/billing/plan',
            { plan_tier: planTier },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success('Piano SaaS aggiornato con successo'),
            },
        );
    };

    const progressWidth = Math.min(100, usage.voice_usage_percent);

    return (
        <>
            <Head title="Piano & Consumi AI" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <CreditCard className="size-6 text-teal-600" />
                            Piano SaaS &amp; Metering Voice AI
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {organization.name}
                            {organization.vat_number
                                ? ` · P.IVA ${organization.vat_number}`
                                : ''}
                        </p>
                    </div>
                    <Badge
                        variant={
                            usage.stripe_configured ? 'default' : 'secondary'
                        }
                        className="w-fit gap-1.5"
                    >
                        <ShieldCheck className="size-3.5" />
                        {usage.stripe_configured
                            ? 'Stripe Live Connesso'
                            : 'Modalità Sandbox / Test Locale'}
                    </Badge>
                </div>

                {usage.threshold_alert && (
                    <div
                        className={`flex items-center gap-3 rounded-xl border p-4 text-sm ${
                            usage.threshold_alert === 'limit_100'
                                ? 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200'
                                : 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200'
                        }`}
                    >
                        <AlertTriangle className="size-5 shrink-0" />
                        <div>
                            <p className="font-semibold">
                                {usage.threshold_alert === 'limit_100'
                                    ? 'Soglia 100% minuti Voice AI superata'
                                    : 'Attenzione: superato l’80% dei minuti Voice AI inclusi'}
                            </p>
                            <p className="text-xs opacity-90">
                                Consumati {usage.voice_minutes_used} /{' '}
                                {usage.voice_minutes_included} min nel periodo{' '}
                                {usage.billing_period}. Overage stimato: €
                                {(usage.overage_cost_cents / 100).toFixed(2)}.
                            </p>
                        </div>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Piano Attivo</CardDescription>
                            <CardTitle className="text-xl">
                                {usage.plan.name}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            €{usage.plan.monthly_price_eur} / mese per
                            organizzazione
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Poltrone Sede</CardDescription>
                            <CardTitle className="text-xl">
                                {usage.chairs_used} / {usage.chairs_max}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Sedi attive: {usage.clinics_used} /{' '}
                            {usage.clinics_max}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Dottori in Sede</CardDescription>
                            <CardTitle className="text-xl">
                                {usage.doctors_used} / {usage.doctors_max}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Clinici abilitati con App PWA
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription className="flex items-center gap-1">
                                <PhoneCall className="size-3.5 text-teal-600" />
                                Minuti Voce AI ({usage.billing_period})
                            </CardDescription>
                            <CardTitle className="text-xl">
                                {usage.voice_minutes_used} /{' '}
                                {usage.voice_minutes_included} min
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1.5">
                            <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className={`h-full transition-all ${
                                        usage.voice_usage_percent >= 100
                                            ? 'bg-rose-600'
                                            : usage.voice_usage_percent >= 80
                                              ? 'bg-amber-500'
                                              : 'bg-teal-600'
                                    }`}
                                    style={{ width: `${progressWidth}%` }}
                                />
                            </div>
                            <p className="text-[11px] text-muted-foreground">
                                Extra: €
                                {(
                                    usage.plan.overage_cents_per_minute / 100
                                ).toFixed(2)}
                                /min · Overage mese: €
                                {(usage.overage_cost_cents / 100).toFixed(2)}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-5 lg:grid-cols-3">
                    {plans.map((plan) => {
                        const isCurrent = plan.key === organization.plan_tier;
                        return (
                            <Card
                                key={plan.key}
                                className={
                                    isCurrent
                                        ? 'border-teal-600 ring-1 ring-teal-600'
                                        : ''
                                }
                            >
                                <CardHeader>
                                    <div className="flex items-center justify-between">
                                        <CardTitle>{plan.name}</CardTitle>
                                        {isCurrent && (
                                            <Badge className="bg-teal-600 text-white">
                                                Attivo
                                            </Badge>
                                        )}
                                    </div>
                                    <CardDescription className="text-xs">
                                        {plan.description}
                                    </CardDescription>
                                    <div className="pt-2 text-3xl font-bold">
                                        €{plan.monthly_price_eur}
                                        <span className="text-xs font-normal text-muted-foreground">
                                            /mese
                                        </span>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <ul className="space-y-2 text-xs">
                                        <li className="flex items-center gap-2">
                                            <Check className="size-3.5 text-teal-600" />
                                            Fino a {plan.max_clinics}{' '}
                                            {plan.max_clinics === 1
                                                ? 'sede'
                                                : 'sedi'}
                                        </li>
                                        <li className="flex items-center gap-2">
                                            <Check className="size-3.5 text-teal-600" />
                                            Fino a {plan.max_chairs_per_clinic}{' '}
                                            poltrone per sede
                                        </li>
                                        <li className="flex items-center gap-2">
                                            <Check className="size-3.5 text-teal-600" />
                                            Fino a {plan.max_doctors_per_clinic}{' '}
                                            dottori con App PWA
                                        </li>
                                        <li className="flex items-center gap-2">
                                            <Check className="size-3.5 text-teal-600" />
                                            {plan.included_voice_minutes} min
                                            Voice AI inclusi/mese (€
                                            {(
                                                plan.overage_cents_per_minute /
                                                100
                                            ).toFixed(2)}
                                            /min extra)
                                        </li>
                                    </ul>

                                    <Button
                                        type="button"
                                        disabled={isCurrent}
                                        variant={
                                            isCurrent ? 'secondary' : 'default'
                                        }
                                        className="w-full"
                                        onClick={() => selectPlan(plan.key)}
                                    >
                                        {isCurrent
                                            ? 'Piano Corrente'
                                            : `Passa a ${plan.name}`}
                                    </Button>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            </div>
        </>
    );
}

ReceptionBilling.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Piano & Consumi AI', href: '/billing' },
    ],
};
