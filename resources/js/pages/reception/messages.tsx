import { Head, useForm } from '@inertiajs/react';
import { FlaskConical, Lock, Paperclip, Send, UserRound } from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type ChatMessage = {
    id: number;
    sender_type: string;
    sender_name: string;
    body: string;
    has_attachment: boolean;
    attachment_name: string | null;
    attachment_url: string | null;
    created_at: string | null;
};

type ChatThread = {
    key: string;
    thread_type: string;
    lab_order_id: number | null;
    patient_id: number | null;
    title: string;
    subtitle: string;
    messages_count: number;
    messages: ChatMessage[];
};

type MessagesProps = {
    clinicName: string;
    threads: ChatThread[];
};

export default function ReceptionSecureMessages({
    clinicName,
    threads,
}: MessagesProps) {
    const [filter, setFilter] = useState<'all' | 'lab_order' | 'patient'>(
        'all',
    );
    const [selectedKey, setSelectedKey] = useState<string>(
        threads[0]?.key ?? '',
    );

    const visibleThreads = useMemo(
        () =>
            threads.filter((t) =>
                filter === 'all' ? true : t.thread_type === filter,
            ),
        [threads, filter],
    );

    const activeThread =
        visibleThreads.find((t) => t.key === selectedKey) ??
        visibleThreads[0] ??
        null;

    const form = useForm<{
        thread_type: string;
        lab_order_id: number | null;
        patient_id: number | null;
        body: string;
        attachment: File | null;
    }>({
        thread_type: activeThread?.thread_type ?? 'lab_order',
        lab_order_id: activeThread?.lab_order_id ?? null,
        patient_id: activeThread?.patient_id ?? null,
        body: '',
        attachment: null,
    });

    const handleSend = (event: FormEvent) => {
        event.preventDefault();
        if (!activeThread || !form.data.body.trim()) {
            return;
        }
        form.transform((data) => ({
            ...data,
            thread_type: activeThread.thread_type,
            lab_order_id: activeThread.lab_order_id,
            patient_id: activeThread.patient_id,
        }));
        form.post('/messages', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset('body', 'attachment');
                toast.success('Messaggio cifrato GDPR inviato');
            },
        });
    };

    return (
        <>
            <Head title="Chat Interna GDPR — Studio, Lab & Pazienti" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                                Chat Cifrata GDPR
                            </h1>
                            <Badge className="gap-1 bg-primary/15 text-primary">
                                <Lock className="size-3" />
                                Crittografia Art. 9 · Zero WhatsApp Personali
                            </Badge>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinicName} · Conversazioni protette direttamente
                            sulle commesse protesiche con il laboratorio e con i
                            pazienti sul Portale.
                        </p>
                    </div>
                </div>

                {/* Notched Filter Tabs + Dark Master-Detail Chat Stage */}
                <section className="relative mt-2">
                    <div className="relative z-10 -mb-5 flex justify-center">
                        <div className="inline-flex items-center gap-1 rounded-full border border-border/70 bg-white/95 p-1.5 shadow-md dark:bg-card">
                            {(
                                [
                                    ['all', 'Tutte', threads.length],
                                    [
                                        'lab_order',
                                        'Studio ↔ Lab',
                                        threads.filter(
                                            (t) =>
                                                t.thread_type === 'lab_order',
                                        ).length,
                                    ],
                                    [
                                        'patient',
                                        'Studio ↔ Pazienti',
                                        threads.filter(
                                            (t) => t.thread_type === 'patient',
                                        ).length,
                                    ],
                                ] as const
                            ).map(([key, label, count]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setFilter(key)}
                                    className={cn(
                                        'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium transition',
                                        filter === key
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-foreground/75 hover:bg-muted',
                                    )}
                                >
                                    <span>{label}</span>
                                    <span
                                        className={cn(
                                            'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                                            filter === key
                                                ? 'bg-white text-primary'
                                                : 'bg-muted text-muted-foreground',
                                        )}
                                    >
                                        {count}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="quantum-stage-dark rounded-[28px] p-5 pt-10 text-slate-100 md:p-7 md:pt-11">
                        <div className="grid gap-6 lg:grid-cols-12">
                            {/* Left Threads List */}
                            <div className="flex max-h-[520px] flex-col gap-2 overflow-y-auto pr-1 lg:col-span-5">
                                {visibleThreads.map((t) => {
                                    const active = activeThread?.key === t.key;
                                    return (
                                        <button
                                            key={t.key}
                                            type="button"
                                            onClick={() =>
                                                setSelectedKey(t.key)
                                            }
                                            className={cn(
                                                'flex w-full items-center justify-between gap-3 rounded-full border px-4 py-2.5 text-left transition',
                                                active
                                                    ? 'border-teal-300/50 bg-[#568992]/85 text-white'
                                                    : 'border-white/10 bg-white/[0.04] text-slate-200 hover:bg-white/[0.08]',
                                            )}
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span
                                                    className={cn(
                                                        'flex size-9 shrink-0 items-center justify-center rounded-full',
                                                        active
                                                            ? 'bg-white text-[#122228]'
                                                            : 'bg-white/10 text-teal-200',
                                                    )}
                                                >
                                                    {t.thread_type ===
                                                    'lab_order' ? (
                                                        <FlaskConical className="size-4" />
                                                    ) : (
                                                        <UserRound className="size-4" />
                                                    )}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-semibold">
                                                        {t.title}
                                                    </p>
                                                    <p className="truncate text-[11px] opacity-80">
                                                        {t.subtitle}
                                                    </p>
                                                </div>
                                            </div>
                                            <span
                                                className={cn(
                                                    'shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                                    active
                                                        ? 'bg-white text-[#122228]'
                                                        : 'bg-white/10 text-teal-100',
                                                )}
                                            >
                                                {t.messages_count} msg
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>

                            {/* Right Frosted Glass Conversation Stream */}
                            <div className="lg:col-span-7">
                                <div className="quantum-stage-glass flex h-[520px] flex-col justify-between rounded-[24px] p-5">
                                    {activeThread ? (
                                        <>
                                            <div className="border-b border-white/15 pb-3">
                                                <h2 className="text-base font-semibold text-white">
                                                    {activeThread.title}
                                                </h2>
                                                <p className="text-xs text-teal-100/80">
                                                    {activeThread.subtitle}
                                                </p>
                                            </div>

                                            <div className="flex-1 space-y-2.5 overflow-y-auto py-4 pr-1">
                                                {activeThread.messages
                                                    .length === 0 ? (
                                                    <p className="py-12 text-center text-xs text-teal-100/75">
                                                        Nessun messaggio in
                                                        questa conversazione.
                                                        Scrivi qui sotto per
                                                        inviare note o foto
                                                        colore in modo cifrato.
                                                    </p>
                                                ) : (
                                                    activeThread.messages.map(
                                                        (m) => {
                                                            const mine =
                                                                m.sender_type ===
                                                                'staff';
                                                            return (
                                                                <div
                                                                    key={m.id}
                                                                    className={cn(
                                                                        'flex flex-col gap-1',
                                                                        mine
                                                                            ? 'items-end'
                                                                            : 'items-start',
                                                                    )}
                                                                >
                                                                    <div
                                                                        className={cn(
                                                                            'max-w-[82%] rounded-2xl px-4 py-2.5 text-xs',
                                                                            mine
                                                                                ? 'bg-primary text-primary-foreground'
                                                                                : 'bg-black/30 text-white',
                                                                        )}
                                                                    >
                                                                        <p className="mb-1 text-[10px] font-semibold opacity-80">
                                                                            {
                                                                                m.sender_name
                                                                            }{' '}
                                                                            ·{' '}
                                                                            {
                                                                                m.created_at
                                                                            }
                                                                        </p>
                                                                        <p className="leading-relaxed">
                                                                            {
                                                                                m.body
                                                                            }
                                                                        </p>
                                                                        {m.attachment_url && (
                                                                            <a
                                                                                href={
                                                                                    m.attachment_url
                                                                                }
                                                                                target="_blank"
                                                                                rel="noreferrer"
                                                                                className="mt-2 inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-medium underline"
                                                                            >
                                                                                <Paperclip className="size-3" />
                                                                                {m.attachment_name ??
                                                                                    'Allegato'}
                                                                            </a>
                                                                        )}
                                                                    </div>
                                                                </div>
                                                            );
                                                        },
                                                    )
                                                )}
                                            </div>

                                            <form
                                                onSubmit={handleSend}
                                                className="flex items-center gap-2 border-t border-white/15 pt-3"
                                            >
                                                <label className="inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                                                    <Paperclip className="size-4" />
                                                    <input
                                                        type="file"
                                                        className="hidden"
                                                        onChange={(e) =>
                                                            form.setData(
                                                                'attachment',
                                                                e.target
                                                                    .files?.[0] ??
                                                                    null,
                                                            )
                                                        }
                                                    />
                                                </label>
                                                <Input
                                                    value={form.data.body}
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'body',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Scrivi un messaggio cifrato GDPR..."
                                                    className="h-9 flex-1 border-white/20 bg-black/20 text-xs text-white placeholder:text-teal-100/60"
                                                />
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    disabled={form.processing}
                                                    className="h-9 gap-1.5 px-4"
                                                >
                                                    <Send className="size-3.5" />
                                                    Invia
                                                </Button>
                                            </form>
                                        </>
                                    ) : (
                                        <p className="py-12 text-center text-xs text-teal-100/75">
                                            Seleziona una conversazione a
                                            sinistra.
                                        </p>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

ReceptionSecureMessages.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Chat Cifrata GDPR', href: '/messages' },
    ],
};
