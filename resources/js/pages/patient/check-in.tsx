import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, ShieldCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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

type CheckInProps = {
    clinic: {
        name: string;
        city: string | null;
        phone_landline: string | null;
        logo_url: string | null;
    };
    patient: {
        first_name: string;
        full_name: string;
    };
    submitUrl: string;
    completed: boolean;
};

export default function PreVisitCheckIn({
    clinic,
    patient,
    submitUrl,
    completed,
}: CheckInProps) {
    const form = useForm({
        allergies: '',
        medications: '',
        anticoagulants: false,
        bisphosphonates: false,
        diabetes: false,
        hypertension: false,
        pregnancy: false,
        smoker: false,
        notes: '',
        signature_name: patient.full_name,
        privacy_accepted: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl);
    };

    return (
        <div className="min-h-svh bg-slate-50 px-4 py-8 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={`Check-in Pre-Visita · ${clinic.name}`} />
            <div className="mx-auto max-w-lg space-y-5">
                <div className="text-center">
                    {clinic.logo_url ? (
                        <img
                            src={clinic.logo_url}
                            alt={clinic.name}
                            className="mx-auto h-14 max-w-[180px] rounded-2xl border border-border bg-white object-contain p-1.5 shadow-sm"
                        />
                    ) : (
                        <div className="mx-auto flex size-11 items-center justify-center rounded-2xl bg-teal-600 text-sm font-bold text-white shadow-sm">
                            QC
                        </div>
                    )}
                    <h1 className="mt-3 text-xl font-bold">{clinic.name}</h1>
                    <p className="text-xs text-muted-foreground">
                        Check-in Zero Carta · Anamnesi &amp; Consenso Privacy
                        GDPR
                    </p>
                </div>

                {completed ? (
                    <Card>
                        <CardContent className="space-y-3 py-8 text-center">
                            <CheckCircle2 className="mx-auto size-12 text-emerald-600" />
                            <h2 className="text-lg font-semibold">
                                Grazie {patient.first_name}, check-in
                                completato!
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                La tua anamnesi e il consenso privacy sono già
                                stati trasmessi in modo cifrato al tuo dottore.
                                Ti aspettiamo in studio.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Ciao {patient.first_name}, compila i dati prima
                                della visita
                            </CardTitle>
                            <CardDescription className="text-xs">
                                Richiede meno di 2 minuti e permette al medico
                                di conoscere subito allergie e farmaci.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="allergies">
                                        Allergie note (farmaci, anestetici,
                                        lattice, nichel...)
                                    </Label>
                                    <Input
                                        id="allergies"
                                        placeholder="Es. Penicillina (lascia vuoto se nessuna)"
                                        value={form.data.allergies}
                                        onChange={(e) =>
                                            form.setData(
                                                'allergies',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="medications">
                                        Farmaci assunti abitualmente
                                    </Label>
                                    <Input
                                        id="medications"
                                        placeholder="Es. Cardioaspirina, Eutirox..."
                                        value={form.data.medications}
                                        onChange={(e) =>
                                            form.setData(
                                                'medications',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="space-y-2 rounded-xl border border-border p-3 text-sm">
                                    <p className="text-xs font-semibold text-muted-foreground uppercase">
                                        Condizioni cliniche rilevanti
                                    </p>
                                    {(
                                        [
                                            [
                                                'anticoagulants',
                                                'Assumo anticoagulanti / antiaggreganti',
                                            ],
                                            [
                                                'bisphosphonates',
                                                'Assumo o ho assunto bifosfonati',
                                            ],
                                            ['diabetes', 'Diabete'],
                                            [
                                                'hypertension',
                                                'Ipertensione / cardiopatie',
                                            ],
                                            [
                                                'pregnancy',
                                                'Stato di gravidanza in corso',
                                            ],
                                            ['smoker', 'Fumatore'],
                                        ] as const
                                    ).map(([field, label]) => (
                                        <label
                                            key={field}
                                            className="flex cursor-pointer items-center gap-2.5 text-xs"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={form.data[field]}
                                                onChange={(e) =>
                                                    form.setData(
                                                        field,
                                                        e.target.checked,
                                                    )
                                                }
                                            />
                                            {label}
                                        </label>
                                    ))}
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="notes">
                                        Note o sintomi da segnalare al dottore
                                    </Label>
                                    <Input
                                        id="notes"
                                        value={form.data.notes}
                                        onChange={(e) =>
                                            form.setData(
                                                'notes',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Es. Sensibilità al freddo, dolore alla masticazione..."
                                    />
                                </div>

                                <div className="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 dark:border-emerald-900 dark:bg-emerald-950/20">
                                    <div className="flex items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                        <ShieldCheck className="size-4" />
                                        Consenso Trattamento Dati Sanitari (GDPR
                                        Art. 9)
                                    </div>
                                    <label className="flex cursor-pointer items-start gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            className="mt-0.5"
                                            checked={form.data.privacy_accepted}
                                            onChange={(e) =>
                                                form.setData(
                                                    'privacy_accepted',
                                                    e.target.checked,
                                                )
                                            }
                                            required
                                        />
                                        <span>
                                            Dichiaro la veridicità dei dati
                                            clinici inseriti e presto il
                                            consenso al trattamento dei dati
                                            sanitari da parte di {clinic.name}.
                                        </span>
                                    </label>
                                    <InputError
                                        message={form.errors.privacy_accepted}
                                    />

                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor="signature_name"
                                            className="text-xs"
                                        >
                                            Firma (Nome e Cognome per esteso) *
                                        </Label>
                                        <Input
                                            id="signature_name"
                                            value={form.data.signature_name}
                                            onChange={(e) =>
                                                form.setData(
                                                    'signature_name',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.signature_name}
                                        />
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Invia Anamnesi e Completa Check-in
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}
