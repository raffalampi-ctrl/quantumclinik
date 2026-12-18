import { Head, Link, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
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

export default function PatientPortalLogin() {
    const form = useForm({
        identifier: '',
        password: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/portale/login');
    };

    return (
        <div className="flex min-h-svh items-center justify-center bg-slate-50 px-4 py-10 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title="Area Paziente · QuantumClinik" />
            <div className="w-full max-w-md space-y-5">
                <div className="text-center">
                    <div className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-700 text-sm font-bold text-white shadow-sm">
                        QC
                    </div>
                    <h1 className="mt-3 text-xl font-bold">
                        Area Personale Paziente
                    </h1>
                    <p className="text-xs text-muted-foreground">
                        Consulta appuntamenti, piani di cura, prospetto
                        pagamenti 730 e ricevute sanitarie.
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Accedi alla tua cartella
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Usa l&apos;email o il cellulare registrati presso lo
                            studio dentistico.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-1.5">
                                <Label htmlFor="identifier">
                                    Email o Telefono
                                </Label>
                                <Input
                                    id="identifier"
                                    value={form.data.identifier}
                                    onChange={(e) =>
                                        form.setData(
                                            'identifier',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="alessandro.moretti@example.it"
                                    required
                                />
                                <InputError message={form.errors.identifier} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="password">Password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.password} />
                            </div>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="w-full bg-teal-600 text-white hover:bg-teal-700"
                            >
                                Entra nell&apos;Area Paziente
                            </Button>

                            <div className="rounded-lg bg-muted/60 p-2.5 text-[11px] text-muted-foreground">
                                <p className="flex items-center gap-1 font-semibold text-foreground">
                                    <ShieldCheck className="size-3.5 text-emerald-600" />
                                    Accesso demo locale
                                </p>
                                <p className="mt-0.5">
                                    <code>alessandro.moretti@example.it</code>{' '}
                                    oppure{' '}
                                    <code>nicola.ferretti@example.it</code> ·
                                    password: <code>password</code>
                                </p>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <p className="text-center text-xs text-muted-foreground">
                    Sei un medico o segreteria?{' '}
                    <Link
                        href="/login"
                        className="font-medium text-teal-600 hover:underline"
                    >
                        Accedi allo studio
                    </Link>
                </p>
            </div>
        </div>
    );
}
