import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type OdontogramEntryItem = {
    id: number;
    tooth_fdi: string;
    surface: string;
    condition: string;
    notes: string | null;
    recorded_by_name: string;
    recorded_at: string;
};

type OdontogramChartProps = {
    patientId: number;
    entries: OdontogramEntryItem[];
    canEdit: boolean;
};

const PERMANENT_UPPER = [
    '18',
    '17',
    '16',
    '15',
    '14',
    '13',
    '12',
    '11',
    '21',
    '22',
    '23',
    '24',
    '25',
    '26',
    '27',
    '28',
];
const PERMANENT_LOWER = [
    '48',
    '47',
    '46',
    '45',
    '44',
    '43',
    '42',
    '41',
    '31',
    '32',
    '33',
    '34',
    '35',
    '36',
    '37',
    '38',
];
const DECIDUOUS_UPPER = [
    '55',
    '54',
    '53',
    '52',
    '51',
    '61',
    '62',
    '63',
    '64',
    '65',
];
const DECIDUOUS_LOWER = [
    '85',
    '84',
    '83',
    '82',
    '81',
    '71',
    '72',
    '73',
    '74',
    '75',
];

const CONDITION_META: Record<
    string,
    { label: string; fill: string; stroke: string }
> = {
    healthy: { label: 'Sano', fill: '#f8fafc', stroke: '#94a3b8' },
    caries: { label: 'Carie', fill: '#fecaca', stroke: '#dc2626' },
    filling: { label: 'Otturazione', fill: '#bae6fd', stroke: '#0284c7' },
    crown: { label: 'Corona', fill: '#fde68a', stroke: '#d97706' },
    implant: { label: 'Impianto', fill: '#ddd6fe', stroke: '#7c3aed' },
    missing: { label: 'Mancante', fill: '#e2e8f0', stroke: '#475569' },
    endodontics: { label: 'Endodonzia', fill: '#fed7aa', stroke: '#ea580c' },
    planned: { label: 'In Piano', fill: '#ccfbf1', stroke: '#0d9488' },
};

export function OdontogramChart({
    patientId,
    entries,
    canEdit,
}: OdontogramChartProps) {
    const [dentition, setDentition] = useState<'permanent' | 'deciduous'>(
        'permanent',
    );
    const [selectedTooth, setSelectedTooth] = useState<string>('16');

    const form = useForm({
        tooth_fdi: '16',
        surface: 'O',
        condition: 'caries',
        notes: '',
    });

    const latestByTooth = new Map<string, OdontogramEntryItem>();
    for (const entry of entries) {
        if (!latestByTooth.has(entry.tooth_fdi)) {
            latestByTooth.set(entry.tooth_fdi, entry);
        }
    }

    const selectTooth = (fdi: string) => {
        setSelectedTooth(fdi);
        form.setData('tooth_fdi', fdi);
    };

    const submitEntry = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/patients/${patientId}/odontogram`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('notes');
                toast.success(`Elemento ${form.data.tooth_fdi} aggiornato`);
            },
        });
    };

    const upperRow =
        dentition === 'permanent' ? PERMANENT_UPPER : DECIDUOUS_UPPER;
    const lowerRow =
        dentition === 'permanent' ? PERMANENT_LOWER : DECIDUOUS_LOWER;
    const selectedHistory = entries.filter(
        (item) => item.tooth_fdi === selectedTooth,
    );

    const renderTooth = (fdi: string) => {
        const latest = latestByTooth.get(fdi);
        const condition = latest?.condition ?? 'healthy';
        const meta = CONDITION_META[condition] ?? CONDITION_META.healthy;
        const isSelected = selectedTooth === fdi;

        return (
            <button
                key={fdi}
                type="button"
                onClick={() => selectTooth(fdi)}
                className={`flex flex-col items-center rounded-lg border p-1.5 transition ${
                    isSelected
                        ? 'border-teal-600 bg-teal-50/70 ring-2 ring-teal-500/30 dark:bg-teal-950/40'
                        : 'border-transparent hover:border-border hover:bg-muted/50'
                }`}
                title={`Dente ${fdi} · ${meta.label}`}
            >
                <span className="mb-1 text-[10px] font-semibold text-muted-foreground">
                    {fdi}
                </span>
                <svg viewBox="0 0 36 42" className="h-9 w-8" aria-hidden="true">
                    <rect
                        x="4"
                        y="4"
                        width="28"
                        height="26"
                        rx="7"
                        fill={meta.fill}
                        stroke={meta.stroke}
                        strokeWidth="2"
                    />
                    <path
                        d="M11 30 L13 40 M25 30 L23 40"
                        stroke={meta.stroke}
                        strokeWidth="2"
                        strokeLinecap="round"
                    />
                    {condition === 'missing' && (
                        <path
                            d="M7 7 L29 27 M29 7 L7 27"
                            stroke="#475569"
                            strokeWidth="2.2"
                        />
                    )}
                    {condition === 'implant' && (
                        <path
                            d="M18 30 L18 40 M14 34 L22 34 M15 37 L21 37"
                            stroke="#7c3aed"
                            strokeWidth="2"
                        />
                    )}
                    {latest && latest.surface !== 'whole' && (
                        <text
                            x="18"
                            y="20"
                            textAnchor="middle"
                            fontSize="9"
                            fontWeight="700"
                            fill={meta.stroke}
                        >
                            {latest.surface}
                        </text>
                    )}
                </svg>
            </button>
        );
    };

    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-1.5">
                    {Object.entries(CONDITION_META).map(([key, meta]) => (
                        <span
                            key={key}
                            className="inline-flex items-center gap-1.5 rounded-full border border-border px-2.5 py-0.5 text-[11px]"
                        >
                            <span
                                className="size-2.5 rounded-full border"
                                style={{
                                    backgroundColor: meta.fill,
                                    borderColor: meta.stroke,
                                }}
                            />
                            {meta.label}
                        </span>
                    ))}
                </div>

                <div className="inline-flex rounded-lg border border-border p-0.5 text-xs">
                    <button
                        type="button"
                        onClick={() => setDentition('permanent')}
                        className={`rounded-md px-2.5 py-1 font-medium ${
                            dentition === 'permanent'
                                ? 'bg-teal-600 text-white'
                                : 'text-muted-foreground'
                        }`}
                    >
                        Permanenti (11–48)
                    </button>
                    <button
                        type="button"
                        onClick={() => setDentition('deciduous')}
                        className={`rounded-md px-2.5 py-1 font-medium ${
                            dentition === 'deciduous'
                                ? 'bg-teal-600 text-white'
                                : 'text-muted-foreground'
                        }`}
                    >
                        Decidui (51–85)
                    </button>
                </div>
            </div>

            <div className="space-y-4 overflow-x-auto rounded-xl border border-border bg-card p-4">
                <div>
                    <p className="mb-2 text-center text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                        Arcata Superiore (Q1 · Q2)
                    </p>
                    <div className="flex justify-center gap-1">
                        {upperRow.map((fdi, index) => (
                            <div
                                key={fdi}
                                className={
                                    index === upperRow.length / 2
                                        ? 'ml-3 border-l-2 border-dashed border-border pl-3'
                                        : ''
                                }
                            >
                                {renderTooth(fdi)}
                            </div>
                        ))}
                    </div>
                </div>

                <div className="border-t border-border pt-4">
                    <div className="flex justify-center gap-1">
                        {lowerRow.map((fdi, index) => (
                            <div
                                key={fdi}
                                className={
                                    index === lowerRow.length / 2
                                        ? 'ml-3 border-l-2 border-dashed border-border pl-3'
                                        : ''
                                }
                            >
                                {renderTooth(fdi)}
                            </div>
                        ))}
                    </div>
                    <p className="mt-2 text-center text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                        Arcata Inferiore (Q4 · Q3)
                    </p>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                {canEdit && (
                    <form
                        onSubmit={submitEntry}
                        className="space-y-3 rounded-xl border border-border p-4"
                    >
                        <div className="flex items-center justify-between">
                            <h3 className="text-sm font-semibold">
                                Registra Stato Elemento #{selectedTooth}
                            </h3>
                            <Badge variant="outline">FDI {selectedTooth}</Badge>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="grid gap-1">
                                <Label className="text-xs">Condizione</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                                    value={form.data.condition}
                                    onChange={(e) =>
                                        form.setData(
                                            'condition',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {Object.entries(CONDITION_META).map(
                                        ([key, meta]) => (
                                            <option key={key} value={key}>
                                                {meta.label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </div>
                            <div className="grid gap-1">
                                <Label className="text-xs">Superficie</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                                    value={form.data.surface}
                                    onChange={(e) =>
                                        form.setData('surface', e.target.value)
                                    }
                                >
                                    <option value="whole">Intero dente</option>
                                    <option value="O">Occlusale (O)</option>
                                    <option value="M">Mesiale (M)</option>
                                    <option value="D">Distale (D)</option>
                                    <option value="V">Vestibolare (V)</option>
                                    <option value="L">
                                        Linguale / Palatale (L)
                                    </option>
                                    <option value="root">Radice</option>
                                </select>
                            </div>
                        </div>

                        <div className="grid gap-1">
                            <Label className="text-xs">Note cliniche</Label>
                            <Input
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                placeholder="Es. Carie mesiale profonda, valutare endodonzia..."
                            />
                        </div>

                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="w-full bg-teal-600 text-white hover:bg-teal-700"
                        >
                            Salva su Dente {selectedTooth}
                        </Button>
                    </form>
                )}

                <div className="rounded-xl border border-border p-4">
                    <h3 className="text-sm font-semibold">
                        Storico Elemento #{selectedTooth} (
                        {selectedHistory.length})
                    </h3>
                    {selectedHistory.length === 0 ? (
                        <p className="mt-2 text-xs text-muted-foreground">
                            Nessuna annotazione registrata per questo dente.
                        </p>
                    ) : (
                        <div className="mt-3 divide-y divide-border">
                            {selectedHistory.map((item) => {
                                const meta =
                                    CONDITION_META[item.condition] ??
                                    CONDITION_META.healthy;
                                return (
                                    <div
                                        key={item.id}
                                        className="py-2 text-xs first:pt-0 last:pb-0"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold">
                                                {meta.label} · Superficie{' '}
                                                {item.surface}
                                            </span>
                                            <span className="text-[11px] text-muted-foreground">
                                                {new Date(
                                                    item.recorded_at,
                                                ).toLocaleDateString('it-IT')}
                                            </span>
                                        </div>
                                        {item.notes && (
                                            <p className="mt-0.5 text-muted-foreground">
                                                {item.notes}
                                            </p>
                                        )}
                                        <p className="mt-0.5 text-[10px] text-muted-foreground">
                                            {item.recorded_by_name}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
