<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Tenancy\Models\Clinic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class CsvBankStatementImporter
{
    /**
     * Importa estratti conto bancari CSV italiani (separatore ; o ,) con formato date GG/MM/AAAA o AAAA-MM-GG
     * e importi in formato italiano (1.250,50) o standard (1250.50).
     *
     * Colonne attese (con intestazione): data, importo, ordinante, causale [, iban]
     *
     * @return Collection<int, BankTransaction>
     */
    public function importFromString(Clinic $clinic, string $csvContent): Collection
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent)) ?: [];
        $imported = collect();

        if (count($lines) < 2) {
            return $imported;
        }

        $headerLine = (string) $lines[0];
        $delimiter = substr_count($headerLine, ';') >= substr_count($headerLine, ',') ? ';' : ',';

        foreach (array_slice($lines, 1) as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $cols = str_getcsv($line, $delimiter);
            if (count($cols) < 3) {
                continue;
            }

            $dateRaw = trim((string) ($cols[0] ?? ''));
            $amountRaw = trim((string) ($cols[1] ?? ''));
            $counterparty = trim((string) ($cols[2] ?? ''));
            $description = trim((string) ($cols[3] ?? ''));
            $iban = isset($cols[4]) ? trim((string) $cols[4]) : null;

            $amountCents = $this->parseEurToCents($amountRaw);
            if ($amountCents <= 0) {
                continue; // Ignora movimenti in uscita / non validi
            }

            $bookingDate = $this->parseDate($dateRaw);
            $channel = $this->detectChannel($counterparty.' '.$description);
            $externalId = 'csv_'.sha1($clinic->id.'|'.$bookingDate->toDateString().'|'.$amountCents.'|'.$counterparty.'|'.$description.'|'.$index);

            $tx = BankTransaction::query()->firstOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'external_id' => $externalId,
                ],
                [
                    'provider' => 'csv_import',
                    'booking_date' => $bookingDate->toDateString(),
                    'amount_cents' => $amountCents,
                    'fee_cents' => 0,
                    'channel' => $channel,
                    'counterparty_name' => $counterparty !== '' ? $counterparty : null,
                    'counterparty_iban' => $iban !== '' ? $iban : null,
                    'description' => $description !== '' ? $description : null,
                    'status' => 'unmatched',
                ],
            );

            $imported->push($tx);
        }

        return $imported;
    }

    private function parseEurToCents(string $raw): int
    {
        $clean = preg_replace('/[^0-9,.\-]/', '', $raw) ?? '';
        if ($clean === '') {
            return 0;
        }

        // Formato italiano: 1.250,50 -> 1250.50
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return (int) round(((float) $clean) * 100);
    }

    private function parseDate(string $raw): CarbonImmutable
    {
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $raw, $m) === 1) {
            return CarbonImmutable::createFromDate((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return CarbonImmutable::parse($raw);
    }

    private function detectChannel(string $text): string
    {
        $lower = mb_strtolower($text);

        return match (true) {
            str_contains($lower, 'stripe') => 'stripe',
            str_contains($lower, 'pos') || str_contains($lower, 'nexi') || str_contains($lower, 'sumup') || str_contains($lower, 'pagobancomat') => 'pos_batch',
            default => 'bank_transfer',
        };
    }
}
