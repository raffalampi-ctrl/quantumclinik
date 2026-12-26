<?php

namespace App\Domain\Growth\Services;

use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Growth\Models\MultiOptionQuote;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;

class ClinicCopilotAnalyticsService
{
    /**
     * Calcola gli indicatori di controllo di gestione AI per il Titolare:
     * redditività oraria per poltrona, conversione preventivi per dottore, costo no-show e raccomandazioni azionabili.
     *
     * @return array{
     *     headline: array{
     *         avg_chair_hourly_cents: int,
     *         quote_acceptance_rate: int,
     *         pending_quotes_value_cents: int,
     *         no_show_count: int,
     *         no_show_lost_cents: int,
     *         total_revenue_cents: int
     *     },
     *     chairs: array<int, array{
     *         id: int,
     *         name: string,
     *         appointments_count: int,
     *         hours_booked: float,
     *         revenue_cents: int,
     *         hourly_cents: int
     *     }>,
     *     doctors: array<int, array{
     *         user_id: int,
     *         name: string,
     *         role_label: string,
     *         plans_total: int,
     *         plans_accepted: int,
     *         acceptance_rate: int,
     *         completed_revenue_cents: int,
     *         commission_cents: int
     *     }>,
     *     top_services: array<int, array{
     *         name: string,
     *         duration_minutes: int,
     *         price_cents: int,
     *         hourly_cents: int,
     *         bookings_count: int
     *     }>,
     *     recommendations: array<int, array{
     *         priority: string,
     *         title: string,
     *         impact: string,
     *         action_label: string,
     *         action_href: string
     *     }>
     * }
     */
    public function buildReport(Clinic $clinic): array
    {
        $appointments = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->with(['service:id,name,duration_minutes,default_price_cents', 'chair:id,name', 'doctor:id,name'])
            ->where('clinic_id', $clinic->id)
            ->get();

        $chairs = Chair::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->orderBy('name')
            ->get();

        $chairMetrics = [];
        $totalChairHours = 0.0;
        $totalChairRevenue = 0;

        foreach ($chairs as $chair) {
            $chairAppts = $appointments->where('chair_id', $chair->id)
                ->filter(static fn (Appointment $a): bool => ! in_array($a->status, [AppointmentStatus::Cancelled, AppointmentStatus::NoShow], true));

            $minutes = 0;
            $revCents = 0;
            foreach ($chairAppts as $appt) {
                $mins = max(15, (int) $appt->starts_at->diffInMinutes($appt->ends_at));
                $minutes += $mins;
                $revCents += $appt->service->default_price_cents;
            }

            $hours = round($minutes / 60, 1);
            $hourlyCents = $hours > 0 ? (int) round($revCents / $hours) : 0;
            $totalChairHours += $hours;
            $totalChairRevenue += $revCents;

            $chairMetrics[] = [
                'id' => $chair->id,
                'name' => $chair->name,
                'appointments_count' => $chairAppts->count(),
                'hours_booked' => $hours,
                'revenue_cents' => $revCents,
                'hourly_cents' => $hourlyCents,
            ];
        }

        // Preventivi & Piani di Cura
        $plans = TreatmentPlan::query()
            ->withoutGlobalScope('clinic')
            ->with(['items' => static fn ($q) => $q->withoutGlobalScope('clinic')])
            ->where('clinic_id', $clinic->id)
            ->get();

        $multiQuotes = MultiOptionQuote::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->get();

        $totalQuotesCount = $plans->count() + $multiQuotes->count();
        $acceptedQuotesCount = $plans->whereIn('status', ['accepted', 'in_progress', 'completed'])->count()
            + $multiQuotes->where('status', 'accepted')->count();
        $acceptanceRate = $totalQuotesCount > 0 ? (int) round(($acceptedQuotesCount / $totalQuotesCount) * 100) : 0;

        $pendingPlansCents = (int) $plans->where('status', 'proposed')->sum(
            static fn (TreatmentPlan $p): int => (int) $p->items->where('status', '!=', 'cancelled')->sum('price_cents'),
        );
        $pendingMultiCents = 0;
        foreach ($multiQuotes->where('status', 'presented') as $mq) {
            $recommended = collect($mq->options)->firstWhere('tier', 'recommended') ?? ($mq->options[0] ?? null);
            if (is_array($recommended)) {
                $pendingMultiCents += (int) $recommended['total_cents'];
            }
        }
        $pendingQuotesValueCents = $pendingPlansCents + $pendingMultiCents;

        // No-show & cancellazioni
        $noShowAppts = $appointments->filter(static fn (Appointment $a): bool => $a->status === AppointmentStatus::NoShow);
        $noShowCount = $noShowAppts->count();
        $noShowLostCents = (int) $noShowAppts->sum(static fn (Appointment $a): int => $a->service->default_price_cents);

        // Performance per dottore
        $memberships = ClinicMembership::query()
            ->with('user:id,name')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->get();

        $completedItems = TreatmentPlanItem::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('status', 'completed')
            ->get();

        $doctorMetrics = [];
        foreach ($memberships as $m) {
            $docPlans = $plans->where('doctor_id', $m->user_id);
            $docAccepted = $docPlans->whereIn('status', ['accepted', 'in_progress', 'completed'])->count();
            $docCompletedCents = (int) $completedItems->where('performed_by', $m->user_id)->sum('price_cents');
            $rate = $m->commission_rate !== null ? (float) $m->commission_rate : 0.0;

            $doctorMetrics[] = [
                'user_id' => $m->user_id,
                'name' => $m->user->name,
                'role_label' => $m->role->label(),
                'plans_total' => $docPlans->count(),
                'plans_accepted' => $docAccepted,
                'acceptance_rate' => $docPlans->count() > 0 ? (int) round(($docAccepted / $docPlans->count()) * 100) : 0,
                'completed_revenue_cents' => $docCompletedCents,
                'commission_cents' => (int) round($docCompletedCents * ($rate / 100)),
            ];
        }

        // Top prestazioni per margine orario
        $services = Service::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->get();

        $topServices = $services->map(static function (Service $s) use ($appointments): array {
            $mins = max(15, $s->duration_minutes);
            $hourly = (int) round(($s->default_price_cents / $mins) * 60);

            return [
                'name' => $s->name,
                'duration_minutes' => $s->duration_minutes,
                'price_cents' => $s->default_price_cents,
                'hourly_cents' => $hourly,
                'bookings_count' => $appointments->where('service_id', $s->id)->count(),
            ];
        })->sortByDesc('hourly_cents')->take(6)->values()->all();

        $totalRevenueCents = (int) Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->sum('amount_cents');

        $avgHourly = $totalChairHours > 0 ? (int) round($totalChairRevenue / $totalChairHours) : 0;

        // Suggerimenti AI prioritizzati basati sui numeri reali dello studio
        $recommendations = [];
        if ($pendingQuotesValueCents > 0) {
            $recommendations[] = [
                'priority' => 'high',
                'title' => 'Recupera preventivi in sospeso con opzione rateale',
                'impact' => '€'.number_format($pendingQuotesValueCents / 100, 2, ',', '.').' di piani già presentati in attesa di firma',
                'action_label' => 'Apri Preventivatore Multi-Opzione',
                'action_href' => '/quotes',
            ];
        }
        if ($noShowCount > 0) {
            $recommendations[] = [
                'priority' => 'high',
                'title' => 'Riduci i no-show con conferme WhatsApp automatiche 24h prima',
                'impact' => "{$noShowCount} appuntamenti persi (€".number_format($noShowLostCents / 100, 2, ',', '.').' di poltrona vuota)',
                'action_label' => 'Apri Richiami & Automazioni',
                'action_href' => '/growth',
            ];
        }
        $recommendations[] = [
            'priority' => 'medium',
            'title' => 'Aumenta il ticket medio presentando 3 opzioni (Base / Consigliato / Premium)',
            'impact' => 'Conversione attuale '.$acceptanceRate.'% — target top studio > 68%',
            'action_label' => 'Crea Preventivo 3 Opzioni',
            'action_href' => '/quotes',
        ];
        $recommendations[] = [
            'priority' => 'low',
            'title' => 'Sincronizza i flussi contabili e verifica il margine netto su FatturaQuantum',
            'impact' => 'Incassi tracciati: €'.number_format($totalRevenueCents / 100, 2, ',', '.'),
            'action_label' => 'Vai a Fatture & Bilancio',
            'action_href' => '/fatturaquantum',
        ];

        return [
            'headline' => [
                'avg_chair_hourly_cents' => $avgHourly,
                'quote_acceptance_rate' => $acceptanceRate,
                'pending_quotes_value_cents' => $pendingQuotesValueCents,
                'no_show_count' => $noShowCount,
                'no_show_lost_cents' => $noShowLostCents,
                'total_revenue_cents' => $totalRevenueCents,
            ],
            'chairs' => $chairMetrics,
            'doctors' => $doctorMetrics,
            'top_services' => $topServices,
            'recommendations' => $recommendations,
        ];
    }
}
