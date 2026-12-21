import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Camera,
    FolderHeart,
    IdCard,
    Phone,
    Search,
    ShieldCheck,
    UserPlus,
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type PatientRow = {
    id: number;
    full_name: string;
    photo_url: string | null;
    has_id_document: boolean;
    birth_date: string | null;
    fiscal_code: string | null;
    phone: string | null;
    email: string | null;
    preferred_doctor_name: string | null;
    privacy_accepted: boolean;
    no_show_count: number;
    appointments_count: number;
    treatment_plans_count: number;
    alerts: { id: number; severity: string; category: string; label: string }[];
};

type PatientsIndexProps = {
    patients: PatientRow[];
    doctors: { id: number; name: string }[];
    search: string;
};

export default function PatientsIndex({
    patients,
    doctors,
    search,
}: PatientsIndexProps) {
    const [query, setQuery] = useState(search);
    const [createOpen, setCreateOpen] = useState(false);

    const form = useForm<{
        first_name: string;
        last_name: string;
        birth_date: string;
        fiscal_code: string;
        phone: string;
        email: string;
        preferred_doctor_id: string;
        billing_sdi_pec: string;
        photo: File | null;
        id_document: File | null;
    }>({
        first_name: '',
        last_name: '',
        birth_date: '',
        fiscal_code: '',
        phone: '',
        email: '',
        preferred_doctor_id: doctors[0] ? String(doctors[0].id) : '',
        billing_sdi_pec: '',
        photo: null,
        id_document: null,
    });

    const handleSearch = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/patients',
            { q: query },
            { preserveState: true, preserveScroll: true },
        );
    };

    const submitPatient = (event: FormEvent) => {
        event.preventDefault();
        form.post('/patients', {
            forceFormData: true,
            onSuccess: () => {
                setCreateOpen(false);
                form.reset();
                toast.success('Cartella paziente creata');
            },
        });
    };

    return (
        <>
            <Head title="Pazienti & Cartelle Cliniche" />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Pazienti e Cartelle Cliniche
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ogni apertura di cartella viene registrata nel log
                            immutabile GDPR Art. 9.
                        </p>
                    </div>

                    <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                        <DialogTrigger asChild>
                            <Button className="bg-teal-600 text-white hover:bg-teal-700">
                                <UserPlus className="mr-2 size-4" />
                                Nuovo Paziente
                            </Button>
                        </DialogTrigger>
                        <DialogContent className="sm:max-w-lg">
                            <DialogHeader>
                                <DialogTitle>
                                    Nuova Anagrafica Paziente
                                </DialogTitle>
                                <DialogDescription>
                                    Anagrafica pronta anche per futura
                                    fatturazione e Sistema Tessera Sanitaria.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                onSubmit={submitPatient}
                                className="space-y-3"
                            >
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label>Nome *</Label>
                                        <Input
                                            value={form.data.first_name}
                                            onChange={(e) =>
                                                form.setData(
                                                    'first_name',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label>Cognome *</Label>
                                        <Input
                                            value={form.data.last_name}
                                            onChange={(e) =>
                                                form.setData(
                                                    'last_name',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label>Data di nascita</Label>
                                        <Input
                                            type="date"
                                            value={form.data.birth_date}
                                            onChange={(e) =>
                                                form.setData(
                                                    'birth_date',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label>Codice Fiscale</Label>
                                        <Input
                                            value={form.data.fiscal_code}
                                            onChange={(e) =>
                                                form.setData(
                                                    'fiscal_code',
                                                    e.target.value.toUpperCase(),
                                                )
                                            }
                                            placeholder="RSSMRA85M01F205X"
                                        />
                                    </div>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label>Telefono</Label>
                                        <Input
                                            value={form.data.phone}
                                            onChange={(e) =>
                                                form.setData(
                                                    'phone',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="+39 340..."
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label>Email</Label>
                                        <Input
                                            type="email"
                                            value={form.data.email}
                                            onChange={(e) =>
                                                form.setData(
                                                    'email',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label>Dottore di riferimento</Label>
                                        <select
                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                            value={
                                                form.data.preferred_doctor_id
                                            }
                                            onChange={(e) =>
                                                form.setData(
                                                    'preferred_doctor_id',
                                                    e.target.value,
                                                )
                                            }
                                        >
                                            <option value="">Nessuno</option>
                                            {doctors.map((d) => (
                                                <option key={d.id} value={d.id}>
                                                    {d.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="grid gap-1">
                                        <Label>SDI / PEC (opzionale)</Label>
                                        <Input
                                            value={form.data.billing_sdi_pec}
                                            onChange={(e) =>
                                                form.setData(
                                                    'billing_sdi_pec',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-3 rounded-xl border border-border/80 bg-muted/25 p-3 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label className="flex items-center gap-1.5 text-xs">
                                            <Camera className="size-3.5 text-teal-600" />
                                            Foto Volto Paziente
                                        </Label>
                                        <Input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            className="h-9 text-xs"
                                            onChange={(e) =>
                                                form.setData(
                                                    'photo',
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                        <span className="text-[10px] text-muted-foreground">
                                            Aiuta il dottore a riconoscere
                                            subito il paziente.
                                        </span>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label className="flex items-center gap-1.5 text-xs">
                                            <IdCard className="size-3.5 text-sky-600" />
                                            Documento di Riconoscimento
                                        </Label>
                                        <Input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp,application/pdf"
                                            className="h-9 text-xs"
                                            onChange={(e) =>
                                                form.setData(
                                                    'id_document',
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                        <span className="text-[10px] text-muted-foreground">
                                            CI / Patente (archivio privato
                                            GDPR).
                                        </span>
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Crea e Apri Cartella Clinica
                                </Button>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                <form
                    onSubmit={handleSearch}
                    className="flex max-w-md items-center gap-2"
                >
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            className="pl-9"
                            placeholder="Cerca per nome, telefono o codice fiscale..."
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                    <Button type="submit" variant="outline">
                        Cerca
                    </Button>
                </form>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            Elenco Pazienti ({patients.length})
                        </CardTitle>
                        <CardDescription>
                            Gli alert clinici critici sono evidenziati in rosso
                            già in elenco.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="divide-y divide-border">
                            {patients.map((patient) => (
                                <div
                                    key={patient.id}
                                    className="flex flex-col justify-between gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center"
                                >
                                    <div className="flex items-start gap-3">
                                        {patient.photo_url ? (
                                            <img
                                                src={patient.photo_url}
                                                alt={patient.full_name}
                                                className="size-11 shrink-0 rounded-xl border border-border object-cover shadow-xs"
                                            />
                                        ) : (
                                            <div className="flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-teal-500/10 text-xs font-bold text-teal-700 dark:text-teal-300">
                                                {patient.full_name
                                                    .split(' ')
                                                    .map((p) => p[0])
                                                    .slice(0, 2)
                                                    .join('')
                                                    .toUpperCase()}
                                            </div>
                                        )}
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Link
                                                    href={`/patients/${patient.id}`}
                                                    className="text-base font-semibold hover:text-teal-600 hover:underline"
                                                >
                                                    {patient.full_name}
                                                </Link>
                                                {patient.has_id_document && (
                                                    <Badge
                                                        variant="outline"
                                                        className="gap-1 border-sky-500/40 text-[10px] text-sky-700 dark:text-sky-300"
                                                    >
                                                        <IdCard className="size-3" />
                                                        Documento ID
                                                    </Badge>
                                                )}
                                                {patient.privacy_accepted && (
                                                    <Badge
                                                        variant="secondary"
                                                        className="gap-1 text-[10px]"
                                                    >
                                                        <ShieldCheck className="size-3 text-emerald-600" />
                                                        Privacy OK
                                                    </Badge>
                                                )}
                                                {patient.alerts.map((alert) => (
                                                    <Badge
                                                        key={alert.id}
                                                        variant="destructive"
                                                        className="gap-1 text-[10px]"
                                                    >
                                                        <AlertTriangle className="size-3" />
                                                        {alert.label}
                                                    </Badge>
                                                ))}
                                            </div>
                                            <div className="flex flex-wrap gap-3 text-xs text-muted-foreground">
                                                {patient.phone && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <Phone className="size-3" />
                                                        {patient.phone}
                                                    </span>
                                                )}
                                                {patient.fiscal_code && (
                                                    <span className="font-mono">
                                                        {patient.fiscal_code}
                                                    </span>
                                                )}
                                                {patient.preferred_doctor_name && (
                                                    <span>
                                                        Ref:{' '}
                                                        {
                                                            patient.preferred_doctor_name
                                                        }
                                                    </span>
                                                )}
                                                <span>
                                                    {patient.appointments_count}{' '}
                                                    visite ·{' '}
                                                    {
                                                        patient.treatment_plans_count
                                                    }{' '}
                                                    piani
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/patients/${patient.id}`}>
                                            <FolderHeart className="mr-1.5 size-4 text-teal-600" />
                                            Apri Cartella
                                        </Link>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Pazienti & Cartelle', href: '/patients' },
    ],
};
