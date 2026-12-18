<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\Models\PlatformSetting;
use App\Domain\Billing\Services\PlanQuotaService;
use App\Domain\Clinical\Models\Patient;
use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\PartnerHub\Models\PartnerLead;
use App\Domain\PartnerHub\Services\PartnerHubService;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\Enums\ClinicModule;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminController extends Controller
{
    public function __invoke(PlanQuotaService $planQuotaService): Response
    {
        $currentPeriod = now()->format('Y-m');
        $platformSettings = PlatformSetting::current();

        $organizations = Organization::query()
            ->withCount('clinics')
            ->latest('id')
            ->get()
            ->map(static function (Organization $org) use ($currentPeriod, $planQuotaService): array {
                $plan = $planQuotaService->planConfig($org->plan_tier);
                $seconds = (int) VoiceUsageRecord::query()
                    ->withoutGlobalScope('clinic')
                    ->where('organization_id', $org->id)
                    ->where('billing_period', $currentPeriod)
                    ->sum('billable_seconds');
                $minutes = (int) ceil($seconds / 60);

                return [
                    'id' => $org->id,
                    'name' => $org->name,
                    'billing_email' => $org->billing_email,
                    'plan_tier' => $org->plan_tier,
                    'plan_name' => $plan['name'],
                    'monthly_price_eur' => $plan['monthly_price_eur'],
                    'clinics_count' => $org->clinics_count,
                    'voice_minutes_used' => $minutes,
                    'voice_minutes_included' => $plan['included_voice_minutes'],
                    'trial_ends_at' => $org->trial_ends_at?->toIso8601String(),
                ];
            })
            ->values();

        $totalVoiceSeconds = (int) VoiceUsageRecord::query()
            ->withoutGlobalScope('clinic')
            ->where('billing_period', $currentPeriod)
            ->sum('billable_seconds');

        $partnerCampaigns = PartnerCampaign::query()
            ->orderByRaw("CASE status WHEN 'pending_review' THEN 0 WHEN 'approved' THEN 1 WHEN 'paused' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $sponsorMrrEur = (int) $partnerCampaigns
            ->where('status', PartnerCampaign::STATUS_APPROVED)
            ->sum('monthly_fee_eur');

        $collectedSponsorEur = (int) round(
            ((int) $partnerCampaigns->where('payment_status', PartnerCampaign::PAYMENT_STATUS_PAID)->sum('paid_amount_cents')) / 100
        );

        $recentPartnerLeads = PartnerLead::query()
            ->with('campaign:id,company_name,title')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (PartnerLead $lead): array => [
                'id' => $lead->id,
                'company_name' => $lead->campaign !== null ? $lead->campaign->company_name : '',
                'campaign_title' => $lead->campaign !== null ? $lead->campaign->title : '',
                'doctor_or_clinic_name' => $lead->doctor_or_clinic_name,
                'contact_email' => $lead->contact_email,
                'request_type' => $lead->request_type,
                'created_at' => $lead->created_at?->format('d/m/Y H:i'),
            ])
            ->values();

        $clinics = Clinic::query()
            ->with('organization:id,name')
            ->orderBy('id')
            ->get()
            ->map(static fn (Clinic $clinic): array => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'city' => $clinic->city,
                'organization_name' => $clinic->organization->name,
                'facility_type' => $clinic->facility_type,
                'facility_type_label' => ClinicModule::facilityTypes()[$clinic->facility_type] ?? $clinic->facility_type,
                'enabled_modules' => $clinic->resolvedModules(),
            ])
            ->values();

        return Inertia::render('admin/overview', [
            'period' => $currentPeriod,
            'kpis' => [
                'organizations_count' => $organizations->count(),
                'clinics_count' => $clinics->count(),
                'patients_count' => Patient::query()->withoutGlobalScope('clinic')->count(),
                'appointments_count' => Appointment::query()->withoutGlobalScope('clinic')->count(),
                'voice_calls_count' => VoiceCall::query()->withoutGlobalScope('clinic')->count(),
                'monthly_voice_minutes' => (int) ceil($totalVoiceSeconds / 60),
                'estimated_mrr_eur' => (int) $organizations->sum('monthly_price_eur'),
                'sponsor_mrr_eur' => $sponsorMrrEur,
                'collected_sponsor_eur' => $collectedSponsorEur,
                'pending_partner_campaigns' => $partnerCampaigns->where('status', PartnerCampaign::STATUS_PENDING_REVIEW)->count(),
                'total_partner_leads' => PartnerLead::query()->count(),
            ],
            'platformSettings' => [
                'company_legal_name' => $platformSettings->company_legal_name,
                'vat_number' => $platformSettings->vat_number ?? '',
                'billing_email' => $platformSettings->billing_email,
                'bank_account_holder' => $platformSettings->bank_account_holder,
                'iban' => $platformSettings->iban ?? '',
                'bic_swift' => $platformSettings->bic_swift ?? '',
                'bank_name' => $platformSettings->bank_name ?? '',
                'stripe_platform_enabled' => $platformSettings->stripe_platform_enabled,
                'stripe_publishable_key_hint' => $platformSettings->stripe_publishable_key_hint ?? '',
                'stripe_account_label' => $platformSettings->stripe_account_label,
                'invoice_prefix' => $platformSettings->invoice_prefix,
            ],
            'facilityTypes' => ClinicModule::facilityTypes(),
            'moduleCatalog' => ClinicModule::catalog(),
            'clinics' => $clinics,
            'organizations' => $organizations,
            'partnerCampaigns' => $partnerCampaigns->map(static fn (PartnerCampaign $campaign): array => [
                'id' => $campaign->id,
                'company_name' => $campaign->company_name,
                'contact_name' => $campaign->contact_name,
                'contact_email' => $campaign->contact_email,
                'title' => $campaign->title,
                'category_label' => PartnerCampaign::CATEGORIES[$campaign->category] ?? $campaign->category,
                'target_audience' => $campaign->target_audience,
                'target_audience_label' => PartnerCampaign::AUDIENCES[$campaign->target_audience] ?? $campaign->target_audience,
                'placement_tier' => $campaign->placement_tier,
                'status' => $campaign->status,
                'monthly_fee_eur' => $campaign->monthly_fee_eur,
                'payment_method' => $campaign->payment_method,
                'payment_status' => $campaign->payment_status,
                'paid_amount_cents' => $campaign->paid_amount_cents,
                'payment_reference' => $campaign->payment_reference,
                'paid_at' => $campaign->paid_at?->format('d/m/Y H:i'),
                'promo_code' => $campaign->promo_code,
                'impressions_count' => $campaign->impressions_count,
                'clicks_count' => $campaign->clicks_count,
                'leads_count' => $campaign->leads_count,
                'starts_at' => $campaign->starts_at?->toDateString(),
                'ends_at' => $campaign->ends_at?->toDateString(),
                'rejection_reason' => $campaign->rejection_reason,
            ])->values(),
            'recentPartnerLeads' => $recentPartnerLeads,
        ]);
    }

    public function updatePlatformSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_legal_name' => ['required', 'string', 'max:160'],
            'vat_number' => ['nullable', 'string', 'max:32'],
            'billing_email' => ['required', 'email', 'max:160'],
            'bank_account_holder' => ['required', 'string', 'max:160'],
            'iban' => ['required', 'string', 'max:42'],
            'bic_swift' => ['nullable', 'string', 'max:24'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'stripe_platform_enabled' => ['required', 'boolean'],
            'stripe_publishable_key_hint' => ['nullable', 'string', 'max:64'],
            'stripe_account_label' => ['required', 'string', 'max:120'],
            'invoice_prefix' => ['required', 'string', 'max:24'],
        ]);

        $settings = PlatformSetting::current();
        $settings->forceFill([
            'company_legal_name' => (string) $validated['company_legal_name'],
            'vat_number' => $validated['vat_number'] ?? null,
            'billing_email' => (string) $validated['billing_email'],
            'bank_account_holder' => (string) $validated['bank_account_holder'],
            'iban' => strtoupper(str_replace(' ', '', (string) $validated['iban'])),
            'bic_swift' => isset($validated['bic_swift']) ? strtoupper((string) $validated['bic_swift']) : null,
            'bank_name' => $validated['bank_name'] ?? null,
            'stripe_platform_enabled' => (bool) $validated['stripe_platform_enabled'],
            'stripe_publishable_key_hint' => $validated['stripe_publishable_key_hint'] ?? null,
            'stripe_account_label' => (string) $validated['stripe_account_label'],
            'invoice_prefix' => strtoupper((string) $validated['invoice_prefix']),
        ])->save();

        return back()->with('status', 'Coordinate IBAN e impostazioni Stripe Piattaforma salvate!');
    }

    public function reviewPartnerCampaign(
        Request $request,
        PartnerCampaign $campaign,
        PartnerHubService $partnerHubService,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                PartnerCampaign::STATUS_APPROVED,
                PartnerCampaign::STATUS_PAUSED,
                PartnerCampaign::STATUS_REJECTED,
            ])],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $reviewer */
        $reviewer = $request->user();

        $partnerHubService->reviewCampaign(
            campaign: $campaign,
            reviewer: $reviewer,
            status: (string) $validated['status'],
            rejectionReason: isset($validated['rejection_reason']) ? (string) $validated['rejection_reason'] : null,
        );

        return back()->with('status', 'Stato campagna partner aggiornato.');
    }

    public function confirmPartnerPayment(
        Request $request,
        PartnerCampaign $campaign,
        PartnerHubService $partnerHubService,
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:80'],
        ]);

        $partnerHubService->confirmBankTransferPayment(
            campaign: $campaign,
            reference: isset($validated['payment_reference']) ? (string) $validated['payment_reference'] : null,
        );

        return back()->with('status', 'Incasso confermato sul conto piattaforma QuantumClinik!');
    }

    public function updateClinicModules(Request $request, Clinic $clinic): RedirectResponse
    {
        $validated = $request->validate([
            'facility_type' => ['required', 'string', Rule::in(array_keys(ClinicModule::facilityTypes()))],
            'enabled_modules' => ['required', 'array'],
            'enabled_modules.*' => ['boolean'],
        ]);

        $normalized = [];
        foreach (ClinicModule::cases() as $module) {
            $normalized[$module->value] = (bool) ($validated['enabled_modules'][$module->value] ?? false);
        }

        $clinic->forceFill([
            'facility_type' => (string) $validated['facility_type'],
            'enabled_modules' => $normalized,
        ])->save();

        return back()->with('status', 'Moduli aggiornati per '.$clinic->name.'.');
    }
}
