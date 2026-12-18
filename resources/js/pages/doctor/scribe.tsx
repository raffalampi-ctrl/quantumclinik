import { Head, Link, useForm } from '@inertiajs/react';
import { Mic, MicOff, Save, Sparkles } from 'lucide-react';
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
import { Label } from '@/components/ui/label';
import { DoctorWakeAssistant } from '@/components/voice/doctor-wake-assistant';

type SpeechRecognitionEventLike = {
    results: ArrayLike<ArrayLike<{ transcript: string }>>;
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

type AiScribeProps = {
    clinicName: string;
    patients: { id: number; full_name: string; phone: string | null }[];
    recentNotes: {
        id: number;
        patient_id: number;
        patient_name: string;
        doctor_name: string;
        body: string;
        handover_task_text: string | null;
        created_at: string | null;
    }[];
};

export default function DoctorAiScribe({
    clinicName,
    patients,
    recentNotes,
}: AiScribeProps) {
    const [listening, setListening] = useState(false);
    const [structuring, setStructuring] = useState(false);
    const [detectedTooth, setDetectedTooth] = useState<string | null>(null);
    const recognitionRef = useRef<SpeechRecognitionLike | null>(null);

    const form = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        raw_dictation: '',
        structured_body: '',
        handover_task_text: '',
    });

    const toggleDictation = () => {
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
                'Il browser non supporta il microfono nativo: puoi comunque scrivere o incollare la dettatura qui sotto.',
            );
            return;
        }

        const recognition = new SpeechCtor();
        recognition.lang = 'it-IT';
        recognition.continuous = true;
        recognition.interimResults = false;

        recognition.onresult = (event) => {
            const chunks: string[] = [];
            for (let i = 0; i < event.results.length; i++) {
                const text = event.results[i]?.[0]?.transcript;
                if (text) {
                    chunks.push(text.trim());
                }
            }
            const combined = chunks.join(' ');
            form.setData('raw_dictation', combined);
        };

        recognition.onerror = () => {
            setListening(false);
        };
        recognition.onend = () => {
            setListening(false);
        };

        recognitionRef.current = recognition;
        recognition.start();
        setListening(true);
    };

    const structurePreview = async () => {
        if (form.data.raw_dictation.trim().length < 5) {
            return;
        }

        setStructuring(true);
        try {
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '';
            const response = await fetch('/doctor/scribe/preview', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    raw_dictation: form.data.raw_dictation,
                }),
            });

            if (response.ok) {
                const data = (await response.json()) as {
                    structured_body: string;
                    detected_tooth_fdi: string | null;
                    handover_task: string | null;
                };
                setDetectedTooth(data.detected_tooth_fdi);
                form.setData({
                    ...form.data,
                    structured_body: data.structured_body,
                    handover_task_text: data.handover_task ?? '',
                });
                toast.success('Nota clinica strutturata da AI Scribe');
            }
        } finally {
            setStructuring(false);
        }
    };

    const submitNote = (event: FormEvent) => {
        event.preventDefault();
        form.post('/doctor/scribe', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset(
                    'raw_dictation',
                    'structured_body',
                    'handover_task_text',
                );
                setDetectedTooth(null);
                toast.success(
                    'Nota salvata in cartella cifrata e consegna inviata alla segreteria',
                );
            },
        });
    };

    return (
        <>
            <Head title={`AI Scribe · ${clinicName}`} />
            <div className="space-y-4">
                <section className="rounded-2xl border border-teal-500/20 bg-gradient-to-br from-teal-700 to-slate-900 p-5 text-white">
                    <div className="flex items-center justify-between gap-2">
                        <div>
                            <p className="text-xs text-teal-200">
                                {clinicName}
                            </p>
                            <h1 className="mt-0.5 text-xl font-bold">
                                AI Scribe Vocale alla Poltrona
                            </h1>
                            <p className="mt-1 text-xs text-teal-100">
                                Detta 20 secondi a fine visita: diario cifrato +
                                passaggio consegne automatico per la reception.
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="lg"
                            onClick={toggleDictation}
                            className={`rounded-full ${
                                listening
                                    ? 'animate-pulse bg-rose-600 text-white hover:bg-rose-700'
                                    : 'bg-white text-teal-900 hover:bg-teal-50'
                            }`}
                        >
                            {listening ? (
                                <>
                                    <MicOff className="mr-1.5 size-4" />
                                    Stop
                                </>
                            ) : (
                                <>
                                    <Mic className="mr-1.5 size-4" />
                                    Detta
                                </>
                            )}
                        </Button>
                    </div>
                </section>

                <DoctorWakeAssistant showWatchSetup />

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            Nuova Dettatura Clinica
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Esempio: &ldquo;Eseguita otturazione composita sul
                            36 con anestesia locale, rivedere il paziente tra 14
                            giorni per controllo e consegnare preventivo.&rdquo;
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitNote} className="space-y-3.5">
                            <div className="grid gap-1">
                                <Label className="text-xs">Paziente *</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    value={form.data.patient_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'patient_id',
                                            e.target.value,
                                        )
                                    }
                                    required
                                >
                                    {patients.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.full_name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="grid gap-1">
                                <div className="flex items-center justify-between">
                                    <Label className="text-xs">
                                        Trascrizione dettatura *
                                    </Label>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-7 text-xs"
                                        disabled={structuring}
                                        onClick={() => void structurePreview()}
                                    >
                                        <Sparkles className="mr-1 size-3 text-teal-600" />
                                        {structuring
                                            ? 'Elaboro...'
                                            : 'Struttura con AI'}
                                    </Button>
                                </div>
                                <textarea
                                    rows={3}
                                    className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                                    placeholder="Premi 'Detta' oppure scrivi la nota clinica..."
                                    value={form.data.raw_dictation}
                                    onChange={(e) =>
                                        form.setData(
                                            'raw_dictation',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                            </div>

                            {detectedTooth && (
                                <Badge variant="secondary">
                                    Elemento dentario rilevato: FDI #
                                    {detectedTooth}
                                </Badge>
                            )}

                            <div className="grid gap-1">
                                <Label className="text-xs">
                                    Nota strutturata (modificabile)
                                </Label>
                                <textarea
                                    rows={3}
                                    className="w-full rounded-md border border-input bg-muted/30 p-2.5 text-sm"
                                    placeholder="Verrà compilata automaticamente al salvataggio o cliccando 'Struttura con AI'"
                                    value={form.data.structured_body}
                                    onChange={(e) =>
                                        form.setData(
                                            'structured_body',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>

                            <div className="grid gap-1">
                                <Label className="text-xs">
                                    Passaggio consegne Segreteria
                                </Label>
                                <Input
                                    placeholder="Estratto automaticamente dalla dettatura (es. rivedere tra 14 giorni)"
                                    value={form.data.handover_task_text}
                                    onChange={(e) =>
                                        form.setData(
                                            'handover_task_text',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="w-full bg-teal-600 text-white hover:bg-teal-700"
                            >
                                <Save className="mr-1.5 size-4" />
                                Salva in Cartella Cifrata + Invia a Segreteria
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm">
                            Ultime Note AI Scribe ({recentNotes.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {recentNotes.length === 0 ? (
                            <p className="text-xs text-muted-foreground">
                                Nessuna nota AI Scribe ancora registrata.
                            </p>
                        ) : (
                            recentNotes.map((note) => (
                                <div
                                    key={note.id}
                                    className="rounded-xl border border-border p-3 text-xs"
                                >
                                    <div className="flex items-center justify-between">
                                        <Link
                                            href={`/patients/${note.patient_id}`}
                                            className="font-semibold text-teal-700 hover:underline dark:text-teal-400"
                                        >
                                            {note.patient_name}
                                        </Link>
                                        <span className="text-[11px] text-muted-foreground">
                                            {note.created_at
                                                ? new Date(
                                                      note.created_at,
                                                  ).toLocaleString('it-IT')
                                                : ''}
                                        </span>
                                    </div>
                                    <p className="mt-1.5 whitespace-pre-line">
                                        {note.body}
                                    </p>
                                    {note.handover_task_text && (
                                        <p className="mt-2 rounded bg-amber-50 px-2 py-1 text-[11px] text-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                                            Consegna: {note.handover_task_text}
                                        </p>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
