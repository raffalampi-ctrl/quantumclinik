import { Head, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Database,
    Download,
    FileSpreadsheet,
    Sparkles,
    Upload,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type ImportBatchItem = {
    id: number;
    source_system: string;
    entity_type: string;
    file_name: string;
    rows_total: number;
    rows_imported: number;
    rows_skipped: number;
    summary_notes: string | null;
    user_name: string;
    created_at: string | null;
};

type ImporterProps = {
    clinicName: string;
    counts: {
        patients: number;
        services: number;
        batches: number;
    };
    batches: ImportBatchItem[];
};

const SOURCES = [
    { key: 'orisdent', label: 'OrisDent / OrisLine' },
    { key: 'xdent', label: 'XDent / Swident' },
    { key: 'alfadocs', label: 'AlfaDocs / Uno' },
    { key: 'excel_csv', label: 'Excel / CSV Generico' },
] as const;

export default function ReceptionImporter({
    clinicName,
    counts,
    batches,
}: ImporterProps) {
    const form = useForm<{
        source_system: string;
        entity_type: string;
        use_sample_demo: boolean;
        csv_file: File | null;
    }>({
        source_system: 'orisdent',
        entity_type: 'patients',
        use_sample_demo: false,
        csv_file: null,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/importer/run', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Migrazione completata senza perdita di dati!');
                form.reset('csv_file', 'use_sample_demo');
            },
        });
    };

    const runDemoMigration = () => {
        form.transform((data) => ({ ...data, use_sample_demo: true }));
        form.post('/importer/run', {
            preserveScroll: true,
            onSuccess: () =>
                toast.success('Importazione guidata demo completata!'),
            onFinish: () => form.transform((data) => data),
        });
    };

    return (
        <>
            <Head title="Importatore Dati da Vecchi Gestionali" />

            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-3xl font-medium tracking-tight md:text-4xl">
                                Importatore Guidato CSV
                            </h1>
                            <Badge className="gap-1 bg-primary/15 text-primary">
                                <Database className="size-3.5" />
                                Zero-Fatica da OrisDent / XDent / AlfaDocs
                            </Badge>
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {clinicName} · Riconoscimento automatico colonne
                            italiane, separatori <code>;</code> / <code>,</code>
                            , date <code>gg/mm/aaaa</code> e blocco duplicati su
                            Codice Fiscale.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href="/importer/sample/patients">
                                <Download className="size-3.5" />
                                Template Pazienti CSV
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a href="/importer/sample/services">
                                <Download className="size-3.5" />
                                Template Listino CSV
                            </a>
                        </Button>
                    </div>
                </div>

                {/* Top Bento KPIs */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Pazienti in Archivio Sede
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {counts.patients}
                        </p>
                    </Card>
                    <Card className="p-5">
                        <p className="text-xs font-medium text-muted-foreground">
                            Prestazioni a Listino
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {counts.services}
                        </p>
                    </Card>
                    <Card className="bg-primary p-5 text-primary-foreground">
                        <p className="text-xs font-medium opacity-85">
                            Migrazioni Eseguite
                        </p>
                        <p className="mt-1.5 text-3xl font-semibold tabular-nums">
                            {counts.batches}
                        </p>
                    </Card>
                </div>

                {/* Deep Petrol Wizard & Migration History */}
                <section className="quantum-stage-dark rounded-[28px] p-5 text-slate-100 md:p-7">
                    <div className="grid gap-6 lg:grid-cols-12">
                        <form
                            onSubmit={handleSubmit}
                            className="quantum-stage-glass space-y-5 rounded-[24px] p-5 md:p-6 lg:col-span-7"
                        >
                            <div className="space-y-2">
                                <Label className="text-xs text-teal-100">
                                    1. Da quale gestionale stai migrando?
                                </Label>
                                <div className="grid grid-cols-2 gap-2">
                                    {SOURCES.map((s) => (
                                        <button
                                            key={s.key}
                                            type="button"
                                            onClick={() =>
                                                form.setData(
                                                    'source_system',
                                                    s.key,
                                                )
                                            }
                                            className={cn(
                                                'rounded-2xl border px-3.5 py-2.5 text-left text-xs font-semibold transition',
                                                form.data.source_system ===
                                                    s.key
                                                    ? 'border-white bg-white text-[#122228]'
                                                    : 'border-white/20 bg-white/10 text-white hover:bg-white/18',
                                            )}
                                        >
                                            {s.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label className="text-xs text-teal-100">
                                    2. Che dati vuoi importare?
                                </Label>
                                <div className="flex gap-2">
                                    {(
                                        [
                                            ['patients', 'Anagrafica Pazienti'],
                                            ['services', 'Listino Prestazioni'],
                                        ] as const
                                    ).map(([key, label]) => (
                                        <button
                                            key={key}
                                            type="button"
                                            onClick={() =>
                                                form.setData('entity_type', key)
                                            }
                                            className={cn(
                                                'flex-1 rounded-full border py-2 text-xs font-semibold transition',
                                                form.data.entity_type === key
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'border-white/20 bg-white/10 text-white hover:bg-white/15',
                                            )}
                                        >
                                            {label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label className="text-xs text-teal-100">
                                    3. Carica file CSV esportato dal vecchio
                                    gestionale
                                </Label>
                                <label className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-white/30 bg-black/15 p-6 text-center transition hover:border-white/60">
                                    <Upload className="size-6 text-teal-200" />
                                    <span className="text-xs font-medium text-white">
                                        {form.data.csv_file
                                            ? form.data.csv_file.name
                                            : 'Trascina o clicca per selezionare un file .csv'}
                                    </span>
                                    <span className="text-[11px] text-teal-100/75">
                                        Colonne supportate: nome, cognome,
                                        codice_fiscale, telefono, email,
                                        data_nascita
                                    </span>
                                    <input
                                        type="file"
                                        accept=".csv,.txt"
                                        className="hidden"
                                        onChange={(e) =>
                                            form.setData(
                                                'csv_file',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </label>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={runDemoMigration}
                                    disabled={form.processing}
                                    className="gap-1.5"
                                >
                                    <Sparkles className="size-3.5" />
                                    Prova Migrazione Demo (3 righe)
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={
                                        form.processing || !form.data.csv_file
                                    }
                                    className="gap-1.5"
                                >
                                    <FileSpreadsheet className="size-4" />
                                    Avvia Importazione CSV
                                </Button>
                            </div>
                        </form>

                        <div className="space-y-3 lg:col-span-5">
                            <h2 className="text-base font-medium text-white">
                                Storico Migrazioni ({batches.length})
                            </h2>
                            {batches.length === 0 ? (
                                <div className="rounded-3xl border border-dashed border-white/15 p-8 text-center text-xs text-slate-400">
                                    Nessuna importazione ancora eseguita. Usa
                                    &ldquo;Prova Migrazione Demo&rdquo; per
                                    testare l&apos;importatore in 1 click!
                                </div>
                            ) : (
                                <div className="space-y-2.5">
                                    {batches.map((b) => (
                                        <div
                                            key={b.id}
                                            className="rounded-2xl border border-white/12 bg-white/[0.05] p-3.5 text-xs"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-semibold text-white">
                                                    {b.file_name}
                                                </span>
                                                <Badge className="bg-emerald-500/25 text-emerald-100">
                                                    <CheckCircle2 className="mr-1 size-3" />
                                                    +{b.rows_imported} importati
                                                </Badge>
                                            </div>
                                            <p className="mt-1 text-[11px] text-slate-300">
                                                {b.summary_notes}
                                            </p>
                                            <p className="mt-1 text-[10px] text-slate-400">
                                                {b.user_name} · {b.created_at}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

ReceptionImporter.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Importatore CSV', href: '/importer' },
    ],
};
