import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Armchair,
    Bot,
    CalendarPlus,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    PhoneCall,
    Plus,
    Sparkles,
    UserCheck,
    Users,
    XCircle,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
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

type DoctorItem = {
    id: number;
    name: string;
    role_label: string;
    color_hex: string;
};

type ChairItem = {
    id: number;
    name: string;
    category: string;
    color_hex: string;
};

type ServiceItem = {
    id: number;
    name: string;
    code: string | null;
    duration_minutes: number;
    buffer_minutes: number;
    default_price_cents: number;
    is_emergency_eligible: boolean;
    color_hex: string;
    doctor_ids: number[];
    chair_ids: number[];
};

type PatientItem = {
    id: number;
    full_name: string;
    phone: string | null;
    preferred_doctor_id: number | null;
};

type AppointmentItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    patient_phone: string | null;
    medical_alerts?: { id: number; severity: string; label: string }[];
    doctor_id: number;
    doctor_name: string;
    chair_id: number;
    chair_name: string;
    service_id: number;
    service_name: string;
    service_color: string;
    starts_at: string;
    ends_at: string;
    start_time: string;
    end_time: string;
    status: string;
    status_label: string;
    source: string;
    source_label: string;
    is_urgent: boolean;
    checked_in_at: string | null;
    notes: string | null;
};

type EmergencyBufferItem = {
    id: number;
    doctor_id: number | null;
    chair_id: number | null;
    start_time: string;
    end_time: string;
    reason: string | null;
};

type WaitlistItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    patient_phone: string | null;
    service_id: number;
    service_name: string;
    preferred_doctor_name: string | null;
    preferred_time_window: string;
    is_urgent: boolean;
    notes: string | null;
};

type SuggestedSlot = {
    starts_at: string;
    ends_at: string;
    date: string;
    start_time: string;
    end_time: string;
    doctor_id: number;
    doctor_name: string;
    chair_id: number;
    chair_name: string;
    is_emergency_buffer: boolean;
};

type AgendaProps = {
    selectedDate: string;
    selectedDateLabel: string;
    viewMode: 'doctor' | 'chair';
    doctors: DoctorItem[];
    chairs: ChairItem[];
    services: ServiceItem[];
    patients: PatientItem[];
    appointments: AppointmentItem[];
    emergencyBuffers: EmergencyBufferItem[];
    waitlist: WaitlistItem[];
};

const statusBadgeStyles: Record<string, string> = {
    scheduled: 'border-slate-300 bg-slate-100 text-slate-700',
    confirmed: 'border-sky-300 bg-sky-100 text-sky-800',
    waiting_room: 'border-amber-300 bg-amber-100 text-amber-900',
    in_chair: 'border-teal-300 bg-teal-100 text-teal-900',
    completed: 'border-emerald-300 bg-emerald-100 text-emerald-900',
    no_show: 'border-rose-300 bg-rose-100 text-rose-800',
    cancelled: 'border-zinc-300 bg-zinc-100 text-zinc-500 line-through',
};

function shiftDate(dateStr: string, deltaDays: number): string {
    const [year, month, day] = dateStr.split('-').map(Number);
    const d = new Date(Date.UTC(year, month - 1, day + deltaDays));

    return d.toISOString().slice(0, 10);
}

export default function ReceptionAgenda({
    selectedDate,
    selectedDateLabel,
    viewMode,
    doctors,
    chairs,
    services,
    patients,
    appointments,
    emergencyBuffers,
    waitlist,
}: AgendaProps) {
    const [bookingOpen, setBookingOpen] = useState(false);
    const [isNewPatient, setIsNewPatient] = useState(false);
    const [suggestedSlots, setSuggestedSlots] = useState<SuggestedSlot[]>([]);
    const [loadingSlots, setLoadingSlots] = useState(false);

    const bookingForm = useForm({
        patient_id: patients[0] ? String(patients[0].id) : '',
        new_patient_first_name: '',
        new_patient_last_name: '',
        new_patient_phone: '',
        service_id: services[0] ? String(services[0].id) : '',
        doctor_id: doctors[0] ? String(doctors[0].id) : '',
        chair_id: chairs[0] ? String(chairs[0].id) : '',
        starts_at: `${selectedDate}T11:30`,
        is_urgent: false,
        notes: '',
    });

    const navigateAgenda = (date: string, mode: 'doctor' | 'chair') => {
        router.get(
            '/agenda',
            { date, view: mode },
            { preserveScroll: true, preserveState: true },
        );
    };

    const transitionStatus = (appointmentId: number, status: string) => {
        router.patch(
            `/appointments/${appointmentId}/status`,
            { status },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Stato appuntamento aggiornato'),
            },
        );
    };

    const fetchSuggestedSlots = async () => {
        if (!bookingForm.data.service_id) {
            return;
        }

        setLoadingSlots(true);
        try {
            const params = new URLSearchParams({
                service_id: bookingForm.data.service_id,
                date: selectedDate,
                days: '3',
                is_urgent: bookingForm.data.is_urgent ? '1' : '0',
            });

            if (bookingForm.data.doctor_id) {
                params.set('doctor_id', bookingForm.data.doctor_id);
            }

            const response = await fetch(
                `/agenda/available-slots?${params.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );

            if (response.ok) {
                const payload = (await response.json()) as {
                    slots: SuggestedSlot[];
                };
                setSuggestedSlots(payload.slots.slice(0, 10));
            }
        } finally {
            setLoadingSlots(false);
        }
    };

    const applySlot = (slot: SuggestedSlot) => {
        bookingForm.setData({
            ...bookingForm.data,
            doctor_id: String(slot.doctor_id),
            chair_id: String(slot.chair_id),
            starts_at: `${slot.date}T${slot.start_time}`,
        });
    };

    const submitBooking = (event: FormEvent) => {
        event.preventDefault();

        bookingForm.transform((data) => ({
            ...data,
            patient_id: isNewPatient ? null : data.patient_id,
        }));

        bookingForm.post('/appointments', {
            preserveScroll: true,
            onSuccess: () => {
                setBookingOpen(false);
                setSuggestedSlots([]);
                toast.success('Appuntamento inserito in agenda');
            },
        });
    };

    const waitingRoomAppointments = appointments.filter(
        (item) => item.status === 'waiting_room',
    );

    const columns =
        viewMode === 'doctor'
            ? doctors.map((doc) => ({
                  id: doc.id,
                  title: doc.name,
                  subtitle: doc.role_label,
                  color: doc.color_hex,
                  items: appointments.filter((a) => a.doctor_id === doc.id),
                  buffers: emergencyBuffers.filter(
                      (b) => b.doctor_id === doc.id || b.doctor_id === null,
                  ),
              }))
            : chairs.map((chair) => ({
                  id: chair.id,
                  title: chair.name,
                  subtitle: chair.category,
                  color: chair.color_hex,
                  items: appointments.filter((a) => a.chair_id === chair.id),
                  buffers: emergencyBuffers.filter(
                      (b) => b.chair_id === chair.id || b.chair_id === null,
                  ),
              }));

    return (
        <>
            <Head title={`Agenda · ${selectedDateLabel}`} />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <h1 className="text-3xl font-medium tracking-tight capitalize md:text-4xl">
                            {selectedDateLabel}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Agenda doppio-vincolo (Dottore + Poltrona) con sala
                            d&apos;attesa live.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="inline-flex items-center rounded-lg border border-border bg-card p-0.5">
                            <Button
                                size="icon"
                                variant="ghost"
                                className="size-8"
                                onClick={() =>
                                    navigateAgenda(
                                        shiftDate(selectedDate, -1),
                                        viewMode,
                                    )
                                }
                            >
                                <ChevronLeft className="size-4" />
                            </Button>
                            <Input
                                type="date"
                                value={selectedDate}
                                onChange={(e) =>
                                    navigateAgenda(e.target.value, viewMode)
                                }
                                className="h-8 w-[140px] border-0 bg-transparent text-xs shadow-none focus-visible:ring-0"
                            />
                            <Button
                                size="icon"
                                variant="ghost"
                                className="size-8"
                                onClick={() =>
                                    navigateAgenda(
                                        shiftDate(selectedDate, 1),
                                        viewMode,
                                    )
                                }
                            >
                                <ChevronRight className="size-4" />
                            </Button>
                        </div>

                        <div className="inline-flex rounded-lg border border-border bg-card p-0.5 text-xs">
                            <button
                                type="button"
                                onClick={() =>
                                    navigateAgenda(selectedDate, 'doctor')
                                }
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-medium transition ${
                                    viewMode === 'doctor'
                                        ? 'bg-teal-600 text-white'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                <Users className="size-3.5" />
                                Per Dottore
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    navigateAgenda(selectedDate, 'chair')
                                }
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-medium transition ${
                                    viewMode === 'chair'
                                        ? 'bg-teal-600 text-white'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                <Armchair className="size-3.5" />
                                Per Poltrona
                            </button>
                        </div>

                        <Dialog
                            open={bookingOpen}
                            onOpenChange={setBookingOpen}
                        >
                            <DialogTrigger asChild>
                                <Button className="bg-teal-600 text-white hover:bg-teal-700">
                                    <CalendarPlus className="mr-2 size-4" />
                                    Nuovo Appuntamento
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                                <DialogHeader>
                                    <DialogTitle>
                                        Nuova Prenotazione in Agenda
                                    </DialogTitle>
                                    <DialogDescription>
                                        Usa il motore SlotEngine per trovare
                                        automaticamente uno slot libero su
                                        dottore e poltrona compatibile.
                                    </DialogDescription>
                                </DialogHeader>

                                <form
                                    onSubmit={submitBooking}
                                    className="space-y-4"
                                >
                                    <div className="flex items-center justify-between">
                                        <Label>Paziente</Label>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setIsNewPatient(!isNewPatient)
                                            }
                                            className="text-xs font-medium text-teal-600 hover:underline"
                                        >
                                            {isNewPatient
                                                ? 'Seleziona paziente esistente'
                                                : '+ Nuovo paziente rapido'}
                                        </button>
                                    </div>

                                    {isNewPatient ? (
                                        <div className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-2">
                                            <Input
                                                placeholder="Nome *"
                                                value={
                                                    bookingForm.data
                                                        .new_patient_first_name
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'new_patient_first_name',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <Input
                                                placeholder="Cognome *"
                                                value={
                                                    bookingForm.data
                                                        .new_patient_last_name
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'new_patient_last_name',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <Input
                                                placeholder="Telefono (+39...)"
                                                className="sm:col-span-2"
                                                value={
                                                    bookingForm.data
                                                        .new_patient_phone
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'new_patient_phone',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    ) : (
                                        <select
                                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                            value={bookingForm.data.patient_id}
                                            onChange={(e) =>
                                                bookingForm.setData(
                                                    'patient_id',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        >
                                            <option value="">
                                                Seleziona paziente...
                                            </option>
                                            {patients.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.full_name}
                                                    {p.phone
                                                        ? ` · ${p.phone}`
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                    )}

                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="service_id">
                                                Prestazione
                                            </Label>
                                            <select
                                                id="service_id"
                                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                value={
                                                    bookingForm.data.service_id
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'service_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {services.map((s) => (
                                                    <option
                                                        key={s.id}
                                                        value={s.id}
                                                    >
                                                        {s.name} (
                                                        {s.duration_minutes}m)
                                                    </option>
                                                ))}
                                            </select>
                                        </div>

                                        <div className="flex items-end">
                                            <label className="flex h-9 w-full cursor-pointer items-center gap-2 rounded-md border border-border px-3 text-xs font-medium">
                                                <input
                                                    type="checkbox"
                                                    checked={
                                                        bookingForm.data
                                                            .is_urgent
                                                    }
                                                    onChange={(e) =>
                                                        bookingForm.setData(
                                                            'is_urgent',
                                                            e.target.checked,
                                                        )
                                                    }
                                                />
                                                <AlertTriangle className="size-3.5 text-rose-500" />
                                                Urgenza (usa cuscinetti)
                                            </label>
                                        </div>
                                    </div>

                                    <div className="rounded-lg border border-teal-500/20 bg-teal-50/50 p-3 dark:bg-teal-950/20">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="flex items-center gap-1.5 text-xs font-semibold text-teal-800 dark:text-teal-300">
                                                <Sparkles className="size-3.5" />
                                                Slot liberi verificati
                                                (SlotEngine)
                                            </span>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                disabled={loadingSlots}
                                                onClick={() =>
                                                    void fetchSuggestedSlots()
                                                }
                                            >
                                                {loadingSlots
                                                    ? 'Calcolo...'
                                                    : 'Cerca slot liberi'}
                                            </Button>
                                        </div>

                                        {suggestedSlots.length > 0 && (
                                            <div className="mt-2.5 flex flex-wrap gap-1.5">
                                                {suggestedSlots.map(
                                                    (slot, idx) => (
                                                        <button
                                                            key={`${slot.starts_at}-${slot.doctor_id}-${idx}`}
                                                            type="button"
                                                            onClick={() =>
                                                                applySlot(slot)
                                                            }
                                                            className={`rounded-md border px-2 py-1 text-left text-[11px] transition hover:border-teal-600 ${
                                                                slot.is_emergency_buffer
                                                                    ? 'border-rose-300 bg-rose-50 text-rose-900'
                                                                    : 'border-border bg-background'
                                                            }`}
                                                        >
                                                            <div className="font-semibold">
                                                                {slot.date.slice(
                                                                    5,
                                                                )}{' '}
                                                                ·{' '}
                                                                {
                                                                    slot.start_time
                                                                }
                                                            </div>
                                                            <div className="text-[10px] text-muted-foreground">
                                                                {
                                                                    slot.doctor_name
                                                                }{' '}
                                                                ·{' '}
                                                                {
                                                                    slot.chair_name
                                                                }
                                                            </div>
                                                        </button>
                                                    ),
                                                )}
                                            </div>
                                        )}
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="doctor_id">
                                                Dottore
                                            </Label>
                                            <select
                                                id="doctor_id"
                                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                value={
                                                    bookingForm.data.doctor_id
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'doctor_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {doctors.map((d) => (
                                                    <option
                                                        key={d.id}
                                                        value={d.id}
                                                    >
                                                        {d.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>

                                        <div className="grid gap-1.5">
                                            <Label htmlFor="chair_id">
                                                Poltrona / Riunito
                                            </Label>
                                            <select
                                                id="chair_id"
                                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                value={
                                                    bookingForm.data.chair_id
                                                }
                                                onChange={(e) =>
                                                    bookingForm.setData(
                                                        'chair_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {chairs.map((c) => (
                                                    <option
                                                        key={c.id}
                                                        value={c.id}
                                                    >
                                                        {c.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="starts_at">
                                            Data e ora inizio
                                        </Label>
                                        <Input
                                            id="starts_at"
                                            type="datetime-local"
                                            value={bookingForm.data.starts_at}
                                            onChange={(e) =>
                                                bookingForm.setData(
                                                    'starts_at',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                bookingForm.errors.starts_at
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="notes">
                                            Note segreteria
                                        </Label>
                                        <Input
                                            id="notes"
                                            value={bookingForm.data.notes}
                                            onChange={(e) =>
                                                bookingForm.setData(
                                                    'notes',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="Es. Paziente riferisce sensibilità..."
                                        />
                                    </div>

                                    <div className="flex justify-end gap-2 pt-2">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() =>
                                                setBookingOpen(false)
                                            }
                                        >
                                            Annulla
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={bookingForm.processing}
                                            className="bg-teal-600 text-white hover:bg-teal-700"
                                        >
                                            <Plus className="mr-1.5 size-4" />
                                            Conferma Appuntamento
                                        </Button>
                                    </div>
                                </form>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>

                <div className="quantum-stage-dark grid gap-6 rounded-[28px] p-4 md:p-6 xl:grid-cols-[1fr_320px]">
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {columns.map((column) => (
                            <Card key={column.id} className="flex flex-col">
                                <CardHeader className="border-b border-border pb-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span
                                                className="size-3 rounded-full"
                                                style={{
                                                    backgroundColor:
                                                        column.color,
                                                }}
                                            />
                                            <div>
                                                <CardTitle className="text-base">
                                                    {column.title}
                                                </CardTitle>
                                                <CardDescription className="text-xs capitalize">
                                                    {column.subtitle}
                                                </CardDescription>
                                            </div>
                                        </div>
                                        <Badge variant="secondary">
                                            {column.items.length}
                                        </Badge>
                                    </div>
                                </CardHeader>

                                <CardContent className="flex flex-1 flex-col gap-3 pt-4">
                                    {column.buffers.map((buffer) => (
                                        <div
                                            key={buffer.id}
                                            className="rounded-lg border border-dashed border-rose-300 bg-rose-50/70 px-3 py-2 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-200"
                                        >
                                            <div className="flex items-center gap-1.5 font-semibold">
                                                <AlertTriangle className="size-3.5" />
                                                Cuscinetto Urgenze ·{' '}
                                                {buffer.start_time}–
                                                {buffer.end_time}
                                            </div>
                                            {buffer.reason && (
                                                <p className="mt-0.5 text-[11px] opacity-80">
                                                    {buffer.reason}
                                                </p>
                                            )}
                                        </div>
                                    ))}

                                    {column.items.length === 0 ? (
                                        <div className="rounded-lg border border-dashed border-border py-8 text-center text-xs text-muted-foreground">
                                            Nessun appuntamento in questa data
                                        </div>
                                    ) : (
                                        column.items.map((appt) => (
                                            <div
                                                key={appt.id}
                                                className="rounded-xl border border-border bg-card p-3 shadow-xs"
                                                style={{
                                                    borderLeftWidth: '4px',
                                                    borderLeftColor:
                                                        appt.is_urgent
                                                            ? '#ef4444'
                                                            : appt.service_color,
                                                }}
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="flex items-center gap-1.5 text-xs font-semibold">
                                                        <Clock className="size-3.5 text-muted-foreground" />
                                                        {appt.start_time}–
                                                        {appt.end_time}
                                                    </div>
                                                    <span
                                                        className={`rounded-full border px-2 py-0.5 text-[10px] font-medium ${statusBadgeStyles[appt.status] ?? ''}`}
                                                    >
                                                        {appt.status_label}
                                                    </span>
                                                </div>

                                                <div className="mt-1.5">
                                                    <Link
                                                        href={`/patients/${appt.patient_id}`}
                                                        className="text-sm font-semibold hover:text-teal-600 hover:underline"
                                                    >
                                                        {appt.patient_name}
                                                    </Link>
                                                    <p className="text-xs text-muted-foreground">
                                                        {appt.service_name}
                                                    </p>
                                                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                        {viewMode === 'doctor'
                                                            ? appt.chair_name
                                                            : appt.doctor_name}
                                                    </p>
                                                </div>

                                                <div className="mt-2 flex flex-wrap gap-1">
                                                    {(
                                                        appt.medical_alerts ??
                                                        []
                                                    ).map((alert) => (
                                                        <Badge
                                                            key={alert.id}
                                                            variant="destructive"
                                                            className="gap-1 text-[10px]"
                                                        >
                                                            <AlertTriangle className="size-3" />
                                                            {alert.label}
                                                        </Badge>
                                                    ))}
                                                    {appt.source ===
                                                        'voice_ai' && (
                                                        <Badge
                                                            variant="secondary"
                                                            className="gap-1 text-[10px]"
                                                        >
                                                            <Bot className="size-3 text-teal-600" />
                                                            Voice AI
                                                        </Badge>
                                                    )}
                                                    {appt.is_urgent && (
                                                        <Badge
                                                            variant="destructive"
                                                            className="text-[10px]"
                                                        >
                                                            Urgenza
                                                        </Badge>
                                                    )}
                                                </div>

                                                {appt.notes && (
                                                    <p className="mt-2 rounded bg-muted/60 px-2 py-1 text-[11px] text-muted-foreground">
                                                        {appt.notes}
                                                    </p>
                                                )}

                                                {appt.status !== 'completed' &&
                                                    appt.status !==
                                                        'cancelled' && (
                                                        <div className="mt-3 flex flex-wrap gap-1.5 border-t border-border pt-2.5">
                                                            {(appt.status ===
                                                                'scheduled' ||
                                                                appt.status ===
                                                                    'confirmed') && (
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="h-7 px-2 text-[11px]"
                                                                    onClick={() =>
                                                                        transitionStatus(
                                                                            appt.id,
                                                                            'waiting_room',
                                                                        )
                                                                    }
                                                                >
                                                                    <UserCheck className="mr-1 size-3 text-amber-600" />
                                                                    Arrivato
                                                                </Button>
                                                            )}
                                                            {appt.status ===
                                                                'waiting_room' && (
                                                                <Button
                                                                    size="sm"
                                                                    className="h-7 bg-teal-600 px-2 text-[11px] text-white hover:bg-teal-700"
                                                                    onClick={() =>
                                                                        transitionStatus(
                                                                            appt.id,
                                                                            'in_chair',
                                                                        )
                                                                    }
                                                                >
                                                                    In poltrona
                                                                </Button>
                                                            )}
                                                            {appt.status ===
                                                                'in_chair' && (
                                                                <Button
                                                                    size="sm"
                                                                    className="h-7 bg-emerald-600 px-2 text-[11px] text-white hover:bg-emerald-700"
                                                                    onClick={() =>
                                                                        transitionStatus(
                                                                            appt.id,
                                                                            'completed',
                                                                        )
                                                                    }
                                                                >
                                                                    <CheckCircle2 className="mr-1 size-3" />
                                                                    Completa
                                                                </Button>
                                                            )}
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                className="ml-auto h-7 px-2 text-[11px] text-muted-foreground hover:text-destructive"
                                                                onClick={() =>
                                                                    transitionStatus(
                                                                        appt.id,
                                                                        'cancelled',
                                                                    )
                                                                }
                                                            >
                                                                <XCircle className="size-3.5" />
                                                            </Button>
                                                        </div>
                                                    )}
                                            </div>
                                        ))
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>

                    <div className="space-y-4">
                        <Card>
                            <CardHeader className="pb-3">
                                <div className="flex items-center justify-between">
                                    <CardTitle className="text-sm">
                                        Sala d&apos;Attesa Live
                                    </CardTitle>
                                    <Badge
                                        variant={
                                            waitingRoomAppointments.length > 0
                                                ? 'default'
                                                : 'secondary'
                                        }
                                        className={
                                            waitingRoomAppointments.length > 0
                                                ? 'bg-amber-500 text-white'
                                                : ''
                                        }
                                    >
                                        {waitingRoomAppointments.length}
                                    </Badge>
                                </div>
                                <CardDescription className="text-xs">
                                    Sincronizzata con l&apos;App del Dottore.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-2.5">
                                {waitingRoomAppointments.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessun paziente in attesa al momento.
                                    </p>
                                ) : (
                                    waitingRoomAppointments.map((item) => (
                                        <div
                                            key={item.id}
                                            className="rounded-lg border border-amber-200 bg-amber-50/70 p-2.5 dark:border-amber-800 dark:bg-amber-950/30"
                                        >
                                            <div className="flex items-center justify-between text-xs font-semibold">
                                                <span>{item.patient_name}</span>
                                                <span>{item.start_time}</span>
                                            </div>
                                            <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                {item.doctor_name} ·{' '}
                                                {item.chair_name}
                                            </p>
                                            {item.checked_in_at && (
                                                <p className="mt-1 text-[10px] text-amber-800 dark:text-amber-300">
                                                    Check-in ore{' '}
                                                    {item.checked_in_at}
                                                </p>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-3">
                                <div className="flex items-center justify-between">
                                    <CardTitle className="text-sm">
                                        Lista d&apos;Attesa Anti-Buchi
                                    </CardTitle>
                                    <Badge variant="outline">
                                        {waitlist.length}
                                    </Badge>
                                </div>
                                <CardDescription className="text-xs">
                                    Pazienti pronti a riempire eventuali
                                    disdette.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-2.5">
                                {waitlist.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessun paziente in lista d&apos;attesa.
                                    </p>
                                ) : (
                                    waitlist.map((entry) => (
                                        <div
                                            key={entry.id}
                                            className="rounded-lg border border-border p-2.5 text-xs"
                                        >
                                            <div className="flex items-center justify-between gap-2 font-medium">
                                                <span>
                                                    {entry.patient_name}
                                                </span>
                                                <Badge
                                                    variant="secondary"
                                                    className="text-[10px]"
                                                >
                                                    {
                                                        entry.preferred_time_window
                                                    }
                                                </Badge>
                                            </div>
                                            <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                {entry.service_name}
                                            </p>
                                            {entry.patient_phone && (
                                                <p className="mt-1 inline-flex items-center gap-1 text-[11px] text-teal-700 dark:text-teal-400">
                                                    <PhoneCall className="size-3" />
                                                    {entry.patient_phone}
                                                </p>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

ReceptionAgenda.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Agenda Live', href: '/agenda' },
    ],
};
