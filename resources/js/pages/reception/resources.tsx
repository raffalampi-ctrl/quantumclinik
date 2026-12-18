import { Head, router, useForm } from '@inertiajs/react';
import {
    Armchair,
    ImagePlus,
    Plus,
    SlidersHorizontal,
    Stethoscope,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect } from 'react';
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
import { dashboard } from '@/routes';

type ChairRow = {
    id: number;
    name: string;
    category: string;
    color_hex: string;
    is_active: boolean;
};

type ServiceRow = {
    id: number;
    name: string;
    code: string | null;
    duration_minutes: number;
    buffer_minutes: number;
    default_price_cents: number;
    is_emergency_eligible: boolean;
    color_hex: string;
    doctor_names: string[];
    chair_names: string[];
};

type DoctorRow = {
    id: number;
    name: string;
    role_label: string;
};

type ModuleCatalogItem = {
    key: string;
    label: string;
    description: string;
};

type ResourcesProps = {
    clinicBranding: {
        id: number;
        name: string;
        logo_url: string | null;
        facility_type: string;
        enabled_modules: Record<string, boolean>;
    };
    facilityTypes: Record<string, string>;
    moduleCatalog: ModuleCatalogItem[];
    chairs: ChairRow[];
    services: ServiceRow[];
    doctors: DoctorRow[];
    schedulesCount: number;
};

export default function ClinicResources({
    clinicBranding,
    facilityTypes,
    moduleCatalog,
    chairs,
    services,
    doctors,
    schedulesCount,
}: ResourcesProps) {
    const modulesForm = useForm<{
        facility_type: string;
        enabled_modules: Record<string, boolean>;
    }>({
        facility_type: clinicBranding.facility_type,
        enabled_modules: { ...clinicBranding.enabled_modules },
    });

    useEffect(() => {
        modulesForm.setData({
            facility_type: clinicBranding.facility_type,
            enabled_modules: { ...clinicBranding.enabled_modules },
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [clinicBranding.id]);

    const toggleModule = (key: string) => {
        modulesForm.setData('enabled_modules', {
            ...modulesForm.data.enabled_modules,
            [key]: !modulesForm.data.enabled_modules[key],
        });
    };

    const applyPreset = (
        facilityType: string,
        presetModules: Record<string, boolean>,
    ) => {
        modulesForm.setData({
            facility_type: facilityType,
            enabled_modules: presetModules,
        });
    };

    const submitModules = (event: FormEvent) => {
        event.preventDefault();
        modulesForm.post('/clinic-resources/modules', {
            preserveScroll: true,
            onSuccess: () =>
                toast.success('Moduli e profilo istituto salvati!'),
        });
    };

    const chairsEnabled = modulesForm.data.enabled_modules.chairs !== false;
    const logoForm = useForm<{ logo: File | null }>({
        logo: null,
    });

    const submitLogo = (event: FormEvent) => {
        event.preventDefault();
        logoForm.post('/clinic-resources/logo', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                logoForm.reset();
                toast.success('Logo della clinica aggiornato');
            },
        });
    };

    const removeLogo = () => {
        router.delete('/clinic-resources/logo', {
            preserveScroll: true,
            onSuccess: () => toast.success('Logo della clinica rimosso'),
        });
    };
    const chairForm = useForm({
        name: '',
        category: 'standard',
        color_hex: '#0d9488',
    });

    const serviceForm = useForm({
        name: '',
        code: '',
        duration_minutes: '30',
        buffer_minutes: '0',
        default_price_eur: '80',
        is_emergency_eligible: false,
        color_hex: '#0284c7',
        doctor_ids: doctors.map((d) => d.id),
        chair_ids: chairs.map((c) => c.id),
    });

    const submitChair = (event: FormEvent) => {
        event.preventDefault();
        chairForm.post('/clinic-resources/chairs', {
            preserveScroll: true,
            onSuccess: () => {
                chairForm.reset('name');
                toast.success('Poltrona aggiunta alla sede');
            },
        });
    };

    const submitService = (event: FormEvent) => {
        event.preventDefault();
        serviceForm.post('/clinic-resources/services', {
            preserveScroll: true,
            onSuccess: () => {
                serviceForm.reset('name', 'code');
                toast.success('Prestazione aggiunta al tariffario');
            },
        });
    };

    const toggleSelection = (field: 'doctor_ids' | 'chair_ids', id: number) => {
        const current = serviceForm.data[field];
        const updated = current.includes(id)
            ? current.filter((item) => item !== id)
            : [...current, id];
        serviceForm.setData(field, updated);
    };

    return (
        <>
            <Head title="Poltrone & Prestazioni" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Identità Sede, Poltrone e Prestazioni
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Personalizza il logo della clinica e configura i riuniti
                        e le regole cliniche usate da Segreteria e Assistente
                        Vocale AI ({schedulesCount} turni settimanali attivi).
                    </p>
                </div>

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ImagePlus className="size-5 text-teal-600" />
                            Logo Personalizzato della Clinica
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Mostrato nella sidebar, nell&apos;App Dottore PWA e
                            nel Portale Check-in Pre-Visita inviato ai pazienti.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-4">
                            {clinicBranding.logo_url ? (
                                <img
                                    src={clinicBranding.logo_url}
                                    alt={clinicBranding.name}
                                    className="h-16 max-w-[180px] rounded-xl border border-border bg-white object-contain p-1.5 shadow-xs"
                                />
                            ) : (
                                <div className="flex size-16 items-center justify-center rounded-xl border border-dashed border-border bg-muted/40 text-xs font-semibold text-muted-foreground">
                                    Nessun logo
                                </div>
                            )}
                            <div className="text-xs text-muted-foreground">
                                <p className="font-semibold text-foreground">
                                    {clinicBranding.name}
                                </p>
                                <p>
                                    Formati supportati: PNG, JPG, WEBP (max 4
                                    MB)
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <form
                                onSubmit={submitLogo}
                                className="flex flex-wrap items-center gap-2"
                            >
                                <Input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    className="h-9 max-w-[240px] text-xs"
                                    onChange={(e) =>
                                        logoForm.setData(
                                            'logo',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                    required
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={
                                        logoForm.processing ||
                                        logoForm.data.logo === null
                                    }
                                    className="bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Carica Logo
                                </Button>
                            </form>
                            {clinicBranding.logo_url && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={removeLogo}
                                >
                                    <Trash2 className="mr-1 size-3.5 text-destructive" />
                                    Rimuovi
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>

                {/* Configurazione Tipo Istituto & Moduli Attivabili/Disattivabili */}
                <Card>
                    <CardHeader className="pb-3">
                        <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <SlidersHorizontal className="size-5 text-teal-600" />
                                    Tipo Struttura &amp; Moduli Attivi
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Attiva o disattiva liberamente Poltrone, App
                                    Dottore, Cartelle Pazienti, Voice AI o
                                    Magazzino in base al tipo di studio o
                                    istituto odontotecnico.
                                </CardDescription>
                            </div>
                            <div className="flex flex-wrap gap-1.5">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-8 text-xs"
                                    onClick={() =>
                                        applyPreset('dental_clinic', {
                                            agenda: true,
                                            chairs: true,
                                            patients: true,
                                            doctor_app: true,
                                            voice_ai: true,
                                            inventory: true,
                                            reconciliation: true,
                                            partner_news: true,
                                            patient_portal: true,
                                        })
                                    }
                                >
                                    Preset Studio Completo
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-8 text-xs"
                                    onClick={() =>
                                        applyPreset('dental_lab', {
                                            agenda: true,
                                            chairs: false,
                                            patients: false,
                                            doctor_app: false,
                                            voice_ai: false,
                                            inventory: true,
                                            reconciliation: true,
                                            partner_news: true,
                                            patient_portal: false,
                                        })
                                    }
                                >
                                    Preset Istituto Odontotecnico
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitModules} className="space-y-4">
                            <div className="grid gap-1.5 sm:max-w-sm">
                                <Label
                                    htmlFor="facility-type"
                                    className="text-xs"
                                >
                                    Tipologia Struttura
                                </Label>
                                <select
                                    id="facility-type"
                                    value={modulesForm.data.facility_type}
                                    onChange={(e) =>
                                        modulesForm.setData(
                                            'facility_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    {Object.entries(facilityTypes).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </div>

                            <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                {moduleCatalog.map((mod) => {
                                    const active = Boolean(
                                        modulesForm.data.enabled_modules[
                                            mod.key
                                        ],
                                    );
                                    return (
                                        <label
                                            key={mod.key}
                                            className={`flex cursor-pointer items-start justify-between gap-3 rounded-lg border p-3 transition ${
                                                active
                                                    ? 'border-teal-500/50 bg-teal-500/5'
                                                    : 'border-border bg-muted/20 opacity-75'
                                            }`}
                                        >
                                            <div className="space-y-0.5">
                                                <div className="text-xs font-semibold">
                                                    {mod.label}
                                                </div>
                                                <p className="text-[11px] leading-snug text-muted-foreground">
                                                    {mod.description}
                                                </p>
                                            </div>
                                            <input
                                                type="checkbox"
                                                checked={active}
                                                onChange={() =>
                                                    toggleModule(mod.key)
                                                }
                                                className="mt-0.5 size-4 accent-teal-600"
                                            />
                                        </label>
                                    );
                                })}
                            </div>

                            <div className="flex items-center justify-between gap-2 border-t border-border pt-3">
                                <span className="text-xs text-muted-foreground">
                                    I moduli disattivati vengono nascosti subito
                                    dalla barra laterale di questa sede.
                                </span>
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={modulesForm.processing}
                                    className="bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Salva Moduli Sede
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div
                    className={`grid gap-6 ${chairsEnabled ? 'lg:grid-cols-2' : ''}`}
                >
                    {chairsEnabled && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <Armchair className="size-5 text-teal-600" />
                                    Poltrone / Riuniti ({chairs.length})
                                </CardTitle>
                                <CardDescription>
                                    Ogni riunito viene controllato in parallelo
                                    al dottore per evitare sovrapposizioni.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="divide-y divide-border">
                                    {chairs.map((chair) => (
                                        <div
                                            key={chair.id}
                                            className="flex items-center justify-between py-2.5 text-sm"
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <span
                                                    className="size-3 rounded-full"
                                                    style={{
                                                        backgroundColor:
                                                            chair.color_hex,
                                                    }}
                                                />
                                                <span className="font-medium">
                                                    {chair.name}
                                                </span>
                                            </div>
                                            <Badge
                                                variant="outline"
                                                className="capitalize"
                                            >
                                                {chair.category}
                                            </Badge>
                                        </div>
                                    ))}
                                </div>

                                <form
                                    onSubmit={submitChair}
                                    className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[1fr_130px_auto]"
                                >
                                    <Input
                                        placeholder="Es. Riunito 4 · Ortodonzia"
                                        value={chairForm.data.name}
                                        onChange={(e) =>
                                            chairForm.setData(
                                                'name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <select
                                        className="h-9 rounded-md border border-input bg-background px-2 text-xs"
                                        value={chairForm.data.category}
                                        onChange={(e) =>
                                            chairForm.setData(
                                                'category',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="standard">
                                            Standard
                                        </option>
                                        <option value="surgery">
                                            Chirurgia
                                        </option>
                                        <option value="hygiene">Igiene</option>
                                        <option value="orthodontics">
                                            Ortodonzia
                                        </option>
                                    </select>
                                    <Button
                                        type="submit"
                                        disabled={chairForm.processing}
                                    >
                                        <Plus className="mr-1 size-4" />
                                        Aggiungi
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Stethoscope className="size-5 text-sky-600" />
                                Prestazioni ({services.length})
                            </CardTitle>
                            <CardDescription>
                                Durata, buffer, tariffa base e compatibilità
                                dottori/poltrone.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="divide-y divide-border">
                                {services.map((service) => (
                                    <div
                                        key={service.id}
                                        className="py-2.5 text-sm"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="flex items-center gap-2 font-medium">
                                                <span
                                                    className="size-2.5 rounded-full"
                                                    style={{
                                                        backgroundColor:
                                                            service.color_hex,
                                                    }}
                                                />
                                                {service.name}
                                            </div>
                                            <span className="text-xs font-semibold">
                                                €
                                                {(
                                                    service.default_price_cents /
                                                    100
                                                ).toFixed(0)}
                                            </span>
                                        </div>
                                        <p className="mt-0.5 text-xs text-muted-foreground">
                                            {service.duration_minutes} min
                                            {service.buffer_minutes > 0
                                                ? ` + ${service.buffer_minutes}m buffer`
                                                : ''}{' '}
                                            · Dottori:{' '}
                                            {service.doctor_names.join(', ')} ·
                                            Poltrone:{' '}
                                            {service.chair_names.join(', ')}
                                        </p>
                                    </div>
                                ))}
                            </div>

                            <form
                                onSubmit={submitService}
                                className="space-y-3 rounded-lg border border-border p-3"
                            >
                                <div className="grid gap-2 sm:grid-cols-2">
                                    <Input
                                        placeholder="Nome prestazione *"
                                        value={serviceForm.data.name}
                                        onChange={(e) =>
                                            serviceForm.setData(
                                                'name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <Input
                                        placeholder="Codice (es. OT-01)"
                                        value={serviceForm.data.code}
                                        onChange={(e) =>
                                            serviceForm.setData(
                                                'code',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-2 sm:grid-cols-3">
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Durata (min)
                                        </Label>
                                        <Input
                                            type="number"
                                            min={10}
                                            max={240}
                                            value={
                                                serviceForm.data
                                                    .duration_minutes
                                            }
                                            onChange={(e) =>
                                                serviceForm.setData(
                                                    'duration_minutes',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Buffer (min)
                                        </Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            max={60}
                                            value={
                                                serviceForm.data.buffer_minutes
                                            }
                                            onChange={(e) =>
                                                serviceForm.setData(
                                                    'buffer_minutes',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Tariffa (€)
                                        </Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            value={
                                                serviceForm.data
                                                    .default_price_eur
                                            }
                                            onChange={(e) =>
                                                serviceForm.setData(
                                                    'default_price_eur',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <p className="mb-1 text-xs font-medium">
                                            Dottori abilitati
                                        </p>
                                        <div className="space-y-1 text-xs">
                                            {doctors.map((doc) => (
                                                <label
                                                    key={doc.id}
                                                    className="flex items-center gap-1.5"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={serviceForm.data.doctor_ids.includes(
                                                            doc.id,
                                                        )}
                                                        onChange={() =>
                                                            toggleSelection(
                                                                'doctor_ids',
                                                                doc.id,
                                                            )
                                                        }
                                                    />
                                                    {doc.name}
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                    <div>
                                        <p className="mb-1 text-xs font-medium">
                                            Poltrone compatibili
                                        </p>
                                        <div className="space-y-1 text-xs">
                                            {chairs.map((chair) => (
                                                <label
                                                    key={chair.id}
                                                    className="flex items-center gap-1.5"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={serviceForm.data.chair_ids.includes(
                                                            chair.id,
                                                        )}
                                                        onChange={() =>
                                                            toggleSelection(
                                                                'chair_ids',
                                                                chair.id,
                                                            )
                                                        }
                                                    />
                                                    {chair.name}
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={serviceForm.processing}
                                    className="w-full"
                                >
                                    <Plus className="mr-1.5 size-4" />
                                    Salva Prestazione
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

ClinicResources.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Poltrone & Prestazioni', href: '/clinic-resources' },
    ],
};
