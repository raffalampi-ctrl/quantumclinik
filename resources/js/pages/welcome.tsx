import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Bot,
    CalendarCheck2,
    Check,
    ClipboardList,
    Coins,
    Lock,
    MessageSquare,
    Mic,
    PhoneCall,
    ShieldCheck,
    Smartphone,
    Sparkles,
    Stethoscope,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

const PILLARS = [
    {
        icon: Bot,
        accent: 'bg-teal-500/10 text-teal-600 dark:text-teal-400',
        title: 'Assistente Vocale AI 24/7 in Italiano',
        description:
            'Risponde quando la segreteria è occupata o a studio chiuso con voce naturale ElevenLabs IT. Riconosce i pazienti dal numero, distingue urgenze reali da visite di routine e prenota, sposta o cancella direttamente in agenda.',
        highlights: [
            'Deviazione ibrida dal fisso dello studio in 5 minuti',
            'Verifica identità prima di spostamenti e disdette',
            'Trasferimento caldo in reception o ticket prioritario',
        ],
    },
    {
        icon: CalendarCheck2,
        accent: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
        title: 'Agenda Doppio-Vincolo & Anti-Buchi',
        description:
            'Incrocia automaticamente disponibilità del dottore, poltrone/riuniti compatibili e durata della prestazione. Zero sovrapposizioni reali e lista d’attesa attiva su WhatsApp appena si libera un posto.',
        highlights: [
            'Vista commutabile Per Dottore o Per Poltrona',
            'Cuscinetti urgenze giornalieri con rilascio automatico',
            'Sala d’attesa live sincronizzata con la poltrona',
        ],
    },
    {
        icon: Smartphone,
        accent: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        title: 'App PWA Dedicata al Singolo Dottore',
        description:
            'Ogni odontoiatra o igienista ha la propria app mobile installabile: agenda personale, alert critici rossi, cartelle condivise di studio, dettatura vocale AI Scribe e cruscotto provvigioni.',
        highlights: [
            'Un solo login per collaboratori attivi su più studi',
            'Notifica istantanea quando il paziente arriva in sala',
            'AI Scribe vocale con passaggio consegne alla reception',
        ],
    },
    {
        icon: ClipboardList,
        accent: 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
        title: 'Cartella Clinica Zero Carta & GDPR Art. 9',
        description:
            'Odontogramma SVG interattivo (permanenti e decidui), diario clinico, piani di cura con saldo incassi, RX/foto protette e check-in anamnesi compilato dal paziente su smartphone prima di arrivare.',
        highlights: [
            'Cifratura a riposo su diario, anamnesi e trascrizioni',
            'Alert rossi generati in automatico dal check-in paziente',
            'Registro Audit immutabile su ogni accesso alle cartelle',
        ],
    },
];

const WORKFLOW_STEPS = [
    {
        step: '01',
        title: 'Il paziente chiama lo studio',
        description:
            'Se la segreteria è impegnata o lo studio è chiuso, l’Assistente AI risponde subito, annuncia la privacy GDPR e riconosce il chiamante.',
        icon: PhoneCall,
    },
    {
        step: '02',
        title: 'Triage e prenotazione atomica',
        description:
            'SlotEngine trova uno slot reale libero sia per il dottore abilitato sia per la poltrona corretta, sbloccando i cuscinetti in caso di dolore acuto.',
        icon: Sparkles,
    },
    {
        step: '03',
        title: 'Check-in Zero Carta su WhatsApp',
        description:
            'A fine telefonata parte il riepilogo WhatsApp con il link firmato per compilare anamnesi e privacy da casa. Allergie e farmaci diventano alert rossi.',
        icon: MessageSquare,
    },
    {
        step: '04',
        title: 'Visita, AI Scribe & Consegna',
        description:
            'Il dottore gestisce la visita dalla sua PWA, aggiorna l’odontogramma e detta 20 secondi di nota vocale: diario salvato e consegna inviata in reception.',
        icon: Mic,
    },
];

const PLANS = [
    {
        name: 'Starter Studio',
        price: 149,
        description: 'Per studi mono-sede fino a 2 poltrone.',
        highlighted: false,
        features: [
            '1 sede operativa · fino a 2 poltrone',
            'Fino a 3 dottori con App PWA',
            '300 min/mese Assistente Vocale AI inclusi',
            'Agenda doppio-vincolo + Cartella clinica cifrata',
            'Check-in Zero Carta & Audit GDPR',
        ],
    },
    {
        name: 'Pro Clinica',
        price: 299,
        description: 'Per studi strutturati fino a 5 poltrone.',
        highlighted: true,
        features: [
            'Fino a 3 sedi · fino a 5 poltrone per sede',
            'Fino a 10 dottori con App PWA multi-studio',
            '1.000 min/mese Assistente Vocale AI inclusi',
            'AI Scribe vocale + Lista d’attesa WhatsApp',
            'Cruscotto compensi collaboratori & Piani di cura',
        ],
    },
    {
        name: 'Clinic Group',
        price: 599,
        description: 'Per gruppi odontoiatrici e poliambulatori.',
        highlighted: false,
        features: [
            'Fino a 20 sedi · fino a 20 poltrone per sede',
            'Fino a 50 dottori collaboratori',
            '3.500 min/mese Assistente Vocale AI inclusi',
            'Tariffa overage voce dedicata (€0,15/min)',
            'Onboarding prioritario e SLA dedicato UE',
        ],
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="QuantumClinik — Gestionale Odontoiatrico con Assistente Vocale AI" />

            <div className="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
                {/* Sticky Navigation */}
                <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-md dark:border-slate-800/80 dark:bg-slate-950/85">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                        <Link href="/" className="flex items-center gap-2.5">
                            <div className="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-teal-500 to-cyan-700 text-sm font-bold text-white shadow-sm">
                                QC
                            </div>
                            <div className="leading-tight">
                                <span className="text-base font-bold tracking-tight">
                                    QuantumClinik
                                </span>
                                <span className="block text-[10px] font-medium tracking-wider text-teal-600 uppercase dark:text-teal-400">
                                    Dental AI Suite
                                </span>
                            </div>
                        </Link>

                        <nav className="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex dark:text-slate-300">
                            <a
                                href="#funzionalita"
                                className="transition hover:text-teal-600"
                            >
                                Funzionalità
                            </a>
                            <a
                                href="#flusso"
                                className="transition hover:text-teal-600"
                            >
                                Come funziona
                            </a>
                            <a
                                href="#piani"
                                className="transition hover:text-teal-600"
                            >
                                Piani
                            </a>
                            <a
                                href="#gdpr"
                                className="transition hover:text-teal-600"
                            >
                                Sicurezza GDPR
                            </a>
                            <Link
                                href="/partner/pubblica"
                                className="font-medium text-teal-600 transition hover:text-teal-700 dark:text-teal-400"
                            >
                                Aziende &amp; Sponsor B2B
                            </Link>
                        </nav>

                        <div className="flex items-center gap-2.5">
                            {auth.user ? (
                                <>
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/doctor">
                                            <Stethoscope className="mr-1.5 size-4" />
                                            App Dottore
                                        </Link>
                                    </Button>
                                    <Button
                                        asChild
                                        size="sm"
                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                    >
                                        <Link href={dashboard()}>
                                            Apri Studio
                                            <ArrowRight className="ml-1.5 size-4" />
                                        </Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button asChild variant="ghost" size="sm">
                                        <Link href={login()}>Accedi</Link>
                                    </Button>
                                    <Button
                                        asChild
                                        size="sm"
                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                    >
                                        <Link href={register()}>
                                            Prova gratis 14 gg
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                {/* Hero Section */}
                <section className="relative overflow-hidden border-b border-slate-200/80 bg-gradient-to-b from-white via-teal-50/40 to-slate-50 pt-14 pb-20 dark:border-slate-800 dark:from-slate-950 dark:via-teal-950/20 dark:to-slate-950">
                    <div className="mx-auto grid max-w-6xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-[1.1fr_0.9fr]">
                        <div className="space-y-6">
                            <Badge
                                variant="outline"
                                className="gap-1.5 border-teal-500/30 bg-teal-500/10 px-3 py-1 text-xs font-medium text-teal-700 dark:text-teal-300"
                            >
                                <Sparkles className="size-3.5" />
                                Gestionale Odontoiatrico SaaS · Voice AI
                                Italiano 24/7
                            </Badge>

                            <h1 className="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:leading-[1.1] dark:text-white">
                                Lo studio dentistico che{' '}
                                <span className="bg-gradient-to-r from-teal-600 to-cyan-600 bg-clip-text text-transparent dark:from-teal-400 dark:to-cyan-400">
                                    non perde più una chiamata.
                                </span>
                            </h1>

                            <p className="max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                                Un’unica piattaforma multi-studio che unisce{' '}
                                <strong className="font-semibold text-slate-900 dark:text-white">
                                    Assistente Vocale AI
                                </strong>{' '}
                                per prenotazioni e urgenze,{' '}
                                <strong className="font-semibold text-slate-900 dark:text-white">
                                    Agenda live doppio-vincolo
                                </strong>{' '}
                                e{' '}
                                <strong className="font-semibold text-slate-900 dark:text-white">
                                    App PWA dedicata a ogni singolo dottore
                                </strong>{' '}
                                con cartelle cliniche cifrate sempre a portata
                                di mano.
                            </p>

                            <div className="flex flex-wrap items-center gap-3 pt-1">
                                <Button
                                    asChild
                                    size="lg"
                                    className="bg-teal-600 px-6 text-white shadow-sm hover:bg-teal-700"
                                >
                                    <Link
                                        href={
                                            auth.user ? dashboard() : register()
                                        }
                                    >
                                        {auth.user
                                            ? 'Vai alla Dashboard Studio'
                                            : 'Crea il tuo Studio Gratis'}
                                        <ArrowRight className="ml-2 size-4" />
                                    </Link>
                                </Button>
                                <Button asChild size="lg" variant="outline">
                                    <Link
                                        href={auth.user ? '/doctor' : login()}
                                    >
                                        <Stethoscope className="mr-2 size-4 text-teal-600" />
                                        {auth.user
                                            ? 'Apri App Dottore'
                                            : 'Accedi alla Demo Locale'}
                                    </Link>
                                </Button>
                            </div>

                            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2 text-xs text-slate-500 dark:text-slate-400">
                                <span className="inline-flex items-center gap-1.5">
                                    <ShieldCheck className="size-4 text-emerald-600" />
                                    GDPR Sanitario Art. 9
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <Lock className="size-4 text-teal-600" />
                                    Cifratura a riposo
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <Coins className="size-4 text-sky-600" />
                                    Multi-sede &amp; Provvigioni
                                </span>
                            </div>
                        </div>

                        {/* Live Product Preview Stack */}
                        <div className="space-y-4">
                            {/* Card 1: Incoming AI Call */}
                            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 dark:border-slate-800 dark:bg-slate-900">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2.5">
                                        <span className="flex size-9 items-center justify-center rounded-xl bg-teal-600 text-white">
                                            <Bot className="size-5" />
                                        </span>
                                        <div>
                                            <p className="text-sm font-semibold">
                                                Assistente Vocale AI · In linea
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Retell + Voce ElevenLabs IT ·
                                                Studio Milano Duomo
                                            </p>
                                        </div>
                                    </div>
                                    <Badge
                                        variant="destructive"
                                        className="animate-pulse text-[10px]"
                                    >
                                        Triage Urgenza
                                    </Badge>
                                </div>

                                <div className="mt-4 space-y-2 rounded-xl bg-slate-50 p-3.5 text-xs dark:bg-slate-800/70">
                                    <p className="text-slate-600 dark:text-slate-300">
                                        <strong className="text-slate-900 dark:text-white">
                                            Paziente (Matteo Galli):
                                        </strong>{' '}
                                        “Buongiorno, ho un dolore forte a un
                                        molare da stamattina, avete un posto
                                        oggi?”
                                    </p>
                                    <p className="text-teal-800 dark:text-teal-300">
                                        <strong>QuantumClinik AI:</strong> “Ho
                                        sbloccato lo slot urgenze oggi alle{' '}
                                        <strong>15:00</strong> con la{' '}
                                        <strong>Dr.ssa Elena Rossi</strong> sul
                                        Riunito 1. Le invio subito conferma e
                                        anamnesi su WhatsApp.”
                                    </p>
                                </div>

                                <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-emerald-700 dark:text-emerald-400">
                                    <span className="inline-flex items-center gap-1 font-medium">
                                        <Check className="size-3.5" />
                                        Slot bloccato in agenda · Conflitti: 0
                                    </span>
                                    <span className="inline-flex items-center gap-1 font-medium">
                                        <MessageSquare className="size-3.5" />
                                        WhatsApp + Link Check-in inviato
                                    </span>
                                </div>
                            </div>

                            {/* Card 2: Doctor PWA Preview */}
                            <div className="rounded-2xl border border-teal-500/25 bg-gradient-to-br from-slate-900 to-teal-950 p-5 text-white shadow-lg">
                                <div className="flex items-center justify-between text-xs">
                                    <span className="font-semibold text-teal-300">
                                        App Dottore PWA · Dr.ssa Elena Rossi
                                    </span>
                                    <span className="rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[10px] font-medium text-amber-200">
                                        1 paziente in sala d&apos;attesa
                                    </span>
                                </div>

                                <div className="mt-3 rounded-xl bg-white/10 p-3.5">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-sm font-semibold">
                                                Alessandro Moretti
                                            </p>
                                            <p className="text-xs text-teal-100">
                                                09:30 · Prima Visita +
                                                Odontogramma · Riunito 1
                                            </p>
                                        </div>
                                        <span className="rounded-lg bg-teal-500 px-2.5 py-1 text-xs font-semibold text-white">
                                            Chiama
                                        </span>
                                    </div>
                                    <div className="mt-2.5 flex flex-wrap gap-1.5">
                                        <span className="inline-flex items-center gap-1 rounded-full bg-rose-600 px-2.5 py-0.5 text-[10px] font-semibold">
                                            <AlertTriangle className="size-3" />
                                            Allergia Penicillina
                                        </span>
                                        <span className="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px]">
                                            Anamnesi firmata da casa
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* 4 Pillars */}
                <section
                    id="funzionalita"
                    className="mx-auto max-w-6xl px-4 py-20 sm:px-6"
                >
                    <div className="max-w-2xl">
                        <p className="text-xs font-semibold tracking-wider text-teal-600 uppercase dark:text-teal-400">
                            Tutto in un’unica piattaforma
                        </p>
                        <h2 className="mt-2 text-3xl font-bold tracking-tight">
                            Progettata sul lavoro reale degli studi dentistici
                            italiani
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Dalla telefonata del paziente alla poltrona fino
                            alla gestione delle provvigioni dei collaboratori
                            multi-studio.
                        </p>
                    </div>

                    <div className="mt-10 grid gap-6 md:grid-cols-2">
                        {PILLARS.map((pillar) => {
                            const Icon = pillar.icon;
                            return (
                                <div
                                    key={pillar.title}
                                    className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs transition hover:border-teal-500/40 dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <div
                                        className={`inline-flex size-11 items-center justify-center rounded-xl ${pillar.accent}`}
                                    >
                                        <Icon className="size-5" />
                                    </div>
                                    <h3 className="mt-4 text-lg font-semibold">
                                        {pillar.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                                        {pillar.description}
                                    </p>
                                    <ul className="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                                        {pillar.highlights.map((item) => (
                                            <li
                                                key={item}
                                                className="flex items-center gap-2"
                                            >
                                                <Check className="size-3.5 shrink-0 text-teal-600" />
                                                <span>{item}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            );
                        })}
                    </div>
                </section>

                {/* End-to-end Workflow */}
                <section
                    id="flusso"
                    className="border-y border-slate-200 bg-white py-20 dark:border-slate-800 dark:bg-slate-900/50"
                >
                    <div className="mx-auto max-w-6xl px-4 sm:px-6">
                        <div className="text-center">
                            <p className="text-xs font-semibold tracking-wider text-teal-600 uppercase dark:text-teal-400">
                                Automazione end-to-end
                            </p>
                            <h2 className="mt-2 text-3xl font-bold tracking-tight">
                                Dalla prima chiamata alla cartella aggiornata in
                                4 passaggi
                            </h2>
                        </div>

                        <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                            {WORKFLOW_STEPS.map((item) => {
                                const Icon = item.icon;
                                return (
                                    <div
                                        key={item.step}
                                        className="relative rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-slate-800 dark:bg-slate-900"
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="text-2xl font-extrabold text-teal-600/30">
                                                {item.step}
                                            </span>
                                            <Icon className="size-5 text-teal-600" />
                                        </div>
                                        <h3 className="mt-3 text-base font-semibold">
                                            {item.title}
                                        </h3>
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                            {item.description}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </section>

                {/* Pricing Section */}
                <section
                    id="piani"
                    className="mx-auto max-w-6xl px-4 py-20 sm:px-6"
                >
                    <div className="text-center">
                        <p className="text-xs font-semibold tracking-wider text-teal-600 uppercase dark:text-teal-400">
                            Piani trasparenti per sede
                        </p>
                        <h2 className="mt-2 text-3xl font-bold tracking-tight">
                            Scegli il piano adatto alle dimensioni del tuo
                            studio
                        </h2>
                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
                            14 giorni di prova gratuita · Nessun vincolo ·
                            Minuti Voice AI inclusi con avvisi automatici
                            all’80%.
                        </p>
                    </div>

                    <div className="mt-12 grid gap-6 lg:grid-cols-3">
                        {PLANS.map((plan) => (
                            <div
                                key={plan.name}
                                className={`flex flex-col justify-between rounded-2xl border p-6 ${
                                    plan.highlighted
                                        ? 'border-teal-600 bg-white shadow-xl ring-1 ring-teal-600 dark:bg-slate-900'
                                        : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900'
                                }`}
                            >
                                <div>
                                    <div className="flex items-center justify-between">
                                        <h3 className="text-lg font-bold">
                                            {plan.name}
                                        </h3>
                                        {plan.highlighted && (
                                            <Badge className="bg-teal-600 text-white">
                                                Più scelto
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        {plan.description}
                                    </p>
                                    <div className="mt-4 flex items-baseline gap-1">
                                        <span className="text-4xl font-extrabold">
                                            €{plan.price}
                                        </span>
                                        <span className="text-xs text-slate-500">
                                            /mese
                                        </span>
                                    </div>
                                    <ul className="mt-6 space-y-2.5 text-xs text-slate-600 dark:text-slate-300">
                                        {plan.features.map((feat) => (
                                            <li
                                                key={feat}
                                                className="flex items-center gap-2"
                                            >
                                                <Check className="size-4 shrink-0 text-teal-600" />
                                                <span>{feat}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <Button
                                    asChild
                                    className={`mt-8 w-full ${
                                        plan.highlighted
                                            ? 'bg-teal-600 text-white hover:bg-teal-700'
                                            : ''
                                    }`}
                                    variant={
                                        plan.highlighted ? 'default' : 'outline'
                                    }
                                >
                                    <Link
                                        href={
                                            auth.user ? '/billing' : register()
                                        }
                                    >
                                        {auth.user
                                            ? 'Gestisci Piano'
                                            : `Inizia con ${plan.name}`}
                                    </Link>
                                </Button>
                            </div>
                        ))}
                    </div>
                </section>

                {/* GDPR & Local Demo Banner */}
                <section
                    id="gdpr"
                    className="mx-auto max-w-6xl px-4 pb-20 sm:px-6"
                >
                    <div className="rounded-3xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 p-8 text-white sm:p-10">
                        <div className="grid items-center gap-8 lg:grid-cols-[1.4fr_0.6fr]">
                            <div className="space-y-3">
                                <div className="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-teal-200">
                                    <ShieldCheck className="size-4" />
                                    Privacy by Design · Conformità GDPR Art. 9
                                </div>
                                <h2 className="text-2xl font-bold sm:text-3xl">
                                    Sicurezza clinica costruita dal primo giorno
                                </h2>
                                <p className="text-sm leading-relaxed text-slate-300">
                                    Isolamento multi-tenant rigoroso per sede,
                                    cifratura a riposo su note cliniche,
                                    anamnesi e trascrizioni, allegati RX/foto
                                    accessibili solo via URL temporanei firmati,
                                    pulizia automatica degli audio scaduti e
                                    audit trail immutabile.
                                </p>
                            </div>
                            <div className="flex flex-col gap-3">
                                <Button
                                    asChild
                                    size="lg"
                                    className="bg-teal-500 text-slate-950 hover:bg-teal-400"
                                >
                                    <Link
                                        href={auth.user ? dashboard() : login()}
                                    >
                                        {auth.user
                                            ? 'Entra nella Dashboard'
                                            : 'Accedi all’Ambiente Demo'}
                                        <ArrowRight className="ml-2 size-4" />
                                    </Link>
                                </Button>
                                <p className="text-center text-[11px] text-slate-400">
                                    Demo locale pronta: titolare / dottore /
                                    segreteria@quantumclinik.test
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <footer className="border-t border-slate-200 bg-white py-8 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950">
                    <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 sm:flex-row sm:px-6">
                        <div className="flex items-center gap-2">
                            <span className="font-semibold text-slate-800 dark:text-slate-200">
                                QuantumClinik
                            </span>
                            <span>·</span>
                            <span>
                                Gestionale Odontoiatrico SaaS Multi-Studio
                            </span>
                        </div>
                        <div className="flex items-center gap-4">
                            <Link
                                href="/portale/login"
                                className="font-medium text-teal-600 hover:underline"
                            >
                                Area Pazienti
                            </Link>
                            <Link href={login()} className="hover:underline">
                                Accedi Studio
                            </Link>
                            <Link href={register()} className="hover:underline">
                                Registrati
                            </Link>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
