<?php

namespace App\Domain\Billing\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $company_legal_name
 * @property string|null $vat_number
 * @property string $billing_email
 * @property string $bank_account_holder
 * @property string|null $iban
 * @property string|null $bic_swift
 * @property string|null $bank_name
 * @property bool $stripe_platform_enabled
 * @property string|null $stripe_publishable_key_hint
 * @property string $stripe_account_label
 * @property string $invoice_prefix
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'company_legal_name',
    'vat_number',
    'billing_email',
    'bank_account_holder',
    'iban',
    'bic_swift',
    'bank_name',
    'stripe_platform_enabled',
    'stripe_publishable_key_hint',
    'stripe_account_label',
    'invoice_prefix',
])]
class PlatformSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stripe_platform_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        $existing = self::query()->first();

        if ($existing !== null) {
            return $existing;
        }

        return self::query()->create([
            'company_legal_name' => 'QuantumClinik S.r.l.',
            'vat_number' => 'IT12345678901',
            'billing_email' => 'amministrazione@quantumclinik.test',
            'bank_account_holder' => 'QuantumClinik S.r.l.',
            'iban' => 'IT60X0542811101000000123456',
            'bic_swift' => 'BPPIITRRXXX',
            'bank_name' => 'Intesa Sanpaolo · Filiale Milano',
            'stripe_platform_enabled' => true,
            'stripe_publishable_key_hint' => 'pk_test_quantumclinik_platform_local',
            'stripe_account_label' => 'QuantumClinik Platform Account (Mock Locale)',
            'invoice_prefix' => 'ADV-QC',
        ]);
    }
}
