<?php

use App\Domain\Billing\Models\PlatformSetting;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\PartnerHub\Models\PartnerLead;
use App\Domain\Tenancy\Enums\ClinicModule;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function setupPartnerHubClinic(): array
{
    $org = Organization::query()->create([
        'name' => 'Gruppo Partner Test',
        'slug' => 'gruppo-partner-test-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinic = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Milano Test',
        'slug' => 'studio-milano-test-'.uniqid(),
        'timezone' => 'Europe/Rome',
    ]);

    $superAdmin = User::factory()->create([
        'is_super_admin' => true,
    ]);
    $clinic->users()->attach($superAdmin->id, ['role' => ClinicRole::Owner->value, 'is_active' => true]);

    $doctor = User::factory()->create([
        'is_super_admin' => false,
    ]);
    $clinic->users()->attach($doctor->id, ['role' => ClinicRole::Doctor->value, 'is_active' => true]);

    return [$clinic, $superAdmin, $doctor];
}

it('allows dental companies to submit campaigns into moderation and super-admin to approve them', function (): void {
    Storage::fake('local');
    [$clinic, $superAdmin, $doctor] = setupPartnerHubClinic();

    // Public advertiser submission page works without authentication
    $this->get('/partner/pubblica')->assertOk();

    $this->post('/partner/pubblica', [
        'company_name' => 'Kerr Dental Italia',
        'contact_name' => 'Andrea Rossi',
        'contact_email' => 'marketing@kerr-test.it',
        'contact_phone' => '+39 02 123456',
        'vat_number' => 'IT99887766551',
        'title' => 'SimpliShade Bulk Fill Flow 2026',
        'tagline' => 'Un solo colore per 16 tinte VITA con profondità 5mm',
        'description' => 'Nuovo composito fluido bulk fill ad adattamento cromatico adattivo per restauri rapidi.',
        'category' => 'conservativa',
        'target_audience' => 'all',
        'placement_tier' => PartnerCampaign::TIER_FEATURED,
        'payment_method' => PartnerCampaign::PAYMENT_METHOD_STRIPE,
        'badge_label' => 'Novità 2026',
        'promo_code' => 'qc-kerr20',
        'product_sku' => 'kerr-bulk-26',
        'indicative_price_eur' => 64.50,
        'banner' => UploadedFile::fake()->image('kerr-banner.png', 600, 300),
    ])->assertRedirect('/partner/pubblica');

    $campaign = PartnerCampaign::query()->where('company_name', 'Kerr Dental Italia')->firstOrFail();
    expect($campaign->status)->toBe(PartnerCampaign::STATUS_PENDING_REVIEW);
    expect($campaign->monthly_fee_eur)->toBe(240);
    expect($campaign->promo_code)->toBe('QC-KERR20');
    expect($campaign->product_sku)->toBe('KERR-BULK-26');
    expect($campaign->indicative_price_cents)->toBe(6450);
    expect($campaign->banner_path)->not->toBeNull();

    // Pending campaign must NOT appear on /novita yet
    $this->actingAs($doctor)
        ->get('/novita')
        ->assertOk()
        ->assertDontSee('SimpliShade Bulk Fill Flow 2026');

    // Non super-admin cannot moderate campaigns
    $this->actingAs($doctor)
        ->patch("/admin/partner-campaigns/{$campaign->id}/review", [
            'status' => PartnerCampaign::STATUS_APPROVED,
        ])
        ->assertForbidden();

    // Super-admin approves campaign
    $this->actingAs($superAdmin)
        ->patch("/admin/partner-campaigns/{$campaign->id}/review", [
            'status' => PartnerCampaign::STATUS_APPROVED,
        ])
        ->assertRedirect();

    $campaign->refresh();
    expect($campaign->status)->toBe(PartnerCampaign::STATUS_APPROVED);

    // Now visible on /novita and increments impressions
    $this->actingAs($doctor)
        ->get('/novita')
        ->assertOk()
        ->assertSee('SimpliShade Bulk Fill Flow 2026');

    expect($campaign->fresh()->impressions_count)->toBe(1);

    // Banner image is served cleanly
    $this->get("/partner-hub/campaigns/{$campaign->id}/banner")->assertOk();
});

it('tracks B2B leads and imports partner products into clinic inventory with permission checks', function (): void {
    [$clinic, $superAdmin, $doctor] = setupPartnerHubClinic();

    $campaign = PartnerCampaign::query()->create([
        'company_name' => 'Ivoclar Test',
        'contact_name' => 'Elena Bianchi',
        'contact_email' => 'info@ivoclar-test.it',
        'title' => 'Tetric Plus Kit',
        'tagline' => 'Composito universale',
        'description' => 'Descrizione tecnica completa',
        'category' => 'conservativa',
        'placement_tier' => PartnerCampaign::TIER_HERO,
        'status' => PartnerCampaign::STATUS_APPROVED,
        'product_sku' => 'IVO-TP-01',
        'indicative_price_cents' => 18500,
        'monthly_fee_eur' => 490,
    ]);

    // Doctor can submit a B2B sample request
    $this->actingAs($doctor)
        ->post("/novita/{$campaign->id}/lead", [
            'request_type' => PartnerLead::TYPE_SAMPLE,
            'notes' => 'Vorremmo provare una siringa campione in studio.',
        ])
        ->assertRedirect();

    expect($campaign->fresh()->leads_count)->toBe(1);
    expect(PartnerLead::query()->where('partner_campaign_id', $campaign->id)->where('clinic_id', $clinic->id)->exists())->toBeTrue();

    // User without manage_inventory permission override cannot import directly to inventory
    $restrictedUser = User::factory()->create(['is_super_admin' => false]);
    $clinic->users()->attach($restrictedUser->id, [
        'role' => ClinicRole::Doctor->value,
        'is_active' => true,
        'permissions' => ['manage_inventory' => false],
    ]);

    $this->actingAs($restrictedUser)
        ->post("/novita/{$campaign->id}/add-to-inventory")
        ->assertForbidden();

    // Owner (has manage_inventory) imports supplier + item in 1 click
    $this->actingAs($superAdmin)
        ->post("/novita/{$campaign->id}/add-to-inventory")
        ->assertRedirect();

    expect(Supplier::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->where('name', 'Ivoclar Test')->exists())->toBeTrue();

    $item = InventoryItem::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->where('sku', 'IVO-TP-01')->first();
    expect($item)->not->toBeNull();
    expect($item->unit_cost_cents)->toBe(18500);
    expect($item->category)->toBe('composites');
});

it('manages platform IBAN & Stripe ad billing and bank transfer confirmation', function (): void {
    [$clinic, $superAdmin, $doctor] = setupPartnerHubClinic();

    // Super-admin configures platform IBAN and Stripe account
    $this->actingAs($superAdmin)
        ->post('/admin/platform-settings', [
            'company_legal_name' => 'QuantumClinik Italia S.r.l.',
            'vat_number' => 'IT99988877766',
            'billing_email' => 'fatture@quantumclinik.test',
            'bank_account_holder' => 'QuantumClinik Italia S.r.l.',
            'iban' => 'IT11 A020 0801 6000 0010 1234 567',
            'bic_swift' => 'UNCRITM1XXX',
            'bank_name' => 'UniCredit',
            'stripe_platform_enabled' => true,
            'stripe_publishable_key_hint' => 'pk_test_qc_platform',
            'stripe_account_label' => 'QuantumClinik Stripe Italia',
            'invoice_prefix' => 'ADV-IT',
        ])
        ->assertRedirect();

    $settings = PlatformSetting::current();
    expect($settings->iban)->toBe('IT11A0200801600000101234567');
    expect($settings->invoice_prefix)->toBe('ADV-IT');

    // Advertiser chooses bank transfer targeting dental labs
    $this->post('/partner/pubblica', [
        'company_name' => 'Zirkonzahn Lab Italia',
        'contact_name' => 'Paolo Verdi',
        'contact_email' => 'lab@zirkon-test.it',
        'title' => 'Dischi Zirconia Multilayer CAD/CAM',
        'tagline' => 'Offerta dedicata agli istituti odontotecnici',
        'description' => 'Dischi zirconia ad alta traslucenza per fresatori 5 assi.',
        'category' => 'digitale_cadcam',
        'target_audience' => 'dental_lab',
        'placement_tier' => PartnerCampaign::TIER_HERO,
        'payment_method' => PartnerCampaign::PAYMENT_METHOD_BANK_TRANSFER,
    ])->assertRedirect('/partner/pubblica');

    $campaign = PartnerCampaign::query()->where('company_name', 'Zirkonzahn Lab Italia')->firstOrFail();
    expect($campaign->payment_status)->toBe(PartnerCampaign::PAYMENT_STATUS_AWAITING_BANK);
    expect($campaign->payment_reference)->toStartWith('ADV-IT-');
    expect($campaign->paid_amount_cents)->toBe(0);

    // Super-admin confirms bank transfer payment and approves campaign
    $this->actingAs($superAdmin)
        ->patch("/admin/partner-campaigns/{$campaign->id}/confirm-payment")
        ->assertRedirect();

    $this->actingAs($superAdmin)
        ->patch("/admin/partner-campaigns/{$campaign->id}/review", [
            'status' => PartnerCampaign::STATUS_APPROVED,
        ])
        ->assertRedirect();

    $campaign->refresh();
    expect($campaign->payment_status)->toBe(PartnerCampaign::PAYMENT_STATUS_PAID);
    expect($campaign->paid_amount_cents)->toBe(49000);

    // Dental clinic does NOT see dental_lab-only campaign
    $this->actingAs($doctor)
        ->get('/novita')
        ->assertOk()
        ->assertDontSee('Dischi Zirconia Multilayer');

    // Switch facility_type to dental_lab -> now sees dental_lab campaign!
    $clinic->update(['facility_type' => 'dental_lab']);
    $this->actingAs($doctor)
        ->get('/novita')
        ->assertOk()
        ->assertSee('Dischi Zirconia Multilayer');
});

it('allows toggling clinic and dental lab modules from clinic settings and super-admin', function (): void {
    [$clinic, $superAdmin] = setupPartnerHubClinic();

    // Disable chairs and doctor_app for a dental lab via /clinic-resources/modules
    $this->actingAs($superAdmin)
        ->post('/clinic-resources/modules', [
            'facility_type' => 'dental_lab',
            'enabled_modules' => ClinicModule::defaultsForFacilityType('dental_lab'),
        ])
        ->assertRedirect();

    $clinic->refresh();
    expect($clinic->facility_type)->toBe('dental_lab');
    expect($clinic->hasModule(ClinicModule::Chairs))->toBeFalse();
    expect($clinic->hasModule(ClinicModule::DoctorApp))->toBeFalse();
    expect($clinic->hasModule(ClinicModule::Inventory))->toBeTrue();
    expect($clinic->hasModule(ClinicModule::PartnerNews))->toBeTrue();

    // Super-admin can also toggle modules for any clinic
    $this->actingAs($superAdmin)
        ->patch("/admin/clinics/{$clinic->id}/modules", [
            'facility_type' => 'polyambulatory',
            'enabled_modules' => ClinicModule::defaultsForFacilityType('polyambulatory'),
        ])
        ->assertRedirect();

    $clinic->refresh();
    expect($clinic->facility_type)->toBe('polyambulatory');
    expect($clinic->hasModule(ClinicModule::Chairs))->toBeTrue();
    expect($clinic->hasModule(ClinicModule::DoctorApp))->toBeTrue();
});
