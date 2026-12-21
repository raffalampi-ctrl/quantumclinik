import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    BellRing,
    Bot,
    CalendarCheck2,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    FolderHeart,
    Play,
} from 'lucide-react';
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
import { DoctorWakeAssistant } from '@/components/voice/doctor-wake-assistant';

type DoctorClinicItem = {
    id: number;
    name: string;
    city: string | null;
    role_label: string;
    commission_rate: string | null;
    color_hex: string;
};

type DoctorAppointmentItem = {
    id: number;
    patient_id: number;
    patient_name: string;
    patient_photo_url: string | null;
    patient_phone: string | null;
    medical_alerts?: { id: number; severity: string; label: string }[];
    chair_name: string;
    service_name: string;
    service_color: string;
    duration_minutes: number;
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

type DoctorTodayProps = {
    activeClinic: {
        id: number;
        name: string;
        city: string | null;
        organization_name: string;
    };
    doctorProfile: {
        role: string | null;
        role_label: string | null;
        commission_rate: string | null;
        color_hex: string;
        can_view_all_schedules: boolean;
        can_view_all_patients: boolean;
    };
    doctorClinics: DoctorClinicItem[];
    selectedDate: string;
    todayDate: string;
    appointments: DoctorAppointmentItem[];
    stats: {
        total: number;
        waiting_room: number;
        in_chair: number;
        completed: number;
        urgent: number;
    };
};

function shiftDate(dateStr: string, deltaDays: number): string {
    const [year, month, day] = dateStr.split('-').map(Number);
    const d = new Date(Date.UTC(year, month - 1, day + deltaDays));

    return d.toISOString().slice(0, 10);
}

export default function DoctorToday({
    activeClinic,
    doctorProfile,
    doctorClinics,
    selectedDate,
    todayDate,
    appointments,
    stats,
}: DoctorTodayProps) {
    const switchClinic = (clinicId: number) => {
        if (clinicId === activeClinic.id) {
            return;
        }

        router.post('/clinics/switch', { clinic_id: clinicId });
    };

    const navigateDate = (date: string) => {
        router.get('/doctor', { date }, { preserveScroll: true });
    };

    const updateStatus = (appointmentId: number, status: string) => {
        router.patch(
            `/appointments/${appointmentId}/status`,
            { status },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Stato visita aggiornato'),
            },
        );
    };

    const waitingPatients = appointments.filter(
        (a) => a.status === 'waiting_room',
    );

    return (
        <>
            <Head title={`La mia giornata · ${activeClinic.name}`} />
            <div className="space-y-4">
                <section className="rounded-2xl border border-teal-500/20 bg-gradient-to-br from-teal-600 to-cyan-700 p-5 text-white shadow-sm">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <div className="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={() =>
                                        navigateDate(
                                            shiftDate(selectedDate, -1),
                                        )
                                    }
                                    className="rounded bg-white/15 p-1 hover:bg-white/25"
                                    aria-label="Giorno precedente"
                                >
                                    <ChevronLeft className="size-3.5" />
                                </button>
                                <p className="text-xs font-medium tracking-wide text-teal-100 uppercase">
                                    {todayDate}
                                </p>
                                <button
                                    type="button"
                                    onClick={() =>
                                        navigateDate(shiftDate(selectedDate, 1))
                                    }
                                    className="rounded bg-white/15 p-1 hover:bg-white/25"
                                    aria-label="Giorno successivo"
                                >
                                    <ChevronRight className="size-3.5" />
                                </button>
                            </div>
                            <h1 className="mt-1.5 text-xl font-bold">
                                {activeClinic.name}
                            </h1>
                            <p className="text-xs text-teal-100">
                                {activeClinic.organization_name}
                                {activeClinic.city
                                    ? ` · ${activeClinic.city}`
                                    : ''}
                            </p>
                        </div>
                        <Badge className="border-white/20 bg-white/15 text-white hover:bg-white/20">
                            {doctorProfile.role_label ?? 'Dottore'}
                        </Badge>
                    </div>

                    <div className="mt-4 grid grid-cols-4 gap-2 text-center">
                        <div className="rounded-xl bg-white/15 px-2 py-2">
                            <div className="text-lg font-bold">
                                {stats.total}
                            </div>
                            <div className="text-[10px] text-teal-100">
                                Visite
                            </div>
                        </div>
                        <div className="rounded-xl bg-amber-400/25 px-2 py-2">
                            <div className="text-lg font-bold">
                                {stats.waiting_room}
                            </div>
                            <div className="text-[10px] text-amber-100">
                                In attesa
                            </div>
                        </div>
                        <div className="rounded-xl bg-white/15 px-2 py-2">
                            <div className="text-lg font-bold">
                                {stats.in_chair}
                            </div>
                            <div className="text-[10px] text-teal-100">
                                In poltrona
                            </div>
                        </div>
                        <div className="rounded-xl bg-emerald-400/25 px-2 py-2">
                            <div className="text-lg font-bold">
                                {stats.completed}
                            </div>
                            <div className="text-[10px] text-emerald-100">
                                Completate
                            </div>
                        </div>
                    </div>

                    <div className="mt-3 flex flex-wrap gap-2 text-[11px]">
                        <span className="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5">
                            <CalendarCheck2 className="size-3" />
                            {doctorProfile.can_view_all_schedules
                                ? 'Agenda studio'
                                : 'Solo mia agenda'}
                        </span>
                        <span className="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5">
                            <FolderHeart className="size-3" />
                            Cartelle condivise (Audit)
                        </span>
                        {doctorProfile.commission_rate && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5">
                                Provvigione {doctorProfile.commission_rate}%
                            </span>
                        )}
                    </div>
                </section>

                <DoctorWakeAssistant />

                {waitingPatients.length > 0 && (
                    <div className="rounded-2xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/30">
                        <div className="flex items-center gap-2 text-sm font-semibold text-amber-900 dark:text-amber-200">
                            <BellRing className="size-4 animate-pulse text-amber-600" />
                            Paziente pronto in sala d&apos;attesa
                        </div>
                        <div className="mt-2.5 space-y-2">
                            {waitingPatients.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between gap-3 rounded-xl bg-background/80 p-3"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {item.patient_name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {item.service_name} ·{' '}
                                            {item.chair_name}
                                            {item.checked_in_at
                                                ? ` · Arrivo ${item.checked_in_at}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                        onClick={() =>
                                            updateStatus(item.id, 'in_chair')
                                        }
                                    >
                                        <Play className="mr-1 size-3.5" />
                                        Chiama
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {doctorClinics.length > 1 && (
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm">
                                Cambio Rapido Sede ({doctorClinics.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            {doctorClinics.map((clinic) => {
                                const isActive = clinic.id === activeClinic.id;
                                return (
                                    <button
                                        key={clinic.id}
                                        type="button"
                                        onClick={() => switchClinic(clinic.id)}
                                        className={`inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs transition ${
                                            isActive
                                                ? 'border-teal-600 bg-teal-50 font-semibold text-teal-900 dark:bg-teal-950/40 dark:text-teal-200'
                                                : 'border-border bg-card hover:bg-accent'
                                        }`}
                                    >
                                        <span
                                            className="size-2.5 rounded-full"
                                            style={{
                                                backgroundColor:
                                                    clinic.color_hex,
                                            }}
                                        />
                                        <span>{clinic.name}</span>
                                        {isActive && (
                                            <CheckCircle2 className="size-3.5 text-teal-600" />
                                        )}
                                    </button>
                                );
                            })}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            I miei Appuntamenti
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Tocca i controlli rapidi per aggiornare la sala
                            d&apos;attesa in tempo reale per la segreteria.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {appointments.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                                Nessun appuntamento programmato in questa data.
                            </div>
                        ) : (
                            appointments.map((appt) => (
                                <div
                                    key={appt.id}
                                    className="rounded-xl border border-border bg-card p-3.5 shadow-xs"
                                    style={{
                                        borderLeftWidth: '4px',
                                        borderLeftColor: appt.is_urgent
                                            ? '#ef4444'
                                            : appt.service_color,
                                    }}
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex items-center gap-1.5 text-xs font-semibold">
                                            <Clock className="size-3.5 text-muted-foreground" />
                                            {appt.start_time}–{appt.end_time} ·{' '}
                                            {appt.chair_name}
                                        </div>
                                        <Badge
                                            variant={
                                                appt.status === 'in_chair'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            className={
                                                appt.status === 'in_chair'
                                                    ? 'bg-teal-600 text-white'
                                                    : ''
                                            }
                                        >
                                            {appt.status_label}
                                        </Badge>
                                    </div>

                                    <div className="mt-2 flex items-center justify-between gap-2">
                                        <div className="flex items-center gap-2.5">
                                            {appt.patient_photo_url ? (
                                                <img
                                                    src={appt.patient_photo_url}
                                                    alt={appt.patient_name}
                                                    className="size-10 shrink-0 rounded-xl border border-border object-cover shadow-xs"
                                                />
                                            ) : (
                                                <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal-500/15 text-xs font-bold text-teal-700 dark:text-teal-300">
                                                    {appt.patient_name
                                                        .split(' ')
                                                        .map((p) => p[0])
                                                        .slice(0, 2)
                                                        .join('')
                                                        .toUpperCase()}
                                                </div>
                                            )}
                                            <div>
                                                <Link
                                                    href={`/patients/${appt.patient_id}`}
                                                    className="text-base font-semibold hover:text-teal-600 hover:underline"
                                                >
                                                    {appt.patient_name}
                                                </Link>
                                                <p className="text-xs text-muted-foreground">
                                                    {appt.service_name} (
                                                    {appt.duration_minutes} min)
                                                </p>
                                            </div>
                                        </div>
                                        <Link
                                            href={`/patients/${appt.patient_id}`}
                                            className="shrink-0 text-xs font-medium text-teal-600 hover:underline"
                                        >
                                            Cartella →
                                        </Link>
                                    </div>

                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                        {(appt.medical_alerts ?? []).map(
                                            (alert) => (
                                                <Badge
                                                    key={alert.id}
                                                    variant="destructive"
                                                    className="gap-1 text-[10px]"
                                                >
                                                    <AlertTriangle className="size-3" />
                                                    {alert.label}
                                                </Badge>
                                            ),
                                        )}
                                        {appt.source === 'voice_ai' && (
                                            <Badge
                                                variant="secondary"
                                                className="gap-1 text-[10px]"
                                            >
                                                <Bot className="size-3 text-teal-600" />
                                                Inserito da Voice AI
                                            </Badge>
                                        )}
                                        {appt.is_urgent && (
                                            <Badge
                                                variant="destructive"
                                                className="gap-1 text-[10px]"
                                            >
                                                <AlertTriangle className="size-3" />
                                                Urgenza
                                            </Badge>
                                        )}
                                    </div>

                                    {appt.notes && (
                                        <p className="mt-2 rounded-lg bg-muted/60 px-2.5 py-1.5 text-xs text-muted-foreground">
                                            {appt.notes}
                                        </p>
                                    )}

                                    {appt.status !== 'completed' &&
                                        appt.status !== 'no_show' && (
                                            <div className="mt-3 flex flex-wrap gap-2 border-t border-border pt-2.5">
                                                {appt.status !== 'in_chair' && (
                                                    <Button
                                                        size="sm"
                                                        className="bg-teal-600 text-white hover:bg-teal-700"
                                                        onClick={() =>
                                                            updateStatus(
                                                                appt.id,
                                                                'in_chair',
                                                            )
                                                        }
                                                    >
                                                        <Play className="mr-1 size-3.5" />
                                                        In poltrona
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        updateStatus(
                                                            appt.id,
                                                            'completed',
                                                        )
                                                    }
                                                >
                                                    <CheckCircle2 className="mr-1 size-3.5 text-emerald-600" />
                                                    Completa visita
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="ml-auto text-xs text-muted-foreground"
                                                    onClick={() =>
                                                        updateStatus(
                                                            appt.id,
                                                            'no_show',
                                                        )
                                                    }
                                                >
                                                    Assente
                                                </Button>
                                            </div>
                                        )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
