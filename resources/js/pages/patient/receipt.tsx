import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';

type ReceiptProps = {
    clinic: {
        name: string;
        organization_name: string;
        vat_number: string | null;
        address: string | null;
        city: string | null;
        postal_code: string | null;
        logo_url: string | null;
    };
    patient: {
        full_name: string;
        fiscal_code: string | null;
        address: string | null;
        sts_opposition: boolean;
    };
    payment: {
        id: number;
        receipt_reference: string;
        amount_cents: number;
        method_label: string;
        is_traceable: boolean;
        sts_status: string;
        reconciliation_status: string;
        paid_at: string;
        notes: string | null;
    };
};

export default function PatientReceipt({
    clinic,
    patient,
    payment,
}: ReceiptProps) {
    return (
        <div className="min-h-svh bg-slate-100 p-4 text-slate-900 sm:p-8 print:bg-white print:p-0">
            <Head title={`Ricevuta Sanitaria ${payment.receipt_reference}`} />

            <div className="mx-auto mb-4 flex max-w-2xl items-center justify-between print:hidden">
                <Button
                    asChild
                    size="sm"
                    variant="outline"
                    className="border-slate-300 bg-white text-slate-800 hover:bg-slate-50 hover:text-slate-900"
                >
                    <Link href="/portale">
                        <ArrowLeft className="mr-1.5 size-4" />
                        Torna all&apos;Area Paziente
                    </Link>
                </Button>
                <Button
                    size="sm"
                    className="bg-teal-600 text-white hover:bg-teal-700"
                    onClick={() => window.print()}
                >
                    <Printer className="mr-1.5 size-4" />
                    Stampa / Salva PDF
                </Button>
            </div>

            <article className="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm print:rounded-none print:border-0 print:shadow-none">
                <div className="flex items-start justify-between border-b border-slate-200 pb-6">
                    <div className="flex items-center gap-3">
                        {clinic.logo_url && (
                            <img
                                src={clinic.logo_url}
                                alt={clinic.name}
                                className="h-12 max-w-[140px] object-contain"
                            />
                        )}
                        <div>
                            <h1 className="text-lg font-bold">{clinic.name}</h1>
                            <p className="text-xs text-slate-600">
                                {clinic.organization_name}
                            </p>
                            {clinic.vat_number && (
                                <p className="text-xs text-slate-500">
                                    P.IVA: {clinic.vat_number}
                                </p>
                            )}
                            {clinic.address && (
                                <p className="text-xs text-slate-500">
                                    {clinic.address}
                                    {clinic.postal_code
                                        ? `, ${clinic.postal_code}`
                                        : ''}
                                    {clinic.city ? ` ${clinic.city}` : ''}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="text-right">
                        <p className="text-xs font-semibold tracking-wider text-teal-700 uppercase">
                            Ricevuta Sanitaria B2C
                        </p>
                        <p className="mt-1 font-mono text-base font-bold">
                            {payment.receipt_reference}
                        </p>
                        <p className="text-xs text-slate-500">
                            Data: {payment.paid_at}
                        </p>
                    </div>
                </div>

                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                    <div className="rounded-xl bg-slate-50 p-4 text-xs">
                        <p className="font-semibold text-slate-500 uppercase">
                            Intestato a (Paziente)
                        </p>
                        <p className="mt-1 text-sm font-bold">
                            {patient.full_name}
                        </p>
                        {patient.fiscal_code && (
                            <p className="mt-0.5 font-mono">
                                CF: {patient.fiscal_code}
                            </p>
                        )}
                        {patient.address && (
                            <p className="mt-0.5 text-slate-600">
                                {patient.address}
                            </p>
                        )}
                    </div>

                    <div className="rounded-xl bg-slate-50 p-4 text-xs">
                        <p className="font-semibold text-slate-500 uppercase">
                            Modalità e Tracciabilità
                        </p>
                        <p className="mt-1 text-sm font-bold">
                            {payment.method_label}
                        </p>
                        <p className="mt-0.5 font-medium text-emerald-700">
                            {payment.is_traceable
                                ? 'Pagamento tracciabile — Detraibile 19% IRPEF'
                                : 'Pagamento non tracciabile (Contanti)'}
                        </p>
                        <p className="mt-0.5 text-slate-600">
                            Sistema TS:{' '}
                            {patient.sts_opposition
                                ? 'Opposizione paziente registrata'
                                : 'Invio annuale 730 precompilato'}
                        </p>
                    </div>
                </div>

                <div className="mt-6 overflow-hidden rounded-xl border border-slate-200">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    Descrizione prestazione sanitaria
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Importo (Esente IVA Art. 10 n. 18 DPR
                                    633/72)
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr className="border-t border-slate-200">
                                <td className="px-4 py-4">
                                    {payment.notes ||
                                        'Prestazioni odontoiatriche come da piano di cura'}
                                </td>
                                <td className="px-4 py-4 text-right font-bold">
                                    €{(payment.amount_cents / 100).toFixed(2)}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer className="mt-8 border-t border-slate-200 pt-4 text-[11px] leading-relaxed text-slate-500">
                    <p>
                        <strong>Nota normativa Italia:</strong> Documento emesso
                        in formato cartaceo/PDF e{' '}
                        <strong>
                            non transitato tramite Sistema di Interscambio (SdI)
                        </strong>{' '}
                        in ottemperanza al divieto permanente di fatturazione
                        elettronica per le prestazioni sanitarie rese verso
                        persone fisiche (tutela dati sanitari GDPR Art. 9).
                    </p>
                </footer>
            </article>
        </div>
    );
}
