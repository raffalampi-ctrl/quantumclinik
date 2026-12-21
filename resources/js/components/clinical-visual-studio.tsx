import { router, useForm } from '@inertiajs/react';
import {
    Camera,
    Plus,
    Save,
    ScanLine,
    SlidersHorizontal,
    Trash2,
} from 'lucide-react';
import type { FormEvent, MouseEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type RadiographAnnotation = {
    id: string;
    x: number;
    y: number;
    label: string;
    color: string;
};

export type ClinicalMediaRecord = {
    id: number;
    media_type: string;
    pair_label: string | null;
    title: string;
    url: string;
    annotations: RadiographAnnotation[];
    taken_at: string;
};

type Props = {
    patientId: number;
    mediaItems: ClinicalMediaRecord[];
};

export function ClinicalVisualStudio({ patientId, mediaItems }: Props) {
    const [sliderPosition, setSliderPosition] = useState(50);
    const radiographs = mediaItems.filter((m) => m.media_type === 'radiograph');
    const beforePhotos = mediaItems.filter(
        (m) => m.media_type === 'before_photo',
    );
    const afterPhotos = mediaItems.filter(
        (m) => m.media_type === 'after_photo',
    );

    const beforePhoto = beforePhotos[0] ?? null;
    const afterPhoto = afterPhotos[0] ?? null;

    const [selectedRxId, setSelectedRxId] = useState<number | null>(
        radiographs[0]?.id ?? null,
    );
    const selectedRx =
        radiographs.find((r) => r.id === selectedRxId) ??
        radiographs[0] ??
        null;

    const [annotations, setAnnotations] = useState<RadiographAnnotation[]>(
        selectedRx?.annotations ?? [],
    );
    const [noteLabel, setNoteLabel] = useState(
        'Carie mesiale / Controllo radice',
    );
    const [savingAnnotations, setSavingAnnotations] = useState(false);

    const uploadForm = useForm<{
        media_type: string;
        title: string;
        pair_label: string;
        file: File | null;
    }>({
        media_type: 'radiograph',
        title: 'Panoramica OPT / Endorale',
        pair_label: 'Sbiancamento & Faccette',
        file: null,
    });

    const handleSelectRx = (rx: ClinicalMediaRecord) => {
        setSelectedRxId(rx.id);
        setAnnotations(rx.annotations ?? []);
    };

    const handleRxClick = (event: MouseEvent<HTMLDivElement>) => {
        if (!selectedRx) {
            return;
        }
        const rect = event.currentTarget.getBoundingClientRect();
        const x =
            Math.round(((event.clientX - rect.left) / rect.width) * 1000) / 10;
        const y =
            Math.round(((event.clientY - rect.top) / rect.height) * 1000) / 10;

        setAnnotations((prev) => [
            ...prev,
            {
                id: `pt-${Date.now()}`,
                x: Math.max(2, Math.min(98, x)),
                y: Math.max(2, Math.min(98, y)),
                label: noteLabel.trim() || 'Nota clinica',
                color: '#14b8a6',
            },
        ]);
    };

    const saveAnnotations = () => {
        if (!selectedRx) {
            return;
        }
        setSavingAnnotations(true);
        router.post(
            `/clinical-media/${selectedRx.id}/annotations`,
            { annotations },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Annotazioni radiografia salvate in cartella',
                    ),
                onFinish: () => setSavingAnnotations(false),
            },
        );
    };

    const handleUpload = (event: FormEvent) => {
        event.preventDefault();
        if (!uploadForm.data.file) {
            toast.error('Seleziona un file immagine prima di caricare');
            return;
        }
        uploadForm.post(`/patients/${patientId}/clinical-media`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Immagine clinica caricata');
                uploadForm.reset('file');
            },
        });
    };

    return (
        <div className="grid gap-5 lg:grid-cols-2">
            {/* 1. Slider Foto Prima / Dopo */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <SlidersHorizontal className="size-4 text-primary" />
                        Confronto Estetico Prima / Dopo
                    </CardTitle>
                    <CardDescription>
                        Trascina lo slider per mostrare al paziente il risultato
                        del trattamento alla poltrona.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {beforePhoto && afterPhoto ? (
                        <div className="space-y-3">
                            <div className="relative aspect-[16/10] w-full overflow-hidden rounded-2xl border border-border/70 bg-slate-950 select-none">
                                <img
                                    src={afterPhoto.url}
                                    alt={afterPhoto.title}
                                    className="absolute inset-0 h-full w-full object-cover"
                                />
                                <div
                                    className="absolute inset-0 overflow-hidden"
                                    style={{
                                        clipPath: `inset(0 ${100 - sliderPosition}% 0 0)`,
                                    }}
                                >
                                    <img
                                        src={beforePhoto.url}
                                        alt={beforePhoto.title}
                                        className="h-full w-full object-cover"
                                    />
                                </div>
                                <div
                                    className="pointer-events-none absolute top-0 bottom-0 w-0.5 bg-white shadow-[0_0_12px_rgba(0,0,0,0.8)]"
                                    style={{ left: `${sliderPosition}%` }}
                                />
                                <Badge className="absolute top-3 left-3 bg-black/70 text-white">
                                    PRIMA · {beforePhoto.taken_at}
                                </Badge>
                                <Badge className="absolute top-3 right-3 bg-primary text-primary-foreground">
                                    DOPO · {afterPhoto.taken_at}
                                </Badge>
                            </div>

                            <input
                                type="range"
                                min={0}
                                max={100}
                                value={sliderPosition}
                                onChange={(e) =>
                                    setSliderPosition(Number(e.target.value))
                                }
                                aria-label="Slider confronto Prima e Dopo"
                                className="w-full accent-teal-600"
                            />
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-border/70 p-8 text-center text-xs text-muted-foreground">
                            Carica una foto &ldquo;Prima&rdquo; e una foto
                            &ldquo;Dopo&rdquo; dal modulo qui sotto per attivare
                            lo slider interattivo.
                        </div>
                    )}

                    {/* Compact Upload Bar */}
                    <form
                        onSubmit={handleUpload}
                        className="grid gap-2.5 rounded-2xl border border-border/60 bg-muted/35 p-3.5 sm:grid-cols-2"
                    >
                        <div className="space-y-1">
                            <Label className="text-[11px]">Tipo Immagine</Label>
                            <select
                                value={uploadForm.data.media_type}
                                onChange={(e) =>
                                    uploadForm.setData(
                                        'media_type',
                                        e.target.value,
                                    )
                                }
                                className="flex h-8 w-full rounded-full border border-input bg-white/80 px-3 text-xs dark:bg-card"
                            >
                                <option value="radiograph">
                                    Radiografia (OPT / Endorale)
                                </option>
                                <option value="before_photo">
                                    Foto Estetica PRIMA
                                </option>
                                <option value="after_photo">
                                    Foto Estetica DOPO
                                </option>
                            </select>
                        </div>
                        <div className="space-y-1">
                            <Label className="text-[11px]">Titolo</Label>
                            <Input
                                value={uploadForm.data.title}
                                onChange={(e) =>
                                    uploadForm.setData('title', e.target.value)
                                }
                                className="h-8 text-xs"
                            />
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 sm:col-span-2">
                            <label className="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-input bg-white/80 px-3 py-1.5 text-xs dark:bg-card">
                                <Camera className="size-3.5 text-primary" />
                                <span className="max-w-[180px] truncate">
                                    {uploadForm.data.file
                                        ? uploadForm.data.file.name
                                        : 'Scegli immagine...'}
                                </span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    className="hidden"
                                    onChange={(e) =>
                                        uploadForm.setData(
                                            'file',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </label>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={uploadForm.processing}
                                className="h-8 gap-1 text-xs"
                            >
                                <Plus className="size-3.5" />
                                Carica
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            {/* 2. Annotatore Interattivo su Radiografie (OPT / Endorali) */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ScanLine className="size-4 text-primary" />
                        Radiografie & Annotazioni Cliniche
                    </CardTitle>
                    <CardDescription>
                        Scrivi l&apos;etichetta e clicca direttamente sulla
                        radiografia per posizionare cerchi evidenziatori per il
                        paziente.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    {selectedRx ? (
                        <>
                            {radiographs.length > 1 && (
                                <div className="flex flex-wrap gap-1.5">
                                    {radiographs.map((rx) => (
                                        <Button
                                            key={rx.id}
                                            type="button"
                                            size="sm"
                                            variant={
                                                selectedRx.id === rx.id
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() => handleSelectRx(rx)}
                                            className="h-7 text-[11px]"
                                        >
                                            {rx.title}
                                        </Button>
                                    ))}
                                </div>
                            )}

                            <div className="flex flex-wrap items-center gap-2">
                                <Input
                                    value={noteLabel}
                                    onChange={(e) =>
                                        setNoteLabel(e.target.value)
                                    }
                                    placeholder="Nota marcatore (es. Dente 46 - Granuloma)"
                                    className="h-8 flex-1 text-xs"
                                />
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={saveAnnotations}
                                    disabled={savingAnnotations}
                                    className="h-8 gap-1.5 text-xs"
                                >
                                    <Save className="size-3.5" />
                                    Salva Note ({annotations.length})
                                </Button>
                            </div>

                            <div
                                onClick={handleRxClick}
                                className="relative aspect-[16/10] w-full cursor-crosshair overflow-hidden rounded-2xl border border-border/70 bg-slate-950"
                            >
                                <img
                                    src={selectedRx.url}
                                    alt={selectedRx.title}
                                    className="h-full w-full object-contain"
                                />
                                {annotations.map((pt, idx) => (
                                    <div
                                        key={pt.id}
                                        style={{
                                            left: `${pt.x}%`,
                                            top: `${pt.y}%`,
                                        }}
                                        onClick={(e) => e.stopPropagation()}
                                        className="group absolute -translate-x-1/2 -translate-y-1/2"
                                    >
                                        <div className="flex size-8 items-center justify-center rounded-full border-2 border-teal-300 bg-teal-500/35 text-[11px] font-bold text-white shadow-lg ring-4 ring-teal-400/20">
                                            {idx + 1}
                                        </div>
                                        <span className="mt-1 block rounded-full bg-black/85 px-2 py-0.5 text-[10px] whitespace-nowrap text-teal-200">
                                            {pt.label}
                                        </span>
                                    </div>
                                ))}
                            </div>

                            {annotations.length > 0 && (
                                <div className="flex flex-wrap gap-1.5">
                                    {annotations.map((pt, idx) => (
                                        <span
                                            key={pt.id}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-muted/60 px-2.5 py-1 text-[11px]"
                                        >
                                            <strong>#{idx + 1}</strong>{' '}
                                            {pt.label}
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setAnnotations((prev) =>
                                                        prev.filter(
                                                            (p) =>
                                                                p.id !== pt.id,
                                                        ),
                                                    )
                                                }
                                                className="text-muted-foreground hover:text-rose-500"
                                            >
                                                <Trash2 className="size-3" />
                                            </button>
                                        </span>
                                    ))}
                                </div>
                            )}
                        </>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-border/70 p-8 text-center text-xs text-muted-foreground">
                            Nessuna radiografia ancora caricata per questo
                            paziente.
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
