import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Bot,
    CheckCircle2,
    Clock,
    MessageSquare,
    PhoneCall,
    PhoneForwarded,
    Play,
    Sparkles,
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
import { dashboard } from '@/routes';

type VoiceCallRow = {
    id: number;
    provider: string;
    caller_phone: string;
    patient_id: number | null;
    patient_name: string;
    appointment_id: number | null;
    outcome: string;
    triage_level: string;
    duration_seconds: number;
    summary_ai: string | null;
    transcript: string | null;
    started_at: string;
    callback_resolved_at: string | null;
};

type PatientMessageRow = {
    id: number;
    patient_name: string;
    channel: string;
    driver: string;
    template: string;
    recipient: string;
    body: string;
    status: string;
    sent_at: string | null;
};

type VoiceCallsProps = {
    filter: string;
    calls: VoiceCallRow[];
    messages: PatientMessageRow[];
    services: {
        id: number;
        name: string;
        duration_minutes: number;
        is_emergency_eligible: boolean;
    }[];
    retellBlueprint: {
        provider?: string;
        tts_engine?: string;
        voice_id?: string;
        tools_base_url?: string;
        privacy_opening_notice?: string;
    };
    stats: {
        total_calls: number;
        booked_calls: number;
        pending_callbacks: number;
        monthly_minutes: number;
        billing_period: string;
    };
};

export default function VoiceCallsDashboard({
    filter,
    calls,
    messages,
    services,
    retellBlueprint,
    stats,
}: VoiceCallsProps) {
    const [expandedCallId, setExpandedCallId] = useState<number | null>(null);

    const simForm = useForm({
        scenario: 'book',
        caller_phone: '+393459998877',
        first_name: 'Sofia',
        last_name: 'Neri',
        service_id: services[0] ? String(services[0].id) : '',
    });

    const applyFilter = (nextFilter: string) => {
        router.get(
            '/voice-calls',
            { filter: nextFilter },
            { preserveScroll: true, preserveState: true },
        );
    };

    const runSimulation = (event: FormEvent) => {
        event.preventDefault();
        simForm.post('/voice-calls/simulate', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    'Chiamata AI simulata completata: agenda, metering e WhatsApp aggiornati',
                );
            },
        });
    };

    const resolveCallback = (callId: number) => {
        router.patch(
            `/voice-calls/${callId}/resolve-callback`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Richiamata segnata come evasa'),
            },
        );
    };

    return (
        <>
            <Head title="Chiamate AI & WhatsApp" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <Bot className="size-6 text-teal-600" />
                            Assistente Vocale AI &amp; Automazioni WhatsApp
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Architettura provider-agnostic (Retell AI + voce
                            ElevenLabs IT) con write-back diretto in agenda.
                        </p>
                    </div>
                    <Badge variant="outline" className="w-fit gap-1.5 py-1">
                        <Clock className="size-3.5 text-teal-600" />
                        Consumo {stats.billing_period}: {stats.monthly_minutes}{' '}
                        min
                    </Badge>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Chiamate Gestite AI
                            </CardDescription>
                            <CardTitle className="text-2xl">
                                {stats.total_calls}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Appuntamenti Prenotati
                            </CardDescription>
                            <CardTitle className="text-2xl text-teal-600">
                                {stats.booked_calls}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Richiamate Prioritarie
                            </CardDescription>
                            <CardTitle className="text-2xl text-amber-600">
                                {stats.pending_callbacks}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>
                                Minuti Voce AI ({stats.billing_period})
                            </CardDescription>
                            <CardTitle className="text-2xl">
                                {stats.monthly_minutes} min
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                {/* Simulatore Chiamata AI Locale */}
                <Card className="border-teal-500/30 bg-teal-50/30 dark:bg-teal-950/15">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Sparkles className="size-4 text-teal-600" />
                            Simulatore Chiamata AI in Entrata (End-to-End
                            Locale)
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Testa il flusso reale (`SlotEngine` → prenotazione →
                            conferma WhatsApp + link check-in → trascrizione
                            cifrata + metering) senza costi telefonici.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={runSimulation}
                            className="grid gap-3 md:grid-cols-6"
                        >
                            <select
                                className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                                value={simForm.data.scenario}
                                onChange={(e) =>
                                    simForm.setData('scenario', e.target.value)
                                }
                            >
                                <option value="book">
                                    Prenotazione Standard
                                </option>
                                <option value="urgent">
                                    Triage Urgenza Dolore
                                </option>
                                <option value="escalate">
                                    Escalation / Richiamata
                                </option>
                            </select>
                            <Input
                                placeholder="Nome"
                                value={simForm.data.first_name}
                                onChange={(e) =>
                                    simForm.setData(
                                        'first_name',
                                        e.target.value,
                                    )
                                }
                            />
                            <Input
                                placeholder="Cognome"
                                value={simForm.data.last_name}
                                onChange={(e) =>
                                    simForm.setData('last_name', e.target.value)
                                }
                            />
                            <Input
                                placeholder="Telefono chiamante"
                                value={simForm.data.caller_phone}
                                onChange={(e) =>
                                    simForm.setData(
                                        'caller_phone',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                            <select
                                className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                                value={simForm.data.service_id}
                                onChange={(e) =>
                                    simForm.setData(
                                        'service_id',
                                        e.target.value,
                                    )
                                }
                            >
                                {services.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                            <Button
                                type="submit"
                                disabled={simForm.processing}
                                className="bg-teal-600 text-white hover:bg-teal-700"
                            >
                                <Play className="mr-1.5 size-3.5" />
                                Simula Chiamata
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
                    <Card>
                        <CardHeader className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div>
                                <CardTitle className="text-base">
                                    Registro Chiamate AI ({calls.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Trascrizioni cifrate a riposo (GDPR).
                                </CardDescription>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                {(
                                    [
                                        ['all', 'Tutte'],
                                        ['urgent', 'Urgenze'],
                                        ['callback', 'Da richiamare'],
                                        ['booked', 'Prenotate'],
                                    ] as const
                                ).map(([key, label]) => (
                                    <Button
                                        key={key}
                                        size="sm"
                                        variant={
                                            filter === key
                                                ? 'default'
                                                : 'outline'
                                        }
                                        className="h-7 px-2.5 text-xs"
                                        onClick={() => applyFilter(key)}
                                    >
                                        {label}
                                    </Button>
                                ))}
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {calls.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nessuna chiamata trovata per il filtro
                                    selezionato.
                                </p>
                            ) : (
                                calls.map((call) => (
                                    <div
                                        key={call.id}
                                        className="rounded-xl border border-border p-3.5 text-sm"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <PhoneCall className="size-4 text-teal-600" />
                                                {call.patient_id ? (
                                                    <Link
                                                        href={`/patients/${call.patient_id}`}
                                                        className="font-semibold hover:text-teal-600 hover:underline"
                                                    >
                                                        {call.patient_name}
                                                    </Link>
                                                ) : (
                                                    <span className="font-semibold">
                                                        {call.patient_name}
                                                    </span>
                                                )}
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    {call.caller_phone}
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                {(call.triage_level ===
                                                    'urgent' ||
                                                    call.triage_level ===
                                                        'emergency') && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="gap-1 text-[10px]"
                                                    >
                                                        <AlertTriangle className="size-3" />
                                                        {call.triage_level}
                                                    </Badge>
                                                )}
                                                <Badge
                                                    variant="secondary"
                                                    className="text-[10px]"
                                                >
                                                    {call.outcome}
                                                </Badge>
                                                <span className="text-xs text-muted-foreground">
                                                    {call.duration_seconds}s
                                                </span>
                                            </div>
                                        </div>

                                        {call.summary_ai && (
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                {call.summary_ai}
                                            </p>
                                        )}

                                        <div className="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted-foreground">
                                            <span>
                                                {new Date(
                                                    call.started_at,
                                                ).toLocaleString('it-IT')}{' '}
                                                · Provider: {call.provider}
                                            </span>
                                            <div className="flex items-center gap-2">
                                                {call.transcript && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setExpandedCallId(
                                                                expandedCallId ===
                                                                    call.id
                                                                    ? null
                                                                    : call.id,
                                                            )
                                                        }
                                                        className="font-medium text-teal-600 hover:underline"
                                                    >
                                                        {expandedCallId ===
                                                        call.id
                                                            ? 'Nascondi trascrizione'
                                                            : 'Leggi trascrizione'}
                                                    </button>
                                                )}
                                                {call.outcome ===
                                                    'callback_required' &&
                                                    !call.callback_resolved_at && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            className="h-6 px-2 text-[11px]"
                                                            onClick={() =>
                                                                resolveCallback(
                                                                    call.id,
                                                                )
                                                            }
                                                        >
                                                            <CheckCircle2 className="mr-1 size-3 text-emerald-600" />
                                                            Segna richiamato
                                                        </Button>
                                                    )}
                                            </div>
                                        </div>

                                        {expandedCallId === call.id &&
                                            call.transcript && (
                                                <pre className="mt-3 rounded-lg bg-muted/60 p-3 font-sans text-xs whitespace-pre-wrap text-foreground">
                                                    {call.transcript}
                                                </pre>
                                            )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-sm">
                                    <MessageSquare className="size-4 text-emerald-600" />
                                    WhatsApp &amp; SMS Inviati (
                                    {messages.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Conferme post-chiamata, link check-in e
                                    lista d&apos;attesa.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-2.5">
                                {messages.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessun messaggio inviato finora.
                                    </p>
                                ) : (
                                    messages.map((msg) => (
                                        <div
                                            key={msg.id}
                                            className="rounded-lg border border-border p-2.5 text-xs"
                                        >
                                            <div className="flex items-center justify-between gap-2 font-medium">
                                                <span>{msg.patient_name}</span>
                                                <Badge
                                                    variant="outline"
                                                    className="text-[10px]"
                                                >
                                                    {msg.template}
                                                </Badge>
                                            </div>
                                            <p className="mt-1 line-clamp-3 text-[11px] text-muted-foreground">
                                                {msg.body}
                                            </p>
                                            <p className="mt-1 text-[10px] text-emerald-700 dark:text-emerald-400">
                                                {msg.channel} ({msg.driver}) ·{' '}
                                                {msg.status}
                                            </p>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-sm">
                                    <PhoneForwarded className="size-4 text-teal-600" />
                                    Configurazione Retell + ElevenLabs IT
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-xs text-muted-foreground">
                                <p>
                                    <strong className="text-foreground">
                                        Tools Base URL:
                                    </strong>{' '}
                                    <code className="rounded bg-muted px-1 py-0.5 text-[11px]">
                                        {retellBlueprint.tools_base_url}
                                    </code>
                                </p>
                                <p>
                                    <strong className="text-foreground">
                                        Voce TTS:
                                    </strong>{' '}
                                    {retellBlueprint.tts_engine} (
                                    {retellBlueprint.voice_id})
                                </p>
                                <p className="rounded-lg bg-muted/60 p-2 text-[11px] italic">
                                    &ldquo;
                                    {retellBlueprint.privacy_opening_notice}
                                    &rdquo;
                                </p>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

VoiceCallsDashboard.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Chiamate AI & WhatsApp', href: '/voice-calls' },
    ],
};
