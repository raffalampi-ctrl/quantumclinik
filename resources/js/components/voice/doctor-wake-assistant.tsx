import { Link } from '@inertiajs/react';
import {
    CheckCircle2,
    Copy,
    ExternalLink,
    KeyRound,
    Mic,
    MicOff,
    Send,
    Sparkles,
    Volume2,
    Watch,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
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

type SpeechRecognitionEventLike = {
    results: ArrayLike<{
        isFinal?: boolean;
        0?: { transcript: string };
    }>;
};

type SpeechRecognitionLike = {
    lang: string;
    continuous: boolean;
    interimResults: boolean;
    onresult: ((event: SpeechRecognitionEventLike) => void) | null;
    onerror: (() => void) | null;
    onend: (() => void) | null;
    start: () => void;
    stop: () => void;
};

type VoiceCommandResult = {
    status: 'executed' | 'ambiguous' | 'patient_not_found' | 'preview';
    spoken_response: string;
    patient?: {
        id: number;
        full_name: string;
        chart_url: string;
    };
    parsed?: {
        cleaned_command: string;
        condition: string | null;
        condition_label: string | null;
        tooth_fdi: string | null;
        surface: string;
        handover_task?: string | null;
    };
    candidates?: {
        id: number;
        full_name: string;
        birth_date: string | null;
        phone: string | null;
    }[];
};

type WatchTokenData = {
    token: string;
    endpoint: string;
    clinic_id: number;
    clinic_name: string;
};

type DoctorWakeAssistantProps = {
    showWatchSetup?: boolean;
};

const WAKE_WORD_REGEX =
    /(?:ehi|hey|ok|okay|ciao)?\s*quantum\s*(?:clini[ck]|klini[ck])?/i;

export function DoctorWakeAssistant({
    showWatchSetup = false,
}: DoctorWakeAssistantProps) {
    const [listening, setListening] = useState(false);
    const [busy, setBusy] = useState(false);
    const [speakBack, setSpeakBack] = useState(true);
    const [commandText, setCommandText] = useState(
        'Ehi QuantumClinik, segnami oggi otturazione sulla cartella clinica di Nicola, dente 43',
    );
    const [result, setResult] = useState<VoiceCommandResult | null>(null);
    const [watchData, setWatchData] = useState<WatchTokenData | null>(null);
    const [generatingToken, setGeneratingToken] = useState(false);
    const recognitionRef = useRef<SpeechRecognitionLike | null>(null);

    const speakItalian = (text: string) => {
        if (
            !speakBack ||
            typeof window === 'undefined' ||
            !('speechSynthesis' in window)
        ) {
            return;
        }
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'it-IT';
        utterance.rate = 1.02;
        window.speechSynthesis.speak(utterance);
    };

    const runCommand = async (
        rawCommand: string,
        patientIdOverride?: number,
    ) => {
        if (rawCommand.trim().length < 4) {
            return;
        }

        setBusy(true);
        try {
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '';
            const response = await fetch('/doctor/voice-command', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    command: rawCommand,
                    patient_id: patientIdOverride ?? null,
                    device: 'pwa',
                }),
            });

            if (response.ok) {
                const payload = (await response.json()) as VoiceCommandResult;
                setResult(payload);
                speakItalian(payload.spoken_response);

                if (payload.status === 'executed') {
                    toast.success(payload.spoken_response);
                } else if (payload.status === 'ambiguous') {
                    toast.info(payload.spoken_response);
                } else {
                    toast.error(payload.spoken_response);
                }
            }
        } finally {
            setBusy(false);
        }
    };

    const toggleWakeListener = () => {
        if (listening) {
            recognitionRef.current?.stop();
            setListening(false);
            return;
        }

        const win = window as unknown as {
            SpeechRecognition?: new () => SpeechRecognitionLike;
            webkitSpeechRecognition?: new () => SpeechRecognitionLike;
        };
        const SpeechCtor = win.SpeechRecognition ?? win.webkitSpeechRecognition;

        if (!SpeechCtor) {
            toast.info(
                'Microfono continuo non supportato da questo browser: usa il campo test rapido qui sotto o Apple Watch / Siri Shortcuts.',
            );
            return;
        }

        const recognition = new SpeechCtor();
        recognition.lang = 'it-IT';
        recognition.continuous = true;
        recognition.interimResults = false;

        recognition.onresult = (event) => {
            const lastIndex = event.results.length - 1;
            const transcript =
                event.results[lastIndex]?.[0]?.transcript?.trim();

            if (!transcript) {
                return;
            }

            setCommandText(transcript);

            if (WAKE_WORD_REGEX.test(transcript)) {
                void runCommand(transcript);
            }
        };

        recognition.onerror = () => setListening(false);
        recognition.onend = () => setListening(false);

        recognitionRef.current = recognition;
        recognition.start();
        setListening(true);
        toast.success(
            'Ascolto attivo: pronuncia "Ehi QuantumClinik, segnami oggi otturazione..."',
        );
    };

    const handleManualSubmit = (event: FormEvent) => {
        event.preventDefault();
        void runCommand(commandText);
    };

    const generateWatchToken = async () => {
        setGeneratingToken(true);
        try {
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '';
            const response = await fetch('/doctor/watch-token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    device_name: 'Apple Watch / Wear OS Dottore',
                }),
            });

            if (response.ok) {
                const data = (await response.json()) as WatchTokenData;
                setWatchData(data);
                toast.success('Token Smartwatch generato');
            }
        } finally {
            setGeneratingToken(false);
        }
    };

    const copyText = async (value: string, label: string) => {
        try {
            await navigator.clipboard.writeText(value);
            toast.success(`${label} copiato`);
        } catch {
            toast.info(value);
        }
    };

    return (
        <div className="space-y-4">
            <Card className="border-teal-500/30 bg-gradient-to-br from-teal-50/60 to-cyan-50/40 dark:from-teal-950/30 dark:to-slate-900">
                <CardHeader className="pb-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Sparkles className="size-4 text-teal-600" />
                                Assistente Vocale &ldquo;Ehi
                                QuantumClinik&rdquo;
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Mani libere in poltrona: aggiorna Odontogramma e
                                Diario Clinico cifrato con un comando vocale.
                            </CardDescription>
                        </div>

                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() => setSpeakBack(!speakBack)}
                                className={`inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-[11px] font-medium transition ${
                                    speakBack
                                        ? 'border-teal-500/40 bg-teal-500/10 text-teal-800 dark:text-teal-300'
                                        : 'border-border text-muted-foreground'
                                }`}
                                title="Risposta vocale TTS in italiano"
                            >
                                <Volume2 className="size-3.5" />
                                Voce {speakBack ? 'ON' : 'OFF'}
                            </button>

                            <Button
                                type="button"
                                size="sm"
                                onClick={toggleWakeListener}
                                className={
                                    listening
                                        ? 'animate-pulse bg-rose-600 text-white hover:bg-rose-700'
                                        : 'bg-teal-600 text-white hover:bg-teal-700'
                                }
                            >
                                {listening ? (
                                    <>
                                        <MicOff className="mr-1.5 size-3.5" />
                                        In ascolto...
                                    </>
                                ) : (
                                    <>
                                        <Mic className="mr-1.5 size-3.5" />
                                        Attiva &ldquo;Ehi QuantumClinik&rdquo;
                                    </>
                                )}
                            </Button>
                        </div>
                    </div>
                </CardHeader>

                <CardContent className="space-y-3">
                    <form
                        onSubmit={handleManualSubmit}
                        className="flex flex-col gap-2 sm:flex-row"
                    >
                        <Input
                            value={commandText}
                            onChange={(e) => setCommandText(e.target.value)}
                            placeholder="Ehi QuantumClinik, segnami oggi otturazione sulla cartella clinica di Nicola, dente 43"
                            className="bg-background text-xs"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            disabled={busy}
                            variant="outline"
                            className="shrink-0"
                        >
                            <Send className="mr-1.5 size-3.5" />
                            {busy ? 'Eseguo...' : 'Esegui comando'}
                        </Button>
                    </form>

                    {result && (
                        <div
                            className={`rounded-xl border p-3.5 text-xs ${
                                result.status === 'executed'
                                    ? 'border-emerald-300 bg-emerald-50/80 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-100'
                                    : result.status === 'ambiguous'
                                      ? 'border-amber-300 bg-amber-50/80 text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100'
                                      : 'border-rose-300 bg-rose-50/80 text-rose-950 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-100'
                            }`}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <p className="flex items-center gap-1.5 font-semibold">
                                        <CheckCircle2 className="size-4 shrink-0" />
                                        {result.spoken_response}
                                    </p>
                                    {result.parsed && (
                                        <div className="flex flex-wrap gap-1.5 pt-1">
                                            {result.parsed.condition_label && (
                                                <Badge variant="secondary">
                                                    {
                                                        result.parsed
                                                            .condition_label
                                                    }
                                                </Badge>
                                            )}
                                            {result.parsed.tooth_fdi && (
                                                <Badge variant="outline">
                                                    Dente FDI #
                                                    {result.parsed.tooth_fdi}
                                                </Badge>
                                            )}
                                            {result.parsed.surface !==
                                                'whole' && (
                                                <Badge variant="outline">
                                                    Superficie{' '}
                                                    {result.parsed.surface}
                                                </Badge>
                                            )}
                                        </div>
                                    )}
                                </div>

                                {result.patient && (
                                    <Button
                                        asChild
                                        size="sm"
                                        variant="outline"
                                        className="h-7 shrink-0 text-[11px]"
                                    >
                                        <Link href={result.patient.chart_url}>
                                            Apri Cartella
                                            <ExternalLink className="ml-1 size-3" />
                                        </Link>
                                    </Button>
                                )}
                            </div>

                            {result.status === 'ambiguous' &&
                                result.candidates && (
                                    <div className="mt-3 flex flex-wrap gap-2">
                                        {result.candidates.map((cand) => (
                                            <Button
                                                key={cand.id}
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    void runCommand(
                                                        commandText,
                                                        cand.id,
                                                    )
                                                }
                                            >
                                                {cand.full_name}
                                                {cand.birth_date
                                                    ? ` (${cand.birth_date})`
                                                    : ''}
                                            </Button>
                                        ))}
                                    </div>
                                )}
                        </div>
                    )}
                </CardContent>
            </Card>

            {showWatchSetup && (
                <Card>
                    <CardHeader className="pb-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Watch className="size-4 text-teal-600" />
                                    Collega Apple Watch (Siri) &amp; Wear OS
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Attiva &ldquo;Ehi Siri, QuantumClinik&rdquo;
                                    dal polso o dallo smartphone anche a schermo
                                    bloccato tramite Comandi Rapidi / Webhook
                                    Sanctum.
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={generatingToken}
                                onClick={() => void generateWatchToken()}
                            >
                                <KeyRound className="mr-1.5 size-3.5" />
                                {generatingToken
                                    ? 'Generazione...'
                                    : 'Genera Token Smartwatch'}
                            </Button>
                        </div>
                    </CardHeader>

                    {watchData && (
                        <CardContent className="space-y-3 text-xs">
                            <div className="rounded-xl border border-border bg-muted/40 p-3 font-mono text-[11px]">
                                <div className="flex items-center justify-between gap-2">
                                    <span>POST {watchData.endpoint}</span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            void copyText(
                                                watchData.endpoint,
                                                'Endpoint API',
                                            )
                                        }
                                        className="inline-flex items-center gap-1 text-teal-600 hover:underline"
                                    >
                                        <Copy className="size-3" />
                                        Copia
                                    </button>
                                </div>
                                <div className="mt-1.5 flex items-center justify-between gap-2 break-all">
                                    <span>
                                        Authorization: Bearer {watchData.token}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            void copyText(
                                                watchData.token,
                                                'Token Smartwatch',
                                            )
                                        }
                                        className="inline-flex shrink-0 items-center gap-1 text-teal-600 hover:underline"
                                    >
                                        <Copy className="size-3" />
                                        Copia
                                    </button>
                                </div>
                                <div className="mt-1">
                                    X-Clinic-Id: {watchData.clinic_id} (
                                    {watchData.clinic_name})
                                </div>
                                <div className="mt-1 text-muted-foreground">
                                    Body JSON:{' '}
                                    {
                                        '{"command": "<Testo dettato>", "device": "apple_watch"}'
                                    }
                                </div>
                            </div>
                            <p className="text-[11px] text-muted-foreground">
                                Su <strong>Apple Watch / iPhone</strong>: crea
                                un Comando Rapido chiamato{' '}
                                <em>&ldquo;QuantumClinik&rdquo;</em> con 3
                                azioni: 1) <em>Detta testo</em>, 2){' '}
                                <em>Ottieni contenuto di URL (POST JSON)</em>{' '}
                                verso l&apos;endpoint qui sopra, 3){' '}
                                <em>Pronuncia testo</em> sul campo{' '}
                                <code>spoken_response</code>.
                            </p>
                        </CardContent>
                    )}
                </Card>
            )}
        </div>
    );
}
