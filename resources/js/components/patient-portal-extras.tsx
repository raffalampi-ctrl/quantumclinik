import { router } from '@inertiajs/react';
import {
    CheckCircle2,
    CreditCard,
    FileSignature,
    Pill,
    Printer,
} from 'lucide-react';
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

type Props = {
    digitalConsents: PortalConsent[];
    prescriptions: PortalPrescription[];
    installmentPlans: PortalInstallmentPlan[];
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export function PatientPortalExtras({
    digitalConsents,
    prescriptions,
    installmentPlans,
}: Props) {
    const [signing, setSigning] = useState<PortalConsent | null>(null);
    const [signatureData, setSignatureData] = useState('');
    const [submitting, setSubmitting] = useState(false);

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
