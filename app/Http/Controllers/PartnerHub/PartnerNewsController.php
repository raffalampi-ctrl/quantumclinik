<?php

namespace App\Http\Controllers\PartnerHub;

use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\PartnerHub\Models\PartnerLead;
use App\Domain\PartnerHub\Services\PartnerHubService;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\Clinic;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerNewsController extends Controller
{
    public function __construct(
        private readonly ClinicContext $clinicContext,
        private readonly PartnerHubService $partnerHubService,
    ) {}

    public function index(Request $request): Response
    {
        $clinic = $this->requireClinic();
        $category = (string) $request->string('category', 'all');
        $search = trim((string) $request->string('q', ''));

        $query = PartnerCampaign::query()
            ->active()
            ->forFacilityType($clinic->facility_type ?: 'dental_clinic');

        if ($category !== 'all' && array_key_exists($category, PartnerCampaign::CATEGORIES)) {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $campaigns = $query
            ->orderByRaw("CASE placement_tier WHEN 'hero' THEN 0 WHEN 'featured' THEN 1 ELSE 2 END")
            ->latest('id')
            ->get();

        $this->partnerHubService->recordImpressions($campaigns);

        $clinicLeads = PartnerLead::query()
            ->with('campaign:id,title,company_name')
            ->where('clinic_id', $clinic->id)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (PartnerLead $lead): array => [
                'id' => $lead->id,
                'campaign_id' => $lead->partner_campaign_id,
                'campaign_title' => $lead->campaign !== null ? $lead->campaign->title : 'Campagna',
                'company_name' => $lead->campaign !== null ? $lead->campaign->company_name : '',
                'request_type' => $lead->request_type,
                'status' => $lead->status,
                'created_at' => $lead->created_at?->format('d/m/Y H:i'),
            ])
            ->values();

        return Inertia::render('partner-hub/news', [
            'filters' => [
                'category' => $category,
                'q' => $search,
            ],
            'categories' => PartnerCampaign::CATEGORIES,
            'campaigns' => $campaigns->map(static fn (PartnerCampaign $campaign): array => [
                'id' => $campaign->id,
                'company_name' => $campaign->company_name,
                'title' => $campaign->title,
                'tagline' => $campaign->tagline,
                'description' => $campaign->description,
                'category' => $campaign->category,
                'category_label' => PartnerCampaign::CATEGORIES[$campaign->category] ?? $campaign->category,
                'placement_tier' => $campaign->placement_tier,
                'badge_label' => $campaign->badge_label,
                'promo_code' => $campaign->promo_code,
                'cta_label' => $campaign->cta_label,
                'cta_url' => $campaign->cta_url,
                'product_sku' => $campaign->product_sku,
                'indicative_price_cents' => $campaign->indicative_price_cents,
                'banner_url' => $campaign->bannerUrl(),
                'accent_color' => $campaign->accent_color,
                'ends_at' => $campaign->ends_at?->toDateString(),
                'impressions_count' => $campaign->impressions_count,
                'leads_count' => $campaign->leads_count,
            ])->values(),
            'recentLeads' => $clinicLeads,
        ]);
    }

    public function recordClick(PartnerCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isActive(), 404);

        $this->partnerHubService->recordClick($campaign);

        return back();
    }

    public function storeLead(Request $request, PartnerCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isActive(), 404);

        $clinic = $this->requireClinic();
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'request_type' => ['required', 'string', Rule::in([
                PartnerLead::TYPE_SAMPLE,
                PartnerLead::TYPE_DEMO,
                PartnerLead::TYPE_QUOTE,
                PartnerLead::TYPE_PROMO,
            ])],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->partnerHubService->requestLead($campaign, $clinic, $user, $validated);

        return back()->with('status', 'Richiesta inviata a '.$campaign->company_name.'. Verrai ricontattato dal referente commerciale.');
    }

    public function importToInventory(PartnerCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isActive(), 404);

        $clinic = $this->requireClinic();

        $item = $this->partnerHubService->importToClinicInventory($campaign, $clinic);

        return back()->with('status', 'Prodotto "'.$item->name.'" importato nel Magazzino Studio insieme al fornitore '.$campaign->company_name.'.');
    }

    public function banner(PartnerCampaign $campaign): StreamedResponse
    {
        $path = $campaign->banner_path;
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function requireClinic(): Clinic
    {
        return $this->clinicContext->require();
    }
}
