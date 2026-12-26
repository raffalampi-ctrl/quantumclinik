import { router } from '@inertiajs/react';
import {
    CheckCircle2,
    CreditCard,
    FileSignature,
    Lock,
    Pill,
    Printer,
    Send,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SignaturePad } from '@/components/signature-pad';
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
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export type PortalConsent = {
    id: number;
    title: string;
    body_text: string;
    status: string;
    signed_at: string | null;
};

export type PortalPrescription = {
    id: number;
    title: string;
    doctor_name: string;
    medications: { drug: string; dosage: string; duration: string }[];
    post_op_instructions: string | null;
    issued_at: string;
};

export type PortalInstallmentPlan = {
    id: number;
    title: string;
    total_cents: number;
    status: string;
    installments: {
        id: number;
        number: number;
        amount_cents: number;
        due_date: string;
        status: string;
    }[];
};

export type PortalSecureMessage = {
    id: number;
    sender_type: string;
    sender_name: string;
    body: string;
    created_at: string | null;
};

type Props = {
    digitalConsents: PortalConsent[];
    prescriptions: PortalPrescription[];
    installmentPlans: PortalInstallmentPlan[];
    secureMessages?: PortalSecureMessage[];
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export function PatientPortalExtras({
    digitalConsents,
    prescriptions,
    installmentPlans,
    secureMessages = [],
}: Props) {
    const [signing, setSigning] = useState<PortalConsent | null>(null);
    const [signatureData, setSignatureData] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [chatText, setChatText] = useState('');
    const [sendingChat, setSendingChat] = useState(false);

    const sendChatMessage = (event: FormEvent) => {
        event.preventDefault();
        if (!chatText.trim()) {
            return;
        }
        setSendingChat(true);
        router.post(
            '/portale/messages',
            { body: chatText },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setChatText('');
                    toast.success('Messaggio cifrato inviato allo studio');
                },
                onFinish: () => setSendingChat(false),
            },
        );
    };

    const submitSignature = () => {
        if (!signing || !signatureData) {
            toast.error('Apponi la tua firma nel riquadro prima di confermare');
            return;
        }
        setSubmitting(true);
        router.post(
            `/portale/consents/${signing.id}/sign`,
            { signature_data: signatureData },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Consenso firmato digitalmente!');
                    setSigning(null);
                    setSignatureData('');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const payInstallment = (id: number, number: number) => {
        router.post(
            `/portale/installments/${id}/pay`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(`Rata #${number} pagata online con successo`),
            },
        );
    };

    if (
        digitalConsents.length === 0 &&
        prescriptions.length === 0 &&
        installmentPlans.length === 0
    ) {
        return null;
    }

    return (
        <>
            <div className="grid gap-5 lg:grid-cols-3">
                {/* Consensi Informati & Firma Online */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <FileSignature className="size-4 text-primary" />
                            Consensi & Preventivi
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Firma comodamente dal telefono prima della visita.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {digitalConsents.length === 0 ? (
                            <p className="text-xs text-muted-foreground">
                                Nessun consenso presente.
                            </p>
                        ) : (
                            digitalConsents.map((c) => (
                                <div
                                    key={c.id}
                                    className="flex flex-col gap-2 rounded-2xl border border-border/70 bg-background/60 p-3 text-xs"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <p className="font-semibold">
                                            {c.title}
                                        </p>
                                        <Badge
                                            variant={
                                                c.status === 'signed'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {c.status === 'signed'
                                                ? 'Firmato'
                                                : 'Da firmare'}
                                        </Badge>
                                    </div>
                                    {c.status !== 'signed' ? (
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => {
                                                setSigning(c);
                                                setSignatureData('');
                                            }}
                                            className="h-7 w-fit text-[11px]"
                                        >
                                            <FileSignature className="size-3" />
                                            Firma ora
                                        </Button>
                                    ) : (
                                        <span className="inline-flex items-center gap-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                            <CheckCircle2 className="size-3" />
                                            Firmato il {c.signed_at}
                                        </span>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Ricette & Istruzioni Post-Intervento */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Pill className="size-4 text-primary" />
                            Ricette & Post-Intervento
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Terapie e istruzioni del tuo odontoiatra sempre a
                            portata di mano.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {prescriptions.length === 0 ? (
                            <p className="text-xs text-muted-foreground">
                                Nessuna ricetta emessa.
                            </p>
                        ) : (
                            prescriptions.map((rx) => (
                                <div
                                    key={rx.id}
                                    className="space-y-2 rounded-2xl border border-border/70 bg-background/60 p-3 text-xs"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-semibold">
                                                {rx.title}
                                            </p>
                                            <p className="text-[11px] text-muted-foreground">
                                                Dott. {rx.doctor_name} ·{' '}
                                                {rx.issued_at}
                                            </p>
                                        </div>
                                        <a
                                            href={`/portale/prescriptions/${rx.id}/print`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex items-center gap-1 rounded-full border border-border px-2.5 py-1 text-[11px] font-medium hover:bg-accent"
                                        >
                                            <Printer className="size-3" />
                                            Apri
                                        </a>
                                    </div>
                                    {rx.post_op_instructions && (
                                        <p className="line-clamp-2 text-[11px] text-muted-foreground">
                                            {rx.post_op_instructions}
                                        </p>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Rateizzazioni Piani di Cura */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CreditCard className="size-4 text-primary" />
                            Le Mie Rateizzazioni
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Scadenzario rate e pagamento online tracciabile 730.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {installmentPlans.length === 0 ? (
                            <p className="text-xs text-muted-foreground">
                                Nessun piano rateale attivo.
                            </p>
                        ) : (
                            installmentPlans.map((plan) => (
                                <div
                                    key={plan.id}
                                    className="space-y-2 rounded-2xl border border-border/70 bg-background/60 p-3 text-xs"
                                >
                                    <p className="font-semibold">
                                        {plan.title} (
                                        {formatEur(plan.total_cents)})
                                    </p>
                                    <div className="space-y-1.5">
                                        {plan.installments
                                            .slice(0, 4)
                                            .map((inst) => (
                                                <div
                                                    key={inst.id}
                                                    className="flex items-center justify-between gap-2 rounded-full bg-muted/60 px-3 py-1"
                                                >
                                                    <span>
                                                        #{inst.number} ·{' '}
                                                        {inst.due_date}
                                                    </span>
                                                    <div className="flex items-center gap-1.5">
                                                        <span className="font-semibold">
                                                            {formatEur(
                                                                inst.amount_cents,
                                                            )}
                                                        </span>
                                                        {inst.status ===
                                                        'paid' ? (
                                                            <Badge className="text-[10px]">
                                                                Pagata
                                                            </Badge>
                                                        ) : (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                onClick={() =>
                                                                    payInstallment(
                                                                        inst.id,
                                                                        inst.number,
                                                                    )
                                                                }
                                                                className="h-6 px-2.5 text-[10px]"
                                                            >
                                                                Paga
                                                            </Button>
                                                        )}
                                                    </div>
                                                </div>
                                            ))}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Chat Diretta Cifrata GDPR con lo Studio */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Lock className="size-4 text-primary" />
                        Chat Cifrata GDPR con il Tuo Studio
                    </CardTitle>
                    <CardDescription className="text-xs">
                        Scrivi in sicurezza allo studio per domande post-visita
                        o chiarimenti sul piano di cura.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="max-h-52 space-y-2 overflow-y-auto rounded-2xl border border-border/60 bg-muted/35 p-3">
                        {secureMessages.length === 0 ? (
                            <p className="py-4 text-center text-xs text-muted-foreground">
                                Nessun messaggio ancora. Scrivi qui sotto per
                                contattare lo studio.
                            </p>
                        ) : (
                            secureMessages.map((m) => (
                                <div
                                    key={m.id}
                                    className={`flex flex-col ${
                                        m.sender_type === 'patient'
                                            ? 'items-end'
                                            : 'items-start'
                                    }`}
                                >
                                    <div
                                        className={`max-w-[85%] rounded-2xl px-3.5 py-2 text-xs ${
                                            m.sender_type === 'patient'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'border border-border bg-card text-foreground'
                                        }`}
                                    >
                                        <p className="text-[10px] font-semibold opacity-75">
                                            {m.sender_name} · {m.created_at}
                                        </p>
                                        <p className="mt-0.5">{m.body}</p>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                    <form
                        onSubmit={sendChatMessage}
                        className="flex items-center gap-2"
                    >
                        <Input
                            value={chatText}
                            onChange={(e) => setChatText(e.target.value)}
                            placeholder="Scrivi un messaggio allo studio..."
                            className="h-9 flex-1 text-xs"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            disabled={sendingChat}
                            className="h-9 gap-1.5 px-4"
                        >
                            <Send className="size-3.5" />
                            Invia
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Dialog
                open={signing !== null}
                onOpenChange={(open) => !open && setSigning(null)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{signing?.title}</DialogTitle>
                    </DialogHeader>
                    <div className="max-h-40 overflow-y-auto rounded-2xl border border-border/60 bg-muted/40 p-3 text-xs leading-relaxed">
                        {signing?.body_text}
                    </div>
                    <SignaturePad onChange={setSignatureData} />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setSigning(null)}
                        >
                            Annulla
                        </Button>
                        <Button
                            type="button"
                            disabled={submitting}
                            onClick={submitSignature}
                        >
                            Conferma & Firma
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
