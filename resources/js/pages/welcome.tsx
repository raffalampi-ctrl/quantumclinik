import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    Bot,
    BrainCircuit,
    Calculator,
    CheckCircle2,
    Database,
    FileSignature,
    FileSpreadsheet,
    FlaskConical,
    Lock,
    Megaphone,
    Mic,
    Sparkles,
    Stethoscope,
} from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;

    // Interactive ROI Calculator state
    const [chairs, setChairs] = useState(3);
    const [missedCallsPerDay, setMissedCallsPerDay] = useState(4);
    const [avgTicketEur, setAvgTicketEur] = useState(180);

    // Conservative monthly recovery estimates:
    // - 35% of missed calls converted by Voice AI over 22 working days
    // - Recall 6m + Multi-option quotes uplift (~€420/chair/month)
    const voiceRecoveryMonth = Math.round(
        missedCallsPerDay * 22 * 0.35 * avgTicketEur,
    );
    const recallAndQuotesMonth = chairs * 420;
    const totalMonthlyGain = voiceRecoveryMonth + recallAndQuotesMonth;
    const totalYearlyGain = totalMonthlyGain * 12;
    const hoursSavedMonth = Math.round(chairs * 14 + missedCallsPerDay * 3.5);

    const features = [
        {
            icon: Bot,
            title: 'Assistente Vocale AI 24/7 + WhatsApp',
            desc: 'Risponde su occupato e fuori orario, prenota, sposta o disdice in agenda evitando doppie prenotazioni.',
        },
        {
            icon: FlaskConical,
            title: 'Ponte Studio ↔ Laboratorio & MDR 2017/745',
            desc: 'Prescrizioni protesiche digitali, tracking CAD/CAM, Dichiarazione di Conformità MDR e fattura B2B 4% in 1 click.',
        },
        {
            icon: Sparkles,
            title: 'Preventivatore Multi-Opzione alla Poltrona',
            desc: 'Mostra Base, Consigliato e Premium con simulatore rate in tempo reale e firma digitale sul tablet.',
        },
        {
            icon: FileSignature,
            title: 'Consensi Tablet, Ricette, Autoclave & 730',
            desc: 'Firma grafometrica SHA-256, ricette post-op sul Portale Paziente, registro autoclave/lotti e XML Sistema TS.',
        },
        {
            icon: BrainCircuit,
            title: 'Copilota AI Controllo di Gestione',
            desc: 'Redditività oraria per poltrona (€/ora), conversione preventivi per dottore e recupero no-show.',
        },
        {
            icon: Database,
            title: 'Importatore da OrisDent, XDent & AlfaDocs',
            desc: 'Migra anagrafiche pazienti e listini prestazioni via CSV in 2 minuti con blocco automatico duplicati.',
        },
        {
            icon: Lock,
            title: 'Chat Cifrata GDPR Studio, Lab & Pazienti',
            desc: 'Scambia foto colore dente e note cliniche direttamente sulle commesse, eliminando WhatsApp personali.',
        },
        {
            icon: FileSpreadsheet,
            title: 'Bridge FatturaQuantum & Bilancio Live',
            desc: 'Bilancio aziendale operativo, incassi POS/Stripe Connect riconciliati e invio FatturaPA 1.2.2.',
        },
    ];

    return (
        <>
            <Head title="QuantumClinik — Gestionale AI per Studi Dentistici & Laboratori" />

            <div className="relative min-h-svh text-foreground">
                <div aria-hidden="true" className="quantum-backdrop" />

                <div className="relative z-10 mx-auto flex max-w-[1380px] flex-col gap-10 px-4 py-5 md:px-8">
                    {/* Signature Floating Dark Pill Top Navigation */}
                    <header className="flex flex-wrap items-center justify-between gap-3">
                        <div className="quantum-circle-btn inline-flex items-center gap-2.5 rounded-full px-4 py-2">
                            <span className="flex size-7 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-4 fill-current" />
                            </span>
                            <span className="text-sm font-bold tracking-tight">
                                QuantumClinik
                            </span>
                        </div>

                        <nav className="quantum-pill-dock hidden items-center gap-1 rounded-full p-1.5 lg:flex">
                            <a
                                href="#funzionalita"
                                className="rounded-full px-4 py-2 text-xs font-medium text-slate-200 transition hover:bg-white/10 hover:text-white"
                            >
                                Funzionalità
                            </a>
                            <a
                                href="#roi"
                                className="rounded-full bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground"
                            >
                                Calcolatore ROI
                            </a>
                            <a
                                href="#piani"
                                className="rounded-full px-4 py-2 text-xs font-medium text-slate-200 transition hover:bg-white/10 hover:text-white"
                            >
                                Piani SaaS
                            </a>
                            <Link
                                href="/portale/login"
                                className="rounded-full px-4 py-2 text-xs font-medium text-slate-200 transition hover:bg-white/10 hover:text-white"
                            >
                                Portale Paziente
                            </Link>
                            <Link
                                href="/partner/pubblica"
                                className="rounded-full px-4 py-2 text-xs font-medium text-slate-200 transition hover:bg-white/10 hover:text-white"
                            >
                                Aziende Partner
                            </Link>
                        </nav>

                        <div className="flex items-center gap-2">
                            {auth.user ? (
                                <Button asChild className="h-10 px-5">
                                    <Link href={dashboard()}>
                                        Apri Dashboard Studio
                                        <ArrowUpRight className="size-4" />
                                    </Link>
                                </Button>
                            ) : (
                                <>
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="h-10 px-4"
                                    >
                                        <Link href={login()}>Accedi Staff</Link>
                                    </Button>
                                    <Button asChild className="h-10 px-5">
                                        <Link href={register()}>
                                            Prova Gratis 14gg
                                            <ArrowUpRight className="size-4" />
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    </header>

                    {/* Bento Hero Section */}
                    <section className="grid gap-5 lg:grid-cols-12">
                        <Card className="justify-between gap-6 p-7 md:p-10 lg:col-span-7">
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge className="gap-1.5 bg-primary/15 text-primary">
                                        <Sparkles className="size-3.5" />
                                        Piattaforma SaaS Multi-Studio &
                                        Laboratori Odontotecnici
                                    </Badge>
                                    <Badge variant="outline">
                                        100% Conformità GDPR & 730 Italia
                                    </Badge>
                                </div>

                                <h1 className="text-4xl leading-[1.1] font-semibold tracking-tight md:text-5xl">
                                    Il gestionale AI che unisce{' '}
                                    <span className="text-primary">
                                        Studi Dentistici, Dottori e Laboratori
                                    </span>
                                    .
                                </h1>

                                <p className="max-w-xl text-sm leading-relaxed text-muted-foreground md:text-base">
                                    Assistente vocale AI che risponde al
                                    telefono 24/7, comando vocale{' '}
                                    <strong>
                                        &ldquo;Ehi QuantumClinik&rdquo;
                                    </strong>{' '}
                                    alla poltrona, preventivatore 3 opzioni con
                                    firma tablet, ponte MDR con i laboratori
                                    odontotecnici e bilancio integrato con{' '}
                                    <strong>FatturaQuantum</strong>.
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button asChild size="lg" className="gap-2">
                                    <Link
                                        href={
                                            auth.user ? dashboard() : register()
                                        }
                                    >
                                        Attiva Prova Gratuita 14 Giorni
                                        <ArrowUpRight className="size-4" />
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="gap-2"
                                >
                                    <Link href={login()}>
                                        <Stethoscope className="size-4 text-primary" />
                                        Demo Live Studio / App Dottore
                                    </Link>
                                </Button>
                            </div>
                        </Card>

                        {/* Right Bento Live Stack */}
                        <div className="grid gap-4 lg:col-span-5">
                            <Card className="justify-between gap-4 bg-primary p-6 text-primary-foreground">
                                <div className="flex items-center justify-between">
                                    <span className="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                                        <Mic className="size-3.5" />
                                        Comando Vocale & Smartwatch
                                    </span>
                                    <ArrowUpRight className="size-4 opacity-85" />
                                </div>
                                <p className="text-lg leading-snug font-medium">
                                    &ldquo;Ehi QuantumClinik, segnami oggi
                                    otturazione dente 43 sulla cartella di
                                    Nicola.&rdquo;
                                </p>
                                <p className="text-xs opacity-85">
                                    Odontogramma FDI, diario clinico e compenso
                                    dottore aggiornati senza togliere i guanti.
                                </p>
                            </Card>

                            <div className="grid grid-cols-2 gap-4">
                                <Card className="justify-between p-5">
                                    <p className="text-xs text-muted-foreground">
                                        Portale Paziente
                                    </p>
                                    <p className="mt-2 text-2xl font-semibold">
                                        24/7
                                    </p>
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        Prenotazioni, firma consensi, rate e
                                        ricevute 730.
                                    </p>
                                </Card>

                                <Card className="justify-between p-5">
                                    <p className="text-xs text-muted-foreground">
                                        Ponte Laboratorio
                                    </p>
                                    <p className="mt-2 text-2xl font-semibold">
                                        MDR
                                    </p>
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        Ordini STL, conformità UE 2017/745 e
                                        FatturaPA 4%.
                                    </p>
                                </Card>
                            </div>
                        </div>
                    </section>

                    {/* Interactive ROI Calculator in Signature Deep Petrol Stage */}
                    <section
                        id="roi"
                        className="quantum-stage-dark rounded-[28px] p-6 text-slate-100 md:p-9"
                    >
                        <div className="grid gap-8 lg:grid-cols-12 lg:items-center">
                            <div className="space-y-5 lg:col-span-6">
                                <Badge className="gap-1.5 bg-primary/25 text-teal-100">
                                    <Calculator className="size-3.5" />
                                    Calcolatore ROI Studio Dentistico
                                </Badge>
                                <h2 className="text-2xl font-semibold tracking-tight text-white md:text-3xl">
                                    Quanto fatturato recuperi ogni mese con
                                    QuantumClinik?
                                </h2>

                                <div className="space-y-4">
                                    <div className="space-y-1.5">
                                        <div className="flex justify-between text-xs">
                                            <span className="text-slate-300">
                                                Numero di poltrone attive
                                            </span>
                                            <strong className="text-teal-200">
                                                {chairs} poltrone
                                            </strong>
                                        </div>
                                        <input
                                            type="range"
                                            min={1}
                                            max={12}
                                            value={chairs}
                                            onChange={(e) =>
                                                setChairs(
                                                    Number(e.target.value),
                                                )
                                            }
                                            className="w-full accent-teal-400"
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <div className="flex justify-between text-xs">
                                            <span className="text-slate-300">
                                                Chiamate perse al giorno
                                                (occupato / fuori orario)
                                            </span>
                                            <strong className="text-teal-200">
                                                {missedCallsPerDay} chiamate/gg
                                            </strong>
                                        </div>
                                        <input
                                            type="range"
                                            min={1}
                                            max={15}
                                            value={missedCallsPerDay}
                                            onChange={(e) =>
                                                setMissedCallsPerDay(
                                                    Number(e.target.value),
                                                )
                                            }
                                            className="w-full accent-teal-400"
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <div className="flex justify-between text-xs">
                                            <span className="text-slate-300">
                                                Valore medio visita / piano
                                            </span>
                                            <strong className="text-teal-200">
                                                €{avgTicketEur}
                                            </strong>
                                        </div>
                                        <input
                                            type="range"
                                            min={80}
                                            max={450}
                                            step={10}
                                            value={avgTicketEur}
                                            onChange={(e) =>
                                                setAvgTicketEur(
                                                    Number(e.target.value),
                                                )
                                            }
                                            className="w-full accent-teal-400"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="quantum-stage-glass space-y-5 rounded-[24px] p-6 lg:col-span-6">
                                <p className="text-xs font-medium text-teal-100/80">
                                    Stima Conservativa Recupero Mensile
                                </p>
                                <p className="text-4xl font-bold text-white tabular-nums md:text-5xl">
                                    +€
                                    {totalMonthlyGain.toLocaleString('it-IT')}
                                    <span className="text-base font-normal text-teal-100/80">
                                        /mese
                                    </span>
                                </p>

                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div className="rounded-2xl border border-white/15 bg-black/15 p-3.5">
                                        <p className="text-[11px] text-teal-100/75">
                                            Impatto Annuo
                                        </p>
                                        <p className="mt-1 text-lg font-semibold text-white tabular-nums">
                                            +€
                                            {totalYearlyGain.toLocaleString(
                                                'it-IT',
                                            )}
                                        </p>
                                    </div>
                                    <div className="rounded-2xl border border-white/15 bg-black/15 p-3.5">
                                        <p className="text-[11px] text-teal-100/75">
                                            Da Voice AI 24/7
                                        </p>
                                        <p className="mt-1 text-lg font-semibold text-white tabular-nums">
                                            +€
                                            {voiceRecoveryMonth.toLocaleString(
                                                'it-IT',
                                            )}
                                        </p>
                                    </div>
                                    <div className="rounded-2xl border border-white/15 bg-black/15 p-3.5">
                                        <p className="text-[11px] text-teal-100/75">
                                            Tempo Risparmiato
                                        </p>
                                        <p className="mt-1 text-lg font-semibold text-white tabular-nums">
                                            {hoursSavedMonth} ore/m
                                        </p>
                                    </div>
                                </div>

                                <Button
                                    asChild
                                    className="w-full bg-white text-[#0f1f24] hover:bg-teal-50"
                                >
                                    <Link href={register()}>
                                        Inizia Gratis 14 Giorni con il Tuo
                                        Studio
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </section>

                    {/* 8 Flagship Features Bento Grid */}
                    <section id="funzionalita" className="space-y-5">
                        <div className="text-center">
                            <h2 className="text-2xl font-semibold tracking-tight md:text-3xl">
                                Tutto in un&apos;unica piattaforma modulare
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Attiva solo i moduli che servono al tuo studio o
                                al tuo laboratorio odontotecnico.
                            </p>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {features.map((f) => (
                                <Card
                                    key={f.title}
                                    className="justify-between gap-3 p-5"
                                >
                                    <span className="inline-flex size-10 items-center justify-center rounded-full bg-primary/12 text-primary">
                                        <f.icon className="size-5" />
                                    </span>
                                    <div className="space-y-1.5">
                                        <h3 className="text-sm font-semibold">
                                            {f.title}
                                        </h3>
                                        <p className="text-xs leading-relaxed text-muted-foreground">
                                            {f.desc}
                                        </p>
                                    </div>
                                </Card>
                            ))}
                        </div>
                    </section>

                    {/* Pricing Section */}
                    <section id="piani" className="grid gap-5 lg:grid-cols-3">
                        {[
                            {
                                name: 'Studio Starter',
                                price: '€149',
                                desc: 'Per studi monosede fino a 3 poltrone.',
                                highlight: false,
                                perks: [
                                    'Agenda multi-poltrona & Portale Paziente',
                                    'Cartelle cliniche, Odontogramma & XML 730',
                                    'Consensi firmati tablet & Ricette rapide',
                                    'Importatore CSV da OrisDent / XDent',
                                ],
                            },
                            {
                                name: 'Studio Pro AI',
                                price: '€299',
                                desc: 'La scelta #1 per studi in crescita con Voice AI.',
                                highlight: true,
                                perks: [
                                    'Tutto Starter + Assistente Vocale AI 24/7',
                                    'App Dottore PWA + "Ehi QuantumClinik" + ASO',
                                    'Preventivatore 3 opzioni & Copilota AI Margini',
                                    'Bridge FatturaQuantum & Ponte Lab MDR',
                                ],
                            },
                            {
                                name: 'Gruppo Multi-Sede & Lab',
                                price: '€549',
                                desc: 'Per cliniche multi-sede e laboratori odontotecnici.',
                                highlight: false,
                                perks: [
                                    'Sedi e laboratori illimitati con moduli custom',
                                    'Chat cifrata GDPR Studio ↔ Laboratorio',
                                    'Riconciliazione bancaria + Magazzino avanzato',
                                    'Onboarding assistito & SLA prioritario',
                                ],
                            },
                        ].map((plan) => (
                            <Card
                                key={plan.name}
                                className={
                                    plan.highlight
                                        ? 'justify-between gap-6 border-primary bg-primary p-7 text-primary-foreground shadow-xl'
                                        : 'justify-between gap-6 p-7'
                                }
                            >
                                <div className="space-y-3">
                                    <h3 className="text-xl font-semibold">
                                        {plan.name}
                                    </h3>
                                    <p className="text-3xl font-bold tabular-nums">
                                        {plan.price}
                                        <span className="text-sm font-normal opacity-80">
                                            /mese
                                        </span>
                                    </p>
                                    <p className="text-xs opacity-85">
                                        {plan.desc}
                                    </p>
                                    <ul className="space-y-2 pt-2 text-xs">
                                        {plan.perks.map((perk) => (
                                            <li
                                                key={perk}
                                                className="flex items-start gap-2"
                                            >
                                                <CheckCircle2 className="mt-0.5 size-3.5 shrink-0" />
                                                <span>{perk}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                                <Button
                                    asChild
                                    variant={
                                        plan.highlight ? 'secondary' : 'default'
                                    }
                                    className="w-full"
                                >
                                    <Link href={register()}>
                                        Prova Gratis 14 Giorni
                                    </Link>
                                </Button>
                            </Card>
                        ))}
                    </section>

                    {/* Partner Hub B2B Footer Banner */}
                    <footer className="quantum-stage-dark flex flex-col items-start justify-between gap-4 rounded-[28px] p-6 text-slate-100 sm:flex-row sm:items-center md:p-8">
                        <div className="space-y-1">
                            <p className="flex items-center gap-2 text-xs font-semibold text-teal-300">
                                <Megaphone className="size-3.5" />
                                Sei un&apos;azienda di forniture o tecnologie
                                dentali?
                            </p>
                            <p className="text-lg font-semibold text-white">
                                Promuovi i tuoi prodotti su tutti gli studi e
                                laboratori QuantumClinik.
                            </p>
                        </div>
                        <Button
                            asChild
                            className="shrink-0 bg-white text-[#0f1f24] hover:bg-teal-50"
                        >
                            <Link href="/partner/pubblica">
                                Pubblica sul Partner Hub B2B
                                <ArrowUpRight className="size-4" />
                            </Link>
                        </Button>
                    </footer>
                </div>
            </div>
        </>
    );
}
