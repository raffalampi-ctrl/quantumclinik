<?php

namespace App\Http\Controllers\PartnerHub;

use App\Domain\Billing\Models\PlatformSetting;
use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\PartnerHub\Services\PartnerHubService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PartnerSubmissionController extends Controller
{
    public function __construct(
        private readonly PartnerHubService $partnerHubService,
    ) {}

    public function create(Request $request): Response
    {
        $settings = PlatformSetting::current();

        return Inertia::render('partner-hub/submit', [
            'categories' => PartnerCampaign::CATEGORIES,
            'audiences' => PartnerCampaign::AUDIENCES,
            'platformBilling' => [
                'company_legal_name' => $settings->company_legal_name,
                'vat_number' => $settings->vat_number,
                'billing_email' => $settings->billing_email,
                'bank_account_holder' => $settings->bank_account_holder,
                'iban' => $settings->iban,
                'bic_swift' => $settings->bic_swift,
                'bank_name' => $settings->bank_name,
                'stripe_platform_enabled' => $settings->stripe_platform_enabled,
                'stripe_account_label' => $settings->stripe_account_label,
                'invoice_prefix' => $settings->invoice_prefix,
            ],
            'tiers' => [
                [
                    'key' => PartnerCampaign::TIER_STANDARD,
                    'name' => 'Scheda Novità Standard',
                    'price_eur' => PartnerCampaign::TIER_PRICES_EUR[PartnerCampaign::TIER_STANDARD],
                    'description' => 'Presenza nella vetrina Novità & Partner per tutti gli studi e istituti odontotecnici iscritti.',
                ],
                [
                    'key' => PartnerCampaign::TIER_FEATURED,
                    'name' => 'Partner in Evidenza',
                    'price_eur' => PartnerCampaign::TIER_PRICES_EUR[PartnerCampaign::TIER_FEATURED],
                    'description' => 'Posizionamento prioritario in alto nella griglia, badge evidenziato e pulsante 1-click "Aggiungi al Magazzino".',
                ],
                [
                    'key' => PartnerCampaign::TIER_HERO,
                    'name' => 'Hero Banner Novità',
                    'price_eur' => PartnerCampaign::TIER_PRICES_EUR[PartnerCampaign::TIER_HERO],
                    'description' => 'Spazio principale a tutta larghezza in cima alla pagina Novità di tutti gli istituti QuantumClinik con report lead.',
                ],
            ],
            'submittedCampaign' => $request->session()->get('submitted_campaign'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'vat_number' => ['nullable', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:180'],
            'tagline' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string', 'max:3000'],
            'category' => ['required', 'string', Rule::in(array_keys(PartnerCampaign::CATEGORIES))],
            'target_audience' => ['required', 'string', Rule::in(array_keys(PartnerCampaign::AUDIENCES))],
            'placement_tier' => ['required', 'string', Rule::in(array_keys(PartnerCampaign::TIER_PRICES_EUR))],
            'payment_method' => ['required', 'string', Rule::in([
                PartnerCampaign::PAYMENT_METHOD_STRIPE,
                PartnerCampaign::PAYMENT_METHOD_BANK_TRANSFER,
            ])],
            'badge_label' => ['nullable', 'string', 'max:60'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'url', 'max:255'],
            'product_sku' => ['nullable', 'string', 'max:64'],
            'indicative_price_eur' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accent_color' => ['nullable', 'string', Rule::in(['teal', 'sky', 'amber', 'indigo', 'rose'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'banner' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $bannerFile = $request->file('banner');
        $uploadedBanner = $bannerFile instanceof UploadedFile ? $bannerFile : null;

        $campaign = $this->partnerHubService->submitCampaign($validated, $uploadedBanner);

        return redirect()
            ->route('partner-hub.submit')
            ->with('submitted_campaign', [
                'id' => $campaign->id,
                'company_name' => $campaign->company_name,
                'title' => $campaign->title,
                'placement_tier' => $campaign->placement_tier,
                'monthly_fee_eur' => $campaign->monthly_fee_eur,
                'status' => $campaign->status,
                'payment_method' => $campaign->payment_method,
                'payment_status' => $campaign->payment_status,
                'payment_reference' => $campaign->payment_reference,
            ]);
    }
}
