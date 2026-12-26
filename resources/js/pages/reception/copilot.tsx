import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowUpRight,
    BrainCircuit,
    Sparkles,
    TrendingUp,
    Users,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { dashboard } from '@/routes';

type CopilotProps = {
    clinicName: string;
    report: {
        headline: {
            avg_chair_hourly_cents: number;
            quote_acceptance_rate: number;
            pending_quotes_value_cents: number;
            no_show_count: number;
            no_show_lost_cents: number;
            total_revenue_cents: number;
        };
        chairs: {
            id: number;
            name: string;
            appointments_count: number;
            hours_booked: number;
            revenue_cents: number;
            hourly_cents: number;
        }[];
        doctors: {
            user_id: number;
            name: string;
            role_label: string;
            plans_total: number;
            plans_accepted: number;
            acceptance_rate: number;
            completed_revenue_cents: number;
            commission_cents: number;
        }[];
        top_services: {
            name: string;
            duration_minutes: number;
            price_cents: number;
            hourly_cents: number;
            bookings_count: number;
        }[];
        recommendations: {
            priority: string;
            title: string;
            impact: string;
            action_label: string;
            action_href: string;
        }[];
    };
};

function formatEur(cents: number): string {
    return new Intl.NumberFormat('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ReceptionCopilot({ clinicName, report }: CopilotProps) {
    const maxChairHourly = Math.max(
        1,
        ...report.chairs.map((c) => c.hourly_cents),
    );

    return (
        <>
            <Head title="Copilota AI — Controllo di Gestione" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                                Copilota AI Gestionale
                            </h1>
                            <Badge className="gap-1 bg-primary/15 text-primary">
                                <BrainCircuit className="size-3.5" />
                                Margini & Poltrone Live
                            </Badge>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinicName} · Redditività oraria per poltrona,
                            conversione preventivi per dottore, costo no-show e
                            azioni consigliate.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/fatturaquantum">
                            Apri Bilancio FatturaQuantum
                            <ArrowUpRight className="size-4" />
                        </Link>
                    </Button>
                </div>

                {/* Top Bento KPIs */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Card className="bg-primary p-5 text-primary-foreground">
                        <p className="text-xs font-medium opacity-85">
                            Redditività Media Poltrona
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            €{formatEur(report.headline.avg_chair_hourly_cents)}
                            <span className="text-sm font-normal opacity-85">
                                /ora
                            </span>
                        </p>
                        <p className="mt-1 text-[11px] opacity-85">
                            Calcolata sugli slot prenotati in sede
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Accettazione Preventivi
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {report.headline.quote_acceptance_rate}%
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            In sospeso: €
                            {formatEur(
                                report.headline.pending_quotes_value_cents,
                            )}
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Impatto No-Show
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            €{formatEur(report.headline.no_show_lost_cents)}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            {report.headline.no_show_count} appuntamenti
                            disertati
                        </p>
                    </Card>

                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Incassi Tracciati Totali
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            €{formatEur(report.headline.total_revenue_cents)}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            Sincronizzati con Bilancio Studio
                        </p>
                    </Card>
                </div>

                {/* Deep Petrol Analytics Stage */}
                <section className="quantum-stage-dark rounded-[28px] p-5 text-slate-100 md:p-7">
                    <div className="grid gap-6 lg:grid-cols-12">
                        {/* Left: Chair Hourly Profitability + Top Services */}
                        <div className="space-y-5 lg:col-span-6">
                            <div className="space-y-3">
                                <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                    <TrendingUp className="size-4 text-teal-300" />
                                    Redditività Oraria per Poltrona (€/ora)
                                </h2>
                                <div className="space-y-2.5">
                                    {report.chairs.map((chair) => {
                                        const pct = Math.max(
                                            10,
                                            Math.round(
                                                (chair.hourly_cents /
                                                    maxChairHourly) *
                                                    100,
                                            ),
                                        );
                                        return (
                                            <div
                                                key={chair.id}
                                                className="space-y-1.5 rounded-2xl border border-white/10 bg-white/[0.04] p-3.5"
                                            >
                                                <div className="flex items-center justify-between text-xs">
                                                    <span className="font-semibold text-white">
                                                        {chair.name}
                                                    </span>
                                                    <span className="font-semibold text-teal-200 tabular-nums">
                                                        €
                                                        {formatEur(
                                                            chair.hourly_cents,
                                                        )}
                                                        /h ·{' '}
                                                        {chair.hours_booked}h
                                                    </span>
                                                </div>
                                                <div className="h-2 w-full rounded-full bg-white/10">
                                                    <div
                                                        className="quantum-timeline-hatch h-full rounded-full"
                                                        style={{
                                                            width: `${pct}%`,
                                                        }}
                                                    />
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>

                            <div className="space-y-2.5">
                                <h2 className="text-base font-medium text-white">
                                    Top Prestazioni per Margine Orario
                                </h2>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {report.top_services.map((svc, idx) => (
                                        <div
                                            key={idx}
                                            className="rounded-2xl border border-white/10 bg-white/[0.04] p-3 text-xs"
                                        >
                                            <p className="truncate font-semibold text-white">
                                                {svc.name}
                                            </p>
                                            <p className="mt-1 text-teal-200 tabular-nums">
                                                €{formatEur(svc.hourly_cents)}
                                                /ora · {
                                                    svc.duration_minutes
                                                }{' '}
                                                min
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* Right: Frosted Glass AI Recommendations + Doctor Performance */}
                        <div className="space-y-5 lg:col-span-6">
                            <div className="quantum-stage-glass space-y-3 rounded-[24px] p-5">
                                <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                    <Sparkles className="size-4 text-teal-200" />
                                    Azioni Consigliate dal Copilota AI
                                </h2>
                                <div className="space-y-2.5">
                                    {report.recommendations.map((rec, idx) => (
                                        <div
                                            key={idx}
                                            className="flex flex-col justify-between gap-2 rounded-2xl border border-white/15 bg-black/15 p-3.5 sm:flex-row sm:items-center"
                                        >
                                            <div className="space-y-0.5">
                                                <div className="flex items-center gap-1.5">
                                                    {rec.priority ===
                                                        'high' && (
                                                        <AlertTriangle className="size-3.5 text-amber-300" />
                                                    )}
                                                    <p className="text-xs font-semibold text-white">
                                                        {rec.title}
                                                    </p>
                                                </div>
                                                <p className="text-[11px] text-teal-100/80">
                                                    {rec.impact}
                                                </p>
                                            </div>
                                            <Link
                                                href={rec.action_href}
                                                className="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-3.5 py-1.5 text-[11px] font-semibold text-[#122228] hover:bg-teal-50"
                                            >
                                                {rec.action_label}
                                                <ArrowUpRight className="size-3" />
                                            </Link>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="space-y-2.5 rounded-[24px] border border-white/12 bg-white/[0.04] p-5">
                                <h2 className="flex items-center gap-2 text-base font-medium text-white">
                                    <Users className="size-4 text-teal-300" />
                                    Conversione & Produzione per Dottore
                                </h2>
                                <div className="space-y-2">
                                    {report.doctors.map((doc) => (
                                        <div
                                            key={doc.user_id}
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-full border border-white/10 bg-white/[0.04] px-4 py-2 text-xs"
                                        >
                                            <div>
                                                <p className="font-semibold text-white">
                                                    {doc.name}
                                                </p>
                                                <p className="text-[10px] text-slate-400">
                                                    {doc.role_label} ·{' '}
                                                    {doc.plans_accepted}/
                                                    {doc.plans_total} preventivi
                                                    accettati (
                                                    {doc.acceptance_rate}%)
                                                </p>
                                            </div>
                                            <span className="font-semibold text-teal-200 tabular-nums">
                                                €
                                                {formatEur(
                                                    doc.completed_revenue_cents,
                                                )}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

ReceptionCopilot.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Copilota AI Gestionale', href: '/copilot' },
    ],
};
