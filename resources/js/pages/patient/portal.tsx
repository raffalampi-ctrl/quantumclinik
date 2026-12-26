import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarDays,
    CalendarPlus,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Clock,
    CreditCard,
    FileText,
    Loader2,
    Lock,
    LogOut,
    Printer,
    RefreshCw,
    ShieldCheck,
    Stethoscope,
    XCircle,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import {
    PatientPortalExtras,
    type PortalConsent,
    type PortalInstallmentPlan,
    type PortalPrescription,
    type PortalSecureMessage,
} from '@/components/patient-portal-extras';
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

type BookableService = {
    id: number;
    name: string;
    duration_minutes: number;
    default_price_cents: number;
    is_emergency_eligible: boolean;
    color_hex: string;
    doctors: { id: number; name: string }[];
};

type PortalAppointment = {
    id: number;
    starts_at: string;
    ends_at: string;
    date_iso: string;
    time_label: string;
    duration_minutes: number;
    service_id: number;
    service_name: string;
    service_color: string;
    doctor_id: number;
    doctor_name: string;
    status: string;
    status_label: string;
    source_label: string;
    is_urgent: boolean;
    notes: string | null;
    is_upcoming: boolean;
    can_modify: boolean;
};

type SlotOption = {
    starts_at: string;
    ends_at: string;
    date_iso: string;
    date_label: string;
    time_label: string;
    doctor_id: number;
    doctor_name: string;
    chair_id: number;
    chair_name: string;
    is_emergency_slot: boolean;
};

type PortalProps = {
    clinic: {
        name: string;
        city: string | null;
        phone_landline: string | null;
        iban: string | null;
        logo_url: string | null;
        stripe_connect_enabled: boolean;
    };
    patient: {
        id: number;
        first_name: string;
        full_name: string;
        fiscal_code: string | null;
        email: string | null;
        sts_opposition: boolean;
        privacy_accepted: boolean;
    };
    summary: {
        total_planned_cents: number;
        total_paid_cents: number;
        balance_due_cents: number;
        deductible_730_cents: number;
    };
    defaultBookingDate: string;
    bookableServices: BookableService[];
    appointments: PortalAppointment[];
    treatmentPlans: {
        id: number;
        title: string;
        status: string;
        doctor_name: string | null;
        total_cents: number;
        items: {
            id: number;
            tooth_fdi: string | null;
            title: string;
            price_cents: number;
            status: string;
        }[];
    }[];
    payments: {
        id: number;
        amount_cents: number;
        method: string;
        method_label: string;
        is_traceable: boolean;
        sts_status: string;
        reconciliation_status: string;
        paid_at: string;
        receipt_reference: string | null;
        notes: string | null;
    }[];
    digitalConsents?: PortalConsent[];
    prescriptions?: PortalPrescription[];
    installmentPlans?: PortalInstallmentPlan[];
    secureMessages?: PortalSecureMessage[];
    checkInUrl: string;
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

function buildQuickDates(
    startIso: string,
    count = 6,
): { iso: string; label: string }[] {
    const out: { iso: string; label: string }[] = [];
    const cursor = new Date(`${startIso}T12:00:00`);

    while (out.length < count) {
        if (cursor.getDay() !== 0) {
            const iso = cursor.toISOString().slice(0, 10);
            const label = cursor.toLocaleDateString('it-IT', {
                weekday: 'short',
                day: '2-digit',
                month: 'short',
            });
            out.push({ iso, label });
        }
        cursor.setDate(cursor.getDate() + 1);
    }

    return out;
}

export default function PatientPortal({
    clinic,
    patient,
    summary,
    defaultBookingDate,
    bookableServices,
    appointments,
    treatmentPlans,
    payments,
    digitalConsents = [],
    prescriptions = [],
    installmentPlans = [],
    secureMessages = [],
    checkInUrl,
}: PortalProps) {
    const [payOpen, setPayOpen] = useState(false);
    const [agendaFilter, setAgendaFilter] = useState<'upcoming' | 'all'>(
        'upcoming',
    );
    const [selectedAgendaDay, setSelectedAgendaDay] = useState<string | null>(
        null,
    );
    const [calendarMonth, setCalendarMonth] = useState<Date>(() => {
        const d = new Date(`${defaultBookingDate}T12:00:00`);
        return new Date(d.getFullYear(), d.getMonth(), 1);
    });

    // Booking state
    const [selectedServiceId, setSelectedServiceId] = useState<string>(
        bookableServices[0] ? String(bookableServices[0].id) : '',
    );
    const [selectedDoctorId, setSelectedDoctorId] = useState<string>('');
    const [selectedDate, setSelectedDate] =
        useState<string>(defaultBookingDate);
    const [isUrgent, setIsUrgent] = useState(false);
    const [slots, setSlots] = useState<SlotOption[]>([]);
    const [loadingSlots, setLoadingSlots] = useState(false);
    const [selectedSlot, setSelectedSlot] = useState<SlotOption | null>(null);
    const [bookingNotes, setBookingNotes] = useState('');
    const [bookingBusy, setBookingBusy] = useState(false);

    // Reschedule modal state
    const [rescheduleTarget, setRescheduleTarget] =
        useState<PortalAppointment | null>(null);
    const [rescheduleDate, setRescheduleDate] =
        useState<string>(defaultBookingDate);
    const [rescheduleSlots, setRescheduleSlots] = useState<SlotOption[]>([]);
    const [loadingRescheduleSlots, setLoadingRescheduleSlots] = useState(false);
    const [selectedRescheduleSlot, setSelectedRescheduleSlot] =
        useState<SlotOption | null>(null);

    const quickDates = useMemo(
        () => buildQuickDates(defaultBookingDate, 6),
        [defaultBookingDate],
    );

    const activeService = useMemo(
        () =>
            bookableServices.find((s) => String(s.id) === selectedServiceId) ??
            null,
        [bookableServices, selectedServiceId],
    );

    const upcomingAppointments = useMemo(
        () =>
            appointments
                .filter((a) => a.is_upcoming)
                .sort((a, b) => a.starts_at.localeCompare(b.starts_at)),
        [appointments],
    );

    const appointmentsByDate = useMemo(() => {
        const map: Record<string, PortalAppointment[]> = {};
        for (const appt of appointments) {
            if (!map[appt.date_iso]) {
                map[appt.date_iso] = [];
            }
            map[appt.date_iso].push(appt);
        }
        return map;
    }, [appointments]);

    const calendarCells = useMemo(() => {
        const year = calendarMonth.getFullYear();
        const month = calendarMonth.getMonth();
        const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7; // 0 = Lun
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const cells: ({ iso: string; day: number } | null)[] = [];

        for (let i = 0; i < firstWeekday; i++) {
            cells.push(null);
        }
        for (let day = 1; day <= daysInMonth; day++) {
            const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            cells.push({ iso, day });
        }
        return cells;
    }, [calendarMonth]);

    const visibleAppointments = useMemo(() => {
        if (selectedAgendaDay) {
            return appointmentsByDate[selectedAgendaDay] ?? [];
        }
        return agendaFilter === 'upcoming'
            ? upcomingAppointments
            : appointments;
    }, [
        selectedAgendaDay,
        appointmentsByDate,
        agendaFilter,
        upcomingAppointments,
        appointments,
    ]);

    const loadAvailableSlots = useCallback(async () => {
        if (!selectedServiceId || !selectedDate) {
            setSlots([]);
            return;
        }
        setLoadingSlots(true);
        setSelectedSlot(null);
        try {
            const params = new URLSearchParams({
                service_id: selectedServiceId,
                date: selectedDate,
                days: '1',
                is_urgent: isUrgent ? '1' : '0',
            });
            if (selectedDoctorId) {
                params.set('doctor_id', selectedDoctorId);
            }
            const response = await fetch(
                `/portale/slots?${params.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );
            if (!response.ok) {
                setSlots([]);
                return;
            }
            const payload = (await response.json()) as { slots?: SlotOption[] };
            setSlots(payload.slots ?? []);
        } catch {
            setSlots([]);
        } finally {
            setLoadingSlots(false);
        }
    }, [selectedServiceId, selectedDate, selectedDoctorId, isUrgent]);

    useEffect(() => {
        void loadAvailableSlots();
    }, [loadAvailableSlots]);

    const loadRescheduleSlots = useCallback(
        async (target: PortalAppointment, dateIso: string) => {
            setLoadingRescheduleSlots(true);
            setSelectedRescheduleSlot(null);
            try {
                const params = new URLSearchParams({
                    service_id: String(target.service_id),
                    date: dateIso,
                    days: '1',
                });
                const response = await fetch(
                    `/portale/slots?${params.toString()}`,
                    {
                        headers: { Accept: 'application/json' },
                    },
                );
                if (!response.ok) {
                    setRescheduleSlots([]);
                    return;
                }
                const payload = (await response.json()) as {
                    slots?: SlotOption[];
                };
                setRescheduleSlots(payload.slots ?? []);
            } catch {
                setRescheduleSlots([]);
            } finally {
                setLoadingRescheduleSlots(false);
            }
        },
        [],
    );

    useEffect(() => {
        if (rescheduleTarget) {
            void loadRescheduleSlots(rescheduleTarget, rescheduleDate);
        }
    }, [rescheduleTarget, rescheduleDate, loadRescheduleSlots]);

    const confirmBooking = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedSlot || !selectedServiceId) {
            toast.error('Seleziona un orario disponibile prima di confermare.');
            return;
        }
        setBookingBusy(true);
        router.post(
            '/portale/appointments',
            {
                service_id: Number(selectedServiceId),
                doctor_id: selectedSlot.doctor_id,
                chair_id: selectedSlot.chair_id,
                starts_at: selectedSlot.starts_at,
                is_urgent: isUrgent,
                notes: bookingNotes,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        'Visita prenotata! La vedi subito nella tua agenda.',
                    );
                    setSelectedSlot(null);
                    setBookingNotes('');
                    setAgendaFilter('upcoming');
                    void loadAvailableSlots();
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    toast.error(
                        first ?? 'Impossibile completare la prenotazione.',
                    );
                    void loadAvailableSlots();
                },
                onFinish: () => setBookingBusy(false),
            },
        );
    };

    const confirmReschedule = () => {
        if (!rescheduleTarget || !selectedRescheduleSlot) {
            return;
        }
        router.patch(
            `/portale/appointments/${rescheduleTarget.id}/reschedule`,
            {
                starts_at: selectedRescheduleSlot.starts_at,
                doctor_id: selectedRescheduleSlot.doctor_id,
                chair_id: selectedRescheduleSlot.chair_id,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Appuntamento spostato con successo!');
                    setRescheduleTarget(null);
                    void loadAvailableSlots();
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    toast.error(first ?? 'Slot non più disponibile.');
                },
            },
        );
    };

    const cancelAppointment = (appt: PortalAppointment) => {
        router.patch(
            `/portale/appointments/${appt.id}/cancel`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Visita disdetta. Lo slot è stato liberato.');
                    void loadAvailableSlots();
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    toast.error(
                        first ?? 'Impossibile disdire la visita online.',
                    );
                },
            },
        );
    };

    const payForm = useForm({
        amount_eur:
            summary.balance_due_cents > 0
                ? (summary.balance_due_cents / 100).toFixed(2)
                : '50.00',
        treatment_plan_id: treatmentPlans[0]
            ? String(treatmentPlans[0].id)
            : '',
        card_last4: '4242',
    });

    const submitPayment = (event: FormEvent) => {
        event.preventDefault();
        payForm.post('/portale/pay', {
            preserveScroll: true,
            onSuccess: () => {
                setPayOpen(false);
                toast.success(
                    'Pagamento Stripe Connect completato e ricevuta emessa!',
                );
            },
        });
    };

    const toggleSts = () => {
        router.post(
            '/portale/sts-opposition',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Preferenza Sistema Tessera Sanitaria salvata',
                    ),
            },
        );
    };

    return (
        <div className="relative min-h-svh text-foreground">
            <div aria-hidden="true" className="quantum-backdrop" />
            <Head title={`Area Paziente · ${clinic.name}`} />

            <div className="relative z-10">
                <header className="sticky top-0 z-30 border-b border-border/70 bg-background/65 backdrop-blur-xl">
                    <div className="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4">
                        <div className="flex items-center gap-3">
                            {clinic.logo_url ? (
                                <img
                                    src={clinic.logo_url}
                                    alt={clinic.name}
                                    className="h-9 max-w-[120px] rounded-lg border border-border bg-white object-contain p-0.5"
                                />
                            ) : (
                                <div className="quantum-icon-3d size-9 bg-gradient-to-br from-teal-500 to-cyan-700 text-xs font-bold text-white">
                                    QC
                                </div>
                            )}
                            <div className="leading-tight">
                                <p className="text-sm font-bold">
                                    {clinic.name}
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    Area Paziente · {patient.full_name}
                                </p>
                            </div>
                        </div>

                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() => router.post('/portale/logout')}
                        >
                            <LogOut className="mr-1.5 size-4" />
                            Esci
                        </Button>
                    </div>
                </header>

                <main className="mx-auto max-w-5xl space-y-6 px-4 py-6">
                    {/* Summary Banner */}
                    <section className="rounded-2xl border border-teal-400/25 bg-gradient-to-br from-teal-800/95 via-teal-900/95 to-slate-900/95 p-6 text-white shadow-xl backdrop-blur-xl">
                        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <p className="text-xs text-teal-200">
                                    Benvenuto nella tua cartella personale
                                </p>
                                <h1 className="mt-1 text-2xl font-bold">
                                    Ciao {patient.first_name}
                                </h1>
                                {patient.fiscal_code && (
                                    <p className="mt-0.5 font-mono text-xs text-teal-100">
                                        CF: {patient.fiscal_code}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    asChild
                                    size="sm"
                                    className="bg-white text-teal-900 hover:bg-teal-50"
                                >
                                    <a href="#prenota-visita">
                                        <CalendarPlus className="mr-1.5 size-4" />
                                        Prenota Visita
                                    </a>
                                </Button>

                                <Button
                                    asChild
                                    size="sm"
                                    variant="outline"
                                    className="border-white/30 bg-white/15 text-white hover:bg-white/25 hover:text-white"
                                >
                                    <a href={checkInUrl}>
                                        <FileText className="mr-1.5 size-3.5" />
                                        Aggiorna Anamnesi
                                    </a>
                                </Button>

                                {clinic.stripe_connect_enabled && (
                                    <Dialog
                                        open={payOpen}
                                        onOpenChange={setPayOpen}
                                    >
                                        <DialogTrigger asChild>
                                            <Button
                                                size="sm"
                                                className="bg-emerald-400 text-slate-950 hover:bg-emerald-300"
                                            >
                                                <CreditCard className="mr-1.5 size-4" />
                                                Paga Online (Stripe)
                                            </Button>
                                        </DialogTrigger>
                                        <DialogContent className="sm:max-w-md">
                                            <DialogHeader>
                                                <DialogTitle>
                                                    Pagamento Diretto allo
                                                    Studio
                                                </DialogTitle>
                                                <DialogDescription className="text-xs">
                                                    Pagamento tracciabile via{' '}
                                                    <strong>
                                                        Stripe Connect
                                                    </strong>{' '}
                                                    accreditato direttamente sul
                                                    conto di {clinic.name}{' '}
                                                    (detraibile al 19% nel 730).
                                                </DialogDescription>
                                            </DialogHeader>

                                            <form
                                                onSubmit={submitPayment}
                                                className="space-y-4"
                                            >
                                                <div className="grid gap-1.5">
                                                    <Label>Importo (€)</Label>
                                                    <Input
                                                        type="number"
                                                        step="0.01"
                                                        min="1"
                                                        value={
                                                            payForm.data
                                                                .amount_eur
                                                        }
                                                        onChange={(e) =>
                                                            payForm.setData(
                                                                'amount_eur',
                                                                e.target.value,
                                                            )
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            payForm.errors
                                                                .amount_eur
                                                        }
                                                    />
                                                </div>

                                                {treatmentPlans.length > 0 && (
                                                    <div className="grid gap-1.5">
                                                        <Label>
                                                            Piano di cura
                                                        </Label>
                                                        <select
                                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                            value={
                                                                payForm.data
                                                                    .treatment_plan_id
                                                            }
                                                            onChange={(e) =>
                                                                payForm.setData(
                                                                    'treatment_plan_id',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                        >
                                                            {treatmentPlans.map(
                                                                (p) => (
                                                                    <option
                                                                        key={
                                                                            p.id
                                                                        }
                                                                        value={
                                                                            p.id
                                                                        }
                                                                    >
                                                                        {
                                                                            p.title
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                    </div>
                                                )}

                                                <div className="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
                                                    <p className="flex items-center gap-1.5 font-semibold">
                                                        <Lock className="size-3.5" />
                                                        Stripe Connect Sandbox
                                                        Locale · PSD2 SCA
                                                    </p>
                                                    <p className="mt-1 opacity-85">
                                                        Carta test •••• 4242 ·
                                                        Riconciliazione
                                                        immediata + ricevuta
                                                        sanitaria PDF conforme
                                                        B2C.
                                                    </p>
                                                </div>

                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        payForm.processing
                                                    }
                                                    className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                                >
                                                    Conferma Pagamento di €
                                                    {payForm.data.amount_eur}
                                                </Button>
                                            </form>
                                        </DialogContent>
                                    </Dialog>
                                )}
                            </div>
                        </div>

                        <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div className="rounded-xl bg-white/10 p-3 backdrop-blur-sm">
                                <p className="text-[11px] text-teal-100">
                                    Prossime Visite
                                </p>
                                <p className="mt-1 text-lg font-bold tabular-nums">
                                    {upcomingAppointments.length}
                                </p>
                            </div>
                            <div className="rounded-xl bg-emerald-400/20 p-3 backdrop-blur-sm">
                                <p className="text-[11px] text-emerald-100">
                                    Già Pagato
                                </p>
                                <p className="mt-1 text-lg font-bold tabular-nums">
                                    {formatEur(summary.total_paid_cents)}
                                </p>
                            </div>
                            <div className="rounded-xl bg-amber-400/20 p-3 backdrop-blur-sm">
                                <p className="text-[11px] text-amber-100">
                                    Residuo da Saldare
                                </p>
                                <p className="mt-1 text-lg font-bold tabular-nums">
                                    {formatEur(summary.balance_due_cents)}
                                </p>
                            </div>
                            <div className="rounded-xl bg-white/10 p-3 backdrop-blur-sm">
                                <p className="text-[11px] text-teal-100">
                                    Detraibile 730 (19%)
                                </p>
                                <p className="mt-1 text-lg font-bold tabular-nums">
                                    {formatEur(summary.deductible_730_cents)}
                                </p>
                            </div>
                        </div>
                    </section>

                    {/* AGENDA & PRENOTAZIONI ONLINE PAZIENTE */}
                    <div
                        id="prenota-visita"
                        className="grid gap-5 lg:grid-cols-[1.1fr_0.9fr]"
                    >
                        {/* Booking Online Self-Service */}
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <span className="quantum-icon-3d size-8 bg-gradient-to-br from-teal-400 to-cyan-600 text-white">
                                        <CalendarPlus className="size-4" />
                                    </span>
                                    Prenota una Nuova Visita Online
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Disponibilità reale sincronizzata in tempo
                                    reale con l&apos;agenda dei medici e delle
                                    poltrone di {clinic.name}.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {bookableServices.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessuna prestazione prenotabile online
                                        configurata al momento. Contatta lo
                                        studio al{' '}
                                        {clinic.phone_landline ?? 'telefono'}.
                                    </p>
                                ) : (
                                    <form
                                        onSubmit={confirmBooking}
                                        className="space-y-4"
                                    >
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-1.5">
                                                <Label
                                                    htmlFor="portal-service"
                                                    className="text-xs"
                                                >
                                                    1. Prestazione
                                                </Label>
                                                <select
                                                    id="portal-service"
                                                    value={selectedServiceId}
                                                    onChange={(e) => {
                                                        setSelectedServiceId(
                                                            e.target.value,
                                                        );
                                                        setSelectedDoctorId('');
                                                    }}
                                                    className="h-9 rounded-lg border border-input bg-background/80 px-3 text-xs font-medium"
                                                >
                                                    {bookableServices.map(
                                                        (service) => (
                                                            <option
                                                                key={service.id}
                                                                value={
                                                                    service.id
                                                                }
                                                            >
                                                                {service.name} (
                                                                {
                                                                    service.duration_minutes
                                                                }{' '}
                                                                min ·{' '}
                                                                {formatEur(
                                                                    service.default_price_cents,
                                                                )}
                                                                )
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>

                                            <div className="grid gap-1.5">
                                                <Label
                                                    htmlFor="portal-doctor"
                                                    className="text-xs"
                                                >
                                                    2. Dottore preferito
                                                </Label>
                                                <select
                                                    id="portal-doctor"
                                                    value={selectedDoctorId}
                                                    onChange={(e) =>
                                                        setSelectedDoctorId(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="h-9 rounded-lg border border-input bg-background/80 px-3 text-xs"
                                                >
                                                    <option value="">
                                                        Primo medico disponibile
                                                    </option>
                                                    {(
                                                        activeService?.doctors ??
                                                        []
                                                    ).map((doc) => (
                                                        <option
                                                            key={doc.id}
                                                            value={doc.id}
                                                        >
                                                            {doc.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>

                                        {/* Quick date chips + custom date picker */}
                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between gap-2">
                                                <Label
                                                    htmlFor="portal-date"
                                                    className="text-xs"
                                                >
                                                    3. Scegli il giorno
                                                </Label>
                                                <Input
                                                    id="portal-date"
                                                    type="date"
                                                    value={selectedDate}
                                                    min={new Date()
                                                        .toISOString()
                                                        .slice(0, 10)}
                                                    onChange={(e) =>
                                                        setSelectedDate(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="h-8 w-40 text-xs"
                                                />
                                            </div>
                                            <div className="flex flex-wrap gap-1.5">
                                                {quickDates.map((d) => (
                                                    <button
                                                        key={d.iso}
                                                        type="button"
                                                        onClick={() =>
                                                            setSelectedDate(
                                                                d.iso,
                                                            )
                                                        }
                                                        className={`rounded-lg border px-2.5 py-1 text-xs font-medium capitalize transition ${
                                                            selectedDate ===
                                                            d.iso
                                                                ? 'border-teal-500 bg-teal-600 text-white shadow-sm'
                                                                : 'border-border bg-background/60 hover:border-teal-400/60'
                                                        }`}
                                                    >
                                                        {d.label}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>

                                        {activeService?.is_emergency_eligible && (
                                            <label className="flex cursor-pointer items-center gap-2 rounded-lg border border-amber-500/35 bg-amber-500/10 px-3 py-2 text-xs">
                                                <input
                                                    type="checkbox"
                                                    checked={isUrgent}
                                                    onChange={(e) =>
                                                        setIsUrgent(
                                                            e.target.checked,
                                                        )
                                                    }
                                                    className="size-3.5 accent-amber-600"
                                                />
                                                <AlertTriangle className="size-3.5 text-amber-600 dark:text-amber-400" />
                                                <span>
                                                    Ho dolore acuto / urgenza
                                                    (mostra anche gli slot
                                                    riservati alle urgenze)
                                                </span>
                                            </label>
                                        )}

                                        {/* Available Time Slots */}
                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs font-medium">
                                                    4. Orari disponibili (
                                                    {slots.length})
                                                </span>
                                                {loadingSlots && (
                                                    <span className="inline-flex items-center gap-1 text-[11px] text-muted-foreground">
                                                        <Loader2 className="size-3 animate-spin" />
                                                        Verifica agenda...
                                                    </span>
                                                )}
                                            </div>

                                            {!loadingSlots &&
                                            slots.length === 0 ? (
                                                <div className="rounded-xl border border-dashed border-border bg-muted/30 p-4 text-center text-xs text-muted-foreground">
                                                    Nessuno slot libero in
                                                    questa data. Prova un altro
                                                    giorno qui sopra.
                                                </div>
                                            ) : (
                                                <div className="grid max-h-48 grid-cols-3 gap-2 overflow-y-auto pr-1 sm:grid-cols-4">
                                                    {slots.map((slot) => {
                                                        const isSelected =
                                                            selectedSlot?.starts_at ===
                                                                slot.starts_at &&
                                                            selectedSlot?.doctor_id ===
                                                                slot.doctor_id;

                                                        return (
                                                            <button
                                                                key={`${slot.starts_at}-${slot.doctor_id}-${slot.chair_id}`}
                                                                type="button"
                                                                onClick={() =>
                                                                    setSelectedSlot(
                                                                        slot,
                                                                    )
                                                                }
                                                                className={`flex flex-col items-center rounded-xl border px-2 py-2 text-center transition ${
                                                                    isSelected
                                                                        ? 'border-teal-500 bg-teal-600 text-white shadow-md'
                                                                        : 'border-border bg-background/70 hover:-translate-y-0.5 hover:border-teal-400'
                                                                }`}
                                                            >
                                                                <span className="text-sm font-bold tabular-nums">
                                                                    {
                                                                        slot.time_label
                                                                    }
                                                                </span>
                                                                <span
                                                                    className={`max-w-full truncate text-[10px] ${
                                                                        isSelected
                                                                            ? 'text-teal-100'
                                                                            : 'text-muted-foreground'
                                                                    }`}
                                                                >
                                                                    {
                                                                        slot.doctor_name
                                                                    }
                                                                </span>
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                            )}
                                        </div>

                                        <div className="grid gap-1.5">
                                            <Label
                                                htmlFor="portal-notes"
                                                className="text-xs"
                                            >
                                                Note per il dottore (opzionale)
                                            </Label>
                                            <Input
                                                id="portal-notes"
                                                placeholder="Es. Sensibilità al freddo o controllo periodico..."
                                                value={bookingNotes}
                                                onChange={(e) =>
                                                    setBookingNotes(
                                                        e.target.value,
                                                    )
                                                }
                                                className="h-9 text-xs"
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={
                                                !selectedSlot || bookingBusy
                                            }
                                            className="w-full rounded-xl bg-teal-600 text-white hover:bg-teal-700"
                                        >
                                            <CalendarPlus className="mr-1.5 size-4" />
                                            {selectedSlot
                                                ? `Conferma Visita · ${selectedSlot.date_label} alle ${selectedSlot.time_label}`
                                                : 'Seleziona un orario per prenotare'}
                                        </Button>
                                    </form>
                                )}
                            </CardContent>
                        </Card>

                        {/* Personal Appointment Agenda */}
                        <Card>
                            <CardHeader className="pb-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <span className="quantum-icon-3d size-8 bg-gradient-to-br from-sky-400 to-indigo-600 text-white">
                                            <CalendarDays className="size-4" />
                                        </span>
                                        La Mia Agenda Visite
                                    </CardTitle>
                                    <div className="inline-flex gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                agendaFilter === 'upcoming'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            className="h-7 px-2.5 text-xs"
                                            onClick={() =>
                                                setAgendaFilter('upcoming')
                                            }
                                        >
                                            Prossime (
                                            {upcomingAppointments.length})
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                agendaFilter === 'all'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            className="h-7 px-2.5 text-xs"
                                            onClick={() =>
                                                setAgendaFilter('all')
                                            }
                                        >
                                            Tutte ({appointments.length})
                                        </Button>
                                    </div>
                                </div>
                                <CardDescription className="text-xs">
                                    Puoi spostare o disdire una visita online
                                    fino a 2 ore prima dell&apos;orario
                                    prenotato.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4 px-6">
                                {/* Mini-Calendario Mensile Visite del Paziente */}
                                <div className="rounded-xl border border-border/80 bg-background/55 p-3">
                                    <div className="mb-2 flex items-center justify-between">
                                        <span className="text-xs font-semibold capitalize">
                                            {calendarMonth.toLocaleDateString(
                                                'it-IT',
                                                {
                                                    month: 'long',
                                                    year: 'numeric',
                                                },
                                            )}
                                        </span>
                                        <div className="inline-flex items-center gap-1">
                                            {selectedAgendaDay && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedAgendaDay(
                                                            null,
                                                        )
                                                    }
                                                    className="mr-1 rounded-md bg-teal-500/15 px-2 py-0.5 text-[10px] font-medium text-teal-700 hover:bg-teal-500/25 dark:text-teal-300"
                                                >
                                                    Mostra tutti
                                                </button>
                                            )}
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                className="size-6"
                                                onClick={() =>
                                                    setCalendarMonth(
                                                        (prev) =>
                                                            new Date(
                                                                prev.getFullYear(),
                                                                prev.getMonth() -
                                                                    1,
                                                                1,
                                                            ),
                                                    )
                                                }
                                            >
                                                <ChevronLeft className="size-3.5" />
                                            </Button>
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                className="size-6"
                                                onClick={() =>
                                                    setCalendarMonth(
                                                        (prev) =>
                                                            new Date(
                                                                prev.getFullYear(),
                                                                prev.getMonth() +
                                                                    1,
                                                                1,
                                                            ),
                                                    )
                                                }
                                            >
                                                <ChevronRight className="size-3.5" />
                                            </Button>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-7 gap-1 text-center text-[10px] font-medium text-muted-foreground">
                                        {[
                                            'Lun',
                                            'Mar',
                                            'Mer',
                                            'Gio',
                                            'Ven',
                                            'Sab',
                                            'Dom',
                                        ].map((d) => (
                                            <span key={d} className="py-0.5">
                                                {d}
                                            </span>
                                        ))}
                                    </div>

                                    <div className="mt-1 grid grid-cols-7 gap-1 text-center text-xs">
                                        {calendarCells.map((cell, idx) => {
                                            if (!cell) {
                                                return (
                                                    <span
                                                        key={`empty-${idx}`}
                                                        className="h-8"
                                                    />
                                                );
                                            }
                                            const dayAppts =
                                                appointmentsByDate[cell.iso] ??
                                                [];
                                            const hasUpcoming = dayAppts.some(
                                                (a) => a.is_upcoming,
                                            );
                                            const hasAny = dayAppts.length > 0;
                                            const isSelectedDay =
                                                selectedAgendaDay === cell.iso;

                                            return (
                                                <button
                                                    key={cell.iso}
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedAgendaDay(
                                                            isSelectedDay
                                                                ? null
                                                                : cell.iso,
                                                        )
                                                    }
                                                    className={`relative flex h-8 flex-col items-center justify-center rounded-lg text-[11px] font-medium transition ${
                                                        isSelectedDay
                                                            ? 'bg-teal-600 text-white shadow-sm'
                                                            : hasUpcoming
                                                              ? 'border border-teal-500/50 bg-teal-500/15 font-bold text-teal-800 hover:bg-teal-500/25 dark:text-teal-200'
                                                              : hasAny
                                                                ? 'border border-border bg-muted/60 text-foreground hover:bg-muted'
                                                                : 'text-muted-foreground hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <span>{cell.day}</span>
                                                    {hasAny && (
                                                        <span
                                                            className={`mt-0.5 size-1.5 rounded-full ${
                                                                isSelectedDay
                                                                    ? 'bg-white'
                                                                    : hasUpcoming
                                                                      ? 'bg-teal-500'
                                                                      : 'bg-slate-400'
                                                            }`}
                                                        />
                                                    )}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <div className="max-h-[300px] space-y-2.5 overflow-y-auto">
                                    {visibleAppointments.length === 0 ? (
                                        <div className="rounded-xl border border-dashed border-border p-6 text-center text-xs text-muted-foreground">
                                            {agendaFilter === 'upcoming'
                                                ? 'Nessuna visita futura in agenda. Prenota subito dal pannello qui accanto!'
                                                : 'Nessun appuntamento registrato.'}
                                        </div>
                                    ) : (
                                        visibleAppointments.map((appt) => {
                                            const dt = new Date(appt.starts_at);
                                            const dayNum =
                                                dt.toLocaleDateString('it-IT', {
                                                    day: '2-digit',
                                                });
                                            const monthShort =
                                                dt.toLocaleDateString('it-IT', {
                                                    month: 'short',
                                                });

                                            return (
                                                <div
                                                    key={appt.id}
                                                    className="flex flex-col gap-3 rounded-xl border border-border/80 bg-background/60 p-3 text-xs backdrop-blur-sm"
                                                >
                                                    <div className="flex items-start gap-3">
                                                        <div
                                                            className="flex w-12 shrink-0 flex-col items-center justify-center rounded-xl py-1.5 text-white shadow-sm"
                                                            style={{
                                                                backgroundColor:
                                                                    appt.service_color ||
                                                                    '#0d9488',
                                                            }}
                                                        >
                                                            <span className="text-base leading-none font-bold">
                                                                {dayNum}
                                                            </span>
                                                            <span className="mt-0.5 text-[10px] uppercase opacity-90">
                                                                {monthShort}
                                                            </span>
                                                        </div>

                                                        <div className="min-w-0 flex-1 space-y-1">
                                                            <div className="flex flex-wrap items-center justify-between gap-1.5">
                                                                <p className="font-semibold">
                                                                    {
                                                                        appt.service_name
                                                                    }
                                                                </p>
                                                                <Badge
                                                                    variant={
                                                                        appt.status ===
                                                                        'cancelled'
                                                                            ? 'destructive'
                                                                            : appt.is_upcoming
                                                                              ? 'default'
                                                                              : 'secondary'
                                                                    }
                                                                    className="text-[10px]"
                                                                >
                                                                    {
                                                                        appt.status_label
                                                                    }
                                                                </Badge>
                                                            </div>
                                                            <p className="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-muted-foreground">
                                                                <span className="inline-flex items-center gap-1 font-medium text-foreground">
                                                                    <Clock className="size-3 text-teal-600" />
                                                                    {
                                                                        appt.time_label
                                                                    }{' '}
                                                                    (
                                                                    {
                                                                        appt.duration_minutes
                                                                    }{' '}
                                                                    min)
                                                                </span>
                                                                <span className="inline-flex items-center gap-1">
                                                                    <Stethoscope className="size-3" />
                                                                    {
                                                                        appt.doctor_name
                                                                    }
                                                                </span>
                                                            </p>
                                                            <p className="text-[11px] text-muted-foreground">
                                                                Prenotato via{' '}
                                                                {
                                                                    appt.source_label
                                                                }
                                                                {appt.notes
                                                                    ? ` · "${appt.notes}"`
                                                                    : ''}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    {appt.can_modify && (
                                                        <div className="flex items-center justify-end gap-2 border-t border-border/60 pt-2">
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 px-2.5 text-[11px]"
                                                                onClick={() => {
                                                                    setRescheduleTarget(
                                                                        appt,
                                                                    );
                                                                    setRescheduleDate(
                                                                        appt.date_iso,
                                                                    );
                                                                }}
                                                            >
                                                                <RefreshCw className="mr-1 size-3" />
                                                                Sposta
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                className="h-7 px-2.5 text-[11px] text-rose-600 hover:text-rose-700"
                                                                onClick={() =>
                                                                    cancelAppointment(
                                                                        appt,
                                                                    )
                                                                }
                                                            >
                                                                <XCircle className="mr-1 size-3" />
                                                                Disdici
                                                            </Button>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Payments Statement + Receipts */}
                    <Card>
                        <CardHeader className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <CreditCard className="size-4 text-teal-600" />
                                    Prospetto Pagamenti &amp; Ricevute Sanitarie
                                    ({payments.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Tutti i pagamenti POS, Bonifico e Stripe
                                    Connect sono tracciabili per il 730
                                    precompilato.
                                </CardDescription>
                            </div>
                            {clinic.iban && (
                                <span className="rounded-lg bg-muted px-2.5 py-1 font-mono text-[11px] text-muted-foreground">
                                    IBAN Studio: {clinic.iban}
                                </span>
                            )}
                        </CardHeader>
                        <CardContent className="space-y-2.5">
                            {payments.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nessun pagamento ancora registrato.
                                </p>
                            ) : (
                                payments.map((payment) => (
                                    <div
                                        key={payment.id}
                                        className="flex flex-col justify-between gap-3 rounded-xl border border-border/80 bg-background/50 p-3.5 text-xs sm:flex-row sm:items-center"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-sm font-bold">
                                                    {formatEur(
                                                        payment.amount_cents,
                                                    )}
                                                </span>
                                                <Badge variant="outline">
                                                    {payment.method_label}
                                                </Badge>
                                                {payment.is_traceable && (
                                                    <Badge className="bg-emerald-600 text-[10px] text-white">
                                                        Tracciato · Detraibile
                                                        730
                                                    </Badge>
                                                )}
                                                {payment.reconciliation_status ===
                                                    'reconciled' && (
                                                    <span className="inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-400">
                                                        <CheckCircle2 className="size-3.5" />
                                                        Contabilizzato
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-muted-foreground">
                                                {new Date(
                                                    payment.paid_at,
                                                ).toLocaleString('it-IT')}
                                                {payment.receipt_reference
                                                    ? ` · Rif. ${payment.receipt_reference}`
                                                    : ''}
                                            </p>
                                        </div>

                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`/portale/receipts/${payment.id}`}
                                            >
                                                <Printer className="mr-1.5 size-3.5" />
                                                Ricevuta PDF
                                            </Link>
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Treatment Plans */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ClipboardList className="size-4 text-teal-600" />
                                I miei Piani di Cura ({treatmentPlans.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 md:grid-cols-2">
                            {treatmentPlans.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Nessun piano di cura attivo.
                                </p>
                            ) : (
                                treatmentPlans.map((plan) => (
                                    <div
                                        key={plan.id}
                                        className="rounded-xl border border-border/80 bg-background/50 p-3 text-xs"
                                    >
                                        <div className="flex items-center justify-between font-semibold">
                                            <span>{plan.title}</span>
                                            <span>
                                                {formatEur(plan.total_cents)}
                                            </span>
                                        </div>
                                        <ul className="mt-2 space-y-1 text-muted-foreground">
                                            {plan.items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="flex justify-between"
                                                >
                                                    <span>
                                                        {item.tooth_fdi
                                                            ? `[#${item.tooth_fdi}] `
                                                            : ''}
                                                        {item.title}
                                                    </span>
                                                    <span>
                                                        {formatEur(
                                                            item.price_cents,
                                                        )}{' '}
                                                        ({item.status})
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Italian STS Opt-out control */}
                    <Card>
                        <CardContent className="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                            <div className="space-y-0.5 text-xs">
                                <p className="flex items-center gap-1.5 font-semibold">
                                    <ShieldCheck className="size-4 text-emerald-600" />
                                    Trasmissione Sistema Tessera Sanitaria (730
                                    Precompilato)
                                </p>
                                <p className="text-muted-foreground">
                                    {patient.sts_opposition
                                        ? 'Hai esercitato l’opposizione: le nuove spese non verranno trasmesse al Sistema TS.'
                                        : 'Invio attivo: le spese sanitarie tracciate verranno trasmesse entro il 31 gennaio per la detrazione 730.'}
                                </p>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={toggleSts}
                            >
                                {patient.sts_opposition
                                    ? 'Riattiva invio Sistema TS'
                                    : 'Esercita opposizione STS'}
                            </Button>
                        </CardContent>
                    </Card>

                    {/* Reschedule Appointment Modal */}
                    <Dialog
                        open={rescheduleTarget !== null}
                        onOpenChange={(open) => {
                            if (!open) {
                                setRescheduleTarget(null);
                            }
                        }}
                    >
                        <DialogContent className="sm:max-w-md">
                            <DialogHeader>
                                <DialogTitle>Sposta Appuntamento</DialogTitle>
                                <DialogDescription className="text-xs">
                                    {rescheduleTarget?.service_name} — scegli un
                                    nuovo giorno e orario libero.
                                </DialogDescription>
                            </DialogHeader>

                            <div className="space-y-4">
                                <div className="grid gap-1.5">
                                    <Label className="text-xs">
                                        Nuova data
                                    </Label>
                                    <Input
                                        type="date"
                                        value={rescheduleDate}
                                        min={new Date()
                                            .toISOString()
                                            .slice(0, 10)}
                                        onChange={(e) =>
                                            setRescheduleDate(e.target.value)
                                        }
                                    />
                                </div>

                                <div className="space-y-2">
                                    <span className="text-xs font-medium">
                                        Orari disponibili (
                                        {rescheduleSlots.length})
                                    </span>
                                    {loadingRescheduleSlots ? (
                                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Loader2 className="size-3.5 animate-spin" />
                                            Ricerca slot liberi...
                                        </p>
                                    ) : rescheduleSlots.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            Nessun orario libero in questa data.
                                        </p>
                                    ) : (
                                        <div className="grid max-h-48 grid-cols-3 gap-2 overflow-y-auto">
                                            {rescheduleSlots.map((slot) => {
                                                const active =
                                                    selectedRescheduleSlot?.starts_at ===
                                                        slot.starts_at &&
                                                    selectedRescheduleSlot?.doctor_id ===
                                                        slot.doctor_id;
                                                return (
                                                    <button
                                                        key={`${slot.starts_at}-${slot.doctor_id}`}
                                                        type="button"
                                                        onClick={() =>
                                                            setSelectedRescheduleSlot(
                                                                slot,
                                                            )
                                                        }
                                                        className={`rounded-lg border px-2 py-1.5 text-center text-xs transition ${
                                                            active
                                                                ? 'border-teal-500 bg-teal-600 text-white'
                                                                : 'border-border hover:border-teal-400'
                                                        }`}
                                                    >
                                                        <div className="font-bold">
                                                            {slot.time_label}
                                                        </div>
                                                        <div className="truncate text-[10px] opacity-80">
                                                            {slot.doctor_name}
                                                        </div>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>

                                <Button
                                    type="button"
                                    disabled={!selectedRescheduleSlot}
                                    onClick={confirmReschedule}
                                    className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                >
                                    Conferma Nuovo Orario
                                </Button>
                            </div>
                        </DialogContent>
                    </Dialog>
                    <PatientPortalExtras
                        digitalConsents={digitalConsents}
                        prescriptions={prescriptions}
                        installmentPlans={installmentPlans}
                        secureMessages={secureMessages}
                    />
                </main>
            </div>
        </div>
    );
}
