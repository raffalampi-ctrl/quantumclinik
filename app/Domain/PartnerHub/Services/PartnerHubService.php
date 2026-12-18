<?php

namespace App\Domain\PartnerHub\Services;

use App\Domain\Billing\Models\PlatformSetting;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\PartnerHub\Models\PartnerLead;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PartnerHubService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function submitCampaign(array $data, ?UploadedFile $banner = null): PartnerCampaign
    {
        $tier = is_string($data['placement_tier'] ?? null)
            ? $data['placement_tier']
            : PartnerCampaign::TIER_STANDARD;

        $paymentMethod = is_string($data['payment_method'] ?? null)
            ? $data['payment_method']
            : PartnerCampaign::PAYMENT_METHOD_STRIPE;

        $monthlyFeeEur = PartnerCampaign::tierPriceEur($tier);
        $settings = PlatformSetting::current();

        $bannerPath = null;
        if ($banner !== null) {
            $bannerPath = $banner->store('partner-banners', 'local');
        }

        $isInstantStripe = $paymentMethod === PartnerCampaign::PAYMENT_METHOD_STRIPE
            && $settings->stripe_platform_enabled;

        $paymentReference = $isInstantStripe
            ? 'pi_qc_adv_'.Str::lower(Str::random(12))
            : $settings->invoice_prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));

        return PartnerCampaign::query()->create([
            'company_name' => (string) $data['company_name'],
            'contact_name' => (string) $data['contact_name'],
            'contact_email' => (string) $data['contact_email'],
            'contact_phone' => isset($data['contact_phone']) ? (string) $data['contact_phone'] : null,
            'vat_number' => isset($data['vat_number']) ? (string) $data['vat_number'] : null,
            'title' => (string) $data['title'],
            'tagline' => (string) $data['tagline'],
            'description' => (string) $data['description'],
            'category' => (string) ($data['category'] ?? 'conservativa'),
            'target_audience' => (string) ($data['target_audience'] ?? 'all'),
            'placement_tier' => $tier,
            'status' => PartnerCampaign::STATUS_PENDING_REVIEW,
            'badge_label' => isset($data['badge_label']) && $data['badge_label'] !== ''
                ? (string) $data['badge_label']
                : 'Novità Partner',
            'promo_code' => isset($data['promo_code']) && $data['promo_code'] !== ''
                ? strtoupper((string) $data['promo_code'])
                : null,
            'cta_label' => isset($data['cta_label']) && $data['cta_label'] !== ''
                ? (string) $data['cta_label']
                : 'Richiedi Campione / Demo',
            'cta_url' => isset($data['cta_url']) && $data['cta_url'] !== '' ? (string) $data['cta_url'] : null,
            'product_sku' => isset($data['product_sku']) && $data['product_sku'] !== ''
                ? strtoupper((string) $data['product_sku'])
                : null,
            'indicative_price_cents' => isset($data['indicative_price_eur']) && is_numeric($data['indicative_price_eur'])
                ? (int) round(((float) $data['indicative_price_eur']) * 100)
                : null,
            'banner_path' => is_string($bannerPath) ? $bannerPath : null,
            'accent_color' => (string) ($data['accent_color'] ?? 'teal'),
            'starts_at' => $data['starts_at'] ?? now()->toDateString(),
            'ends_at' => $data['ends_at'] ?? now()->addDays(30)->toDateString(),
            'monthly_fee_eur' => $monthlyFeeEur,
            'payment_method' => $paymentMethod,
            'payment_status' => $isInstantStripe
                ? PartnerCampaign::PAYMENT_STATUS_PAID
                : PartnerCampaign::PAYMENT_STATUS_AWAITING_BANK,
            'paid_amount_cents' => $isInstantStripe ? $monthlyFeeEur * 100 : 0,
            'payment_reference' => $paymentReference,
            'paid_at' => $isInstantStripe ? now() : null,
        ]);
    }

    public function confirmBankTransferPayment(PartnerCampaign $campaign, ?string $reference = null): PartnerCampaign
    {
        $campaign->forceFill([
            'payment_status' => PartnerCampaign::PAYMENT_STATUS_PAID,
            'paid_amount_cents' => $campaign->monthly_fee_eur * 100,
            'payment_reference' => $reference !== null && $reference !== ''
                ? $reference
                : ($campaign->payment_reference ?? 'BONIFICO-VERIFICATO'),
            'paid_at' => now(),
        ])->save();

        return $campaign->fresh() ?? $campaign;
    }

    public function reviewCampaign(
        PartnerCampaign $campaign,
        User $reviewer,
        string $status,
        ?string $rejectionReason = null,
    ): PartnerCampaign {
        $campaign->forceFill([
            'status' => $status,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $status === PartnerCampaign::STATUS_REJECTED ? $rejectionReason : null,
        ])->save();

        return $campaign->fresh() ?? $campaign;
    }

    /**
     * @param  Collection<int, PartnerCampaign>  $campaigns
     */
    public function recordImpressions(Collection $campaigns): void
    {
        $ids = $campaigns->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        PartnerCampaign::query()
            ->whereIn('id', $ids)
            ->increment('impressions_count');
    }

    public function recordClick(PartnerCampaign $campaign): void
    {
        PartnerCampaign::query()
            ->whereKey($campaign->id)
            ->increment('clicks_count');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function requestLead(
        PartnerCampaign $campaign,
        Clinic $clinic,
        User $user,
        array $data,
    ): PartnerLead {
        return DB::transaction(function () use ($campaign, $clinic, $user, $data): PartnerLead {
            $lead = PartnerLead::query()->create([
                'partner_campaign_id' => $campaign->id,
                'clinic_id' => $clinic->id,
                'user_id' => $user->id,
                'doctor_or_clinic_name' => sprintf('%s · %s', $user->name, $clinic->name),
                'contact_email' => is_string($data['contact_email'] ?? null) && $data['contact_email'] !== ''
                    ? $data['contact_email']
                    : $user->email,
                'contact_phone' => isset($data['contact_phone']) && $data['contact_phone'] !== ''
                    ? (string) $data['contact_phone']
                    : $clinic->phone_landline,
                'request_type' => (string) ($data['request_type'] ?? PartnerLead::TYPE_SAMPLE),
                'notes' => isset($data['notes']) && $data['notes'] !== '' ? (string) $data['notes'] : null,
                'status' => 'new',
            ]);

            PartnerCampaign::query()
                ->whereKey($campaign->id)
                ->increment('leads_count');

            return $lead;
        });
    }

    /**
     * Bridge diretto con il modulo Magazzino: importa azienda come fornitore e crea l'articolo in catalogo studio.
     */
    public function importToClinicInventory(PartnerCampaign $campaign, Clinic $clinic): InventoryItem
    {
        return DB::transaction(function () use ($campaign, $clinic): InventoryItem {
            $supplier = Supplier::query()
                ->where('clinic_id', $clinic->id)
                ->where('name', $campaign->company_name)
                ->first();

            if ($supplier === null) {
                $supplier = Supplier::query()->create([
                    'clinic_id' => $clinic->id,
                    'name' => $campaign->company_name,
                    'email' => $campaign->contact_email,
                    'phone' => $campaign->contact_phone,
                    'vat_number' => $campaign->vat_number,
                    'lead_time_days' => 3,
                    'notes' => 'Fornitore importato da Novità & Partner QuantumClinik',
                ]);
            }

            $sku = $campaign->product_sku ?? ('PRT-'.Str::upper(Str::random(6)));

            $existing = InventoryItem::query()
                ->where('clinic_id', $clinic->id)
                ->where('sku', $sku)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $categoryMap = [
                'implantologia' => 'implants',
                'conservativa' => 'composites',
                'sterilizzazione' => 'sterilization',
                'digitale_cadcam' => 'general',
                'anestesia_farmaci' => 'anesthetics',
                'corsi_ecm' => 'general',
            ];

            return InventoryItem::query()->create([
                'clinic_id' => $clinic->id,
                'supplier_id' => $supplier->id,
                'sku' => $sku,
                'name' => Str::limit($campaign->title, 150, ''),
                'category' => $categoryMap[$campaign->category] ?? 'general',
                'unit' => 'pz',
                'stock_quantity' => 0,
                'reorder_level' => 2,
                'reorder_quantity' => 4,
                'unit_cost_cents' => $campaign->indicative_price_cents ?? 0,
                'storage_location' => 'Da collocare (Novità Partner)',
            ]);
        });
    }
}
