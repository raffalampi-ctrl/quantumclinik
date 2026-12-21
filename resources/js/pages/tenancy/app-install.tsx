import { Head, Link, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Download,
    LogIn,
    Mic,
    Share,
    ShieldCheck,
    Smartphone,
    UserPlus,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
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

type BeforeInstallPromptEvent = Event & {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
};

type AppInstallProps = {
    clinic: {
        id: number;
        name: string;
        slug: string;
        city: string | null;
        organization_name: string;
        logo_url: string | null;
    };
    canSelfRegister: boolean;
    registerPostUrl: string | null;
    installUrl: string;
    roles: { value: string; label: string }[];
};

export default function ClinicAppInstall({
    clinic,
    canSelfRegister,
    registerPostUrl,
    roles,
}: AppInstallProps) {
    const [deferredPrompt, setDeferredPrompt] =
        useState<BeforeInstallPromptEvent | null>(null);
    const [installed, setInstalled] = useState(false);

    const form = useForm({
        name: '',
        email: '',
        phone: '',
        role: 'doctor',
        password: '',
        password_confirmation: '',
    });

    useEffect(() => {
        const handlePrompt = (event: Event) => {
            event.preventDefault();
            setDeferredPrompt(event as BeforeInstallPromptEvent);
        };
        const handleInstalled = () => {
            setInstalled(true);
            setDeferredPrompt(null);
        };

        window.addEventListener('beforeinstallprompt', handlePrompt);
        window.addEventListener('appinstalled', handleInstalled);

        return () => {
            window.removeEventListener('beforeinstallprompt', handlePrompt);
            window.removeEventListener('appinstalled', handleInstalled);
        };
    }, []);

    const triggerInstall = async () => {
        if (!deferredPrompt) {
            return;
        }
        await deferredPrompt.prompt();
        const result = await deferredPrompt.userChoice;
        if (result.outcome === 'accepted') {
            setInstalled(true);
        }
        setDeferredPrompt(null);
    };

    const submitRegistration = (event: FormEvent) => {
        event.preventDefault();
        if (!registerPostUrl) {
            return;
        }
        form.post(registerPostUrl);
    };

    return (
        <div className="relative min-h-svh text-foreground">
            <div aria-hidden="true" className="quantum-backdrop" />
            <Head title={`Installa App · ${clinic.name}`} />

            <main className="relative z-10 mx-auto flex min-h-svh max-w-3xl flex-col justify-center gap-6 px-4 py-10">
                {/* Branded Clinic Header */}
                <div className="text-center">
                    <div className="mx-auto flex justify-center">
                        {clinic.logo_url ? (
                            <img
                                src={clinic.logo_url}
                                alt={clinic.name}
                                className="h-16 max-w-[180px] rounded-2xl border border-border bg-white object-contain p-2 shadow-lg"
                            />
                        ) : (
                            <div className="quantum-icon-3d size-16 bg-gradient-to-br from-teal-500 to-cyan-700 text-lg font-bold text-white">
                                QC
                            </div>
                        )}
                    </div>
                    <div className="mt-3 flex justify-center">
                        <Badge className="gap-1.5 bg-teal-600 text-white hover:bg-teal-600">
                            <Smartphone className="size-3.5" />
                            App Staff, Dottori &amp; Assistenti (ASO)
                        </Badge>
                    </div>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                        {clinic.name}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {clinic.organization_name}
                        {clinic.city ? ` · ${clinic.city}` : ''}
                    </p>
                </div>

                {/* Install PWA Card */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Download className="size-5 text-teal-600" />
                            Installa QuantumClinik su Smartphone o Tablet
                        </CardTitle>
                        <CardDescription className="text-xs">
                            App Web Progressiva (PWA) — funziona subito senza
                            passare dagli store, con agenda in tempo reale,
                            cartelle pazienti e comandi vocali.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center gap-2.5">
                            {installed ? (
                                <Badge className="gap-1.5 bg-emerald-600 px-3 py-1.5 text-xs text-white">
                                    <CheckCircle2 className="size-4" />
                                    App già installata su questo dispositivo!
                                </Badge>
                            ) : deferredPrompt ? (
                                <Button
                                    type="button"
                                    onClick={() => void triggerInstall()}
                                    className="rounded-xl bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    <Download className="mr-2 size-4" />
                                    Installa App QuantumClinik (1 Tap)
                                </Button>
                            ) : null}

                            <Button
                                asChild
                                variant={deferredPrompt ? 'outline' : 'default'}
                                className={
                                    deferredPrompt
                                        ? 'rounded-xl'
                                        : 'rounded-xl bg-teal-600 text-white hover:bg-teal-700'
                                }
                            >
                                <Link href="/login">
                                    <LogIn className="mr-2 size-4" />
                                    Ho già le credenziali · Accedi
                                </Link>
                            </Button>
                        </div>

                        <div className="grid gap-3 text-xs sm:grid-cols-2">
                            <div className="rounded-xl border border-border/80 bg-background/60 p-3.5">
                                <p className="flex items-center gap-1.5 font-semibold">
                                    <Share className="size-3.5 text-sky-600" />
                                    iPhone / iPad (Safari)
                                </p>
                                <ol className="mt-2 list-decimal space-y-1 pl-4 text-muted-foreground">
                                    <li>
                                        Apri questa pagina in{' '}
                                        <strong>Safari</strong>.
                                    </li>
                                    <li>
                                        Tocca il tasto{' '}
                                        <strong>Condividi</strong> in basso.
                                    </li>
                                    <li>
                                        Scegli{' '}
                                        <strong>
                                            Aggiungi alla schermata Home
                                        </strong>
                                        .
                                    </li>
                                </ol>
                            </div>

                            <div className="rounded-xl border border-border/80 bg-background/60 p-3.5">
                                <p className="flex items-center gap-1.5 font-semibold">
                                    <Smartphone className="size-3.5 text-emerald-600" />
                                    Android (Chrome / Edge)
                                </p>
                                <ol className="mt-2 list-decimal space-y-1 pl-4 text-muted-foreground">
                                    <li>
                                        Tocca{' '}
                                        <strong>
                                            Installa App QuantumClinik
                                        </strong>{' '}
                                        sopra (se visibile).
                                    </li>
                                    <li>
                                        Oppure apri il menu <strong>⋮</strong>{' '}
                                        in alto a destra.
                                    </li>
                                    <li>
                                        Seleziona <strong>Installa app</strong>.
                                    </li>
                                </ol>
                            </div>
                        </div>

                        <div className="flex items-start gap-2 rounded-xl border border-teal-500/30 bg-teal-500/10 p-3 text-xs">
                            <Mic className="mt-0.5 size-4 shrink-0 text-teal-600 dark:text-teal-400" />
                            <p className="text-muted-foreground">
                                <strong className="text-foreground">
                                    Smartwatch &amp; Voce:
                                </strong>{' '}
                                dopo l&apos;accesso, i dottori possono attivare
                                i comandi vocali &ldquo;Ehi QuantumClinik&rdquo;
                                e collegare Apple Watch / Siri Shortcuts
                                direttamente dall&apos;App Dottore.
                            </p>
                        </div>
                    </CardContent>
                </Card>

                {/* Signed Quick Staff Invite Registration Form */}
                {canSelfRegister && registerPostUrl && (
                    <Card className="border-teal-500/40">
                        <CardHeader className="pb-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <UserPlus className="size-5 text-teal-600" />
                                    Attiva Subito il tuo Account Staff
                                </CardTitle>
                                <Badge
                                    variant="outline"
                                    className="gap-1 border-emerald-500/40 text-[11px] text-emerald-700 dark:text-emerald-300"
                                >
                                    <ShieldCheck className="size-3" />
                                    Invito Verificato Studio
                                </Badge>
                            </div>
                            <CardDescription className="text-xs">
                                Compila i tuoi dati per creare le tue
                                credenziali personali ed entrare subito
                                nell&apos;app di {clinic.name}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submitRegistration}
                                className="space-y-3.5"
                            >
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Nome e Cognome *
                                        </Label>
                                        <Input
                                            placeholder="Es. Martina Galli (ASO)"
                                            value={form.data.name}
                                            onChange={(e) =>
                                                form.setData(
                                                    'name',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.name}
                                        />
                                    </div>

                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Ruolo in Studio *
                                        </Label>
                                        <select
                                            value={form.data.role}
                                            onChange={(e) =>
                                                form.setData(
                                                    'role',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-background px-3 text-xs"
                                        >
                                            {roles.map((r) => (
                                                <option
                                                    key={r.value}
                                                    value={r.value}
                                                >
                                                    {r.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={form.errors.role}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Email Personale *
                                        </Label>
                                        <Input
                                            type="email"
                                            placeholder="nome.cognome@studio.it"
                                            value={form.data.email}
                                            onChange={(e) =>
                                                form.setData(
                                                    'email',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.email}
                                        />
                                    </div>

                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Cellulare (opzionale)
                                        </Label>
                                        <Input
                                            placeholder="+39 340..."
                                            value={form.data.phone}
                                            onChange={(e) =>
                                                form.setData(
                                                    'phone',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Scegli Password *
                                        </Label>
                                        <Input
                                            type="password"
                                            placeholder="Minimo 8 caratteri"
                                            value={form.data.password}
                                            onChange={(e) =>
                                                form.setData(
                                                    'password',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.password}
                                        />
                                    </div>

                                    <div className="grid gap-1">
                                        <Label className="text-xs">
                                            Conferma Password *
                                        </Label>
                                        <Input
                                            type="password"
                                            placeholder="Ripeti password"
                                            value={
                                                form.data.password_confirmation
                                            }
                                            onChange={(e) =>
                                                form.setData(
                                                    'password_confirmation',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="w-full rounded-xl bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    <UserPlus className="mr-2 size-4" />
                                    Crea il mio Account ed Entra nell&apos;App
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </main>
        </div>
    );
}
